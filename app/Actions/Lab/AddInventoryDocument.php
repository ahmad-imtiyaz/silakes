<?php

namespace App\Actions\Lab;

use App\Enums\InventoryDocumentType;
use App\Models\InventoryDocument;
use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use RuntimeException;

/**
 * Mengunggah dokumen pengadaan alat (Panduan 7.1). Hanya laboran; berkas PDF/JPG/PNG maks. 5 MB
 * di disk privat, dicatat di riwayat perubahan alat.
 */
class AddInventoryDocument
{
    public const DISK = 'local';

    public const MAX_KB = 5120;

    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(InventoryDocumentType::class)],
            'title' => ['required', 'string', 'min:3', 'max:150'],
            'document_number' => ['nullable', 'string', 'max:100'],
            'document_date' => ['nullable', 'date', 'before_or_equal:today'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:'.self::MAX_KB],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'type.required' => 'Pilih jenis dokumen.',
            'title.required' => 'Tulis judul dokumen, mis. "BAST pengadaan komputer 2026".',
            'title.min' => 'Judul dokumen minimal 3 karakter.',
            'document_date.before_or_equal' => 'Tanggal dokumen tidak boleh di masa depan.',
            'file.required' => 'Pilih berkas dokumen.',
            'file.mimes' => 'Dokumen harus berupa PDF, JPG, atau PNG.',
            'file.max' => 'Ukuran dokumen paling besar 5 MB.',
        ];
    }

    /**
     * @param  array{type: string, title: string, document_number?: ?string, document_date?: ?string}  $input
     */
    public function handle(InventoryItem $item, array $input, UploadedFile $file, User $by): InventoryDocument
    {
        Gate::forUser($by)->authorize('manage', InventoryItem::class);

        $data = [
            'type' => $input['type'],
            'title' => trim($input['title']),
            'document_number' => filled($input['document_number'] ?? null) ? trim((string) $input['document_number']) : null,
            'document_date' => filled($input['document_date'] ?? null) ? $input['document_date'] : null,
        ];
        Validator::make([...$data, 'file' => $file], self::rules(), self::messages(), ['document_date' => 'tanggal dokumen'])->validate();

        $path = $file->store('lab/dokumen/alat-'.$item->id, self::DISK);
        if ($path === false) {
            throw new RuntimeException('Dokumen gagal disimpan. Coba unggah sekali lagi.');
        }

        $document = $item->documents()->create([
            ...$data,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'path' => $path,
            'mime' => (string) $file->getMimeType(),
            'size' => (int) $file->getSize(),
            'uploaded_by' => $by->id,
        ]);

        activity('app')->event('inventory_document_added')->causedBy($by)->performedOn($item)
            ->withProperties(['document_id' => $document->id, 'type' => $document->type->value, 'file' => $document->original_name])
            ->log("{$document->type->shortLabel()} \"{$document->title}\" diunggah untuk alat {$item->code}");

        return $document;
    }
}
