<?php

namespace App\Actions\Lab\Quality;

use App\Enums\ControlledDocumentType;
use App\Models\ControlledDocument;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use RuntimeException;

/**
 * Menambah/mengubah dokumen terkendali. Unggahan berkas = revisi baru (Rev. 0 untuk berkas pertama, lalu naik satu),
 * berkas lama tetap di riwayat revisi. Tanggal tinjau ulang bawaan = satu tahun setelah tanggal berlaku.
 */
class SaveControlledDocument
{
    public const MAX_KB = 10240;

    /**
     * @param  array<string, mixed>  $input  code, title, type, owner_id, is_required, notes, effective_on, review_on, change_note
     */
    public function handle(?ControlledDocument $document, array $input, ?UploadedFile $file, User $by): ControlledDocument
    {
        Gate::forUser($by)->authorize('manage-lab-quality');

        $data = Validator::make([...$input, 'file' => $file], [
            'code' => ['required', 'string', 'max:40', Rule::unique('controlled_documents', 'code')->ignore($document?->id)],
            'title' => ['required', 'string', 'min:3', 'max:200'],
            'type' => ['required', Rule::enum(ControlledDocumentType::class)],
            'owner_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('is_active', true)],
            'is_required' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'effective_on' => [$file !== null ? 'required' : 'nullable', 'date_format:Y-m-d'],
            'review_on' => ['nullable', 'date_format:Y-m-d', 'after:effective_on'],
            'change_note' => ['nullable', 'string', 'max:500'],
            'file' => ['nullable', 'file', 'mimes:pdf', 'max:'.self::MAX_KB],
        ], [
            'code.unique' => 'Kode dokumen sudah dipakai dokumen lain.',
            'effective_on.required' => 'Isi tanggal berlaku untuk berkas yang diunggah.',
            'review_on.after' => 'Tanggal tinjau ulang harus sesudah tanggal berlaku.',
            'file.mimes' => 'Berkas dokumen harus PDF.',
            'file.max' => 'Ukuran berkas paling besar 10 MB.',
        ], [
            'code' => 'kode dokumen', 'title' => 'judul', 'type' => 'jenis', 'owner_id' => 'PIC dokumen',
            'effective_on' => 'tanggal berlaku', 'review_on' => 'tanggal tinjau ulang',
        ])->validate();

        return DB::transaction(function () use ($document, $data, $file, $by) {
            $fields = [
                'code' => trim((string) $data['code']),
                'title' => trim((string) $data['title']),
                'type' => $data['type'],
                'owner_id' => filled($data['owner_id'] ?? null) ? (int) $data['owner_id'] : null,
                'is_required' => (bool) ($data['is_required'] ?? false),
                'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
            ];
            $isNew = $document === null;
            $document ??= new ControlledDocument(['status' => 'active', 'revision' => 0]);
            $document->fill($fields);

            if ($file === null && $document->file_path !== null) {
                // Tanpa berkas baru: tanggal revisi berlaku boleh dikoreksi.
                if (filled($data['effective_on'] ?? null)) {
                    $document->effective_on = $data['effective_on'];
                }
                if (array_key_exists('review_on', $data)) {
                    $document->review_on = filled($data['review_on']) ? $data['review_on'] : null;
                }
            }
            $document->save();

            if ($file !== null) {
                $revision = $document->file_path === null ? 0 : $document->revision + 1;
                $path = $file->store('lab/dokumen-terkendali/'.$document->id, ControlledDocument::DISK);
                if ($path === false) {
                    throw new RuntimeException('Berkas gagal disimpan. Coba unggah sekali lagi.');
                }
                $effective = CarbonImmutable::createFromFormat('Y-m-d', (string) $data['effective_on']);
                $name = mb_substr($file->getClientOriginalName(), 0, 255);
                $document->revisions()->create([
                    'revision' => $revision, 'effective_on' => $effective, 'file_path' => $path, 'file_name' => $name,
                    'change_note' => filled($data['change_note'] ?? null) ? trim((string) $data['change_note']) : ($revision === 0 ? 'Terbitan awal' : null),
                    'uploaded_by' => $by->id,
                ]);
                $document->update([
                    'revision' => $revision, 'effective_on' => $effective, 'file_path' => $path, 'file_name' => $name, 'status' => 'active',
                    'review_on' => filled($data['review_on'] ?? null) ? $data['review_on'] : $effective->addMonthsNoOverflow(ControlledDocument::REVIEW_MONTHS),
                ]);
            }

            activity('app')->event($isNew ? 'lab_document_created' : 'lab_document_updated')->causedBy($by)->performedOn($document)
                ->withProperties(['revision' => $document->revision, 'file_uploaded' => $file !== null])
                ->log(($isNew ? 'Dokumen terkendali ditambahkan: ' : 'Dokumen terkendali diubah: ').$document->code.($file !== null ? " (Rev. {$document->revision})" : ''));

            return $document->refresh();
        });
    }
}
