<?php

namespace App\Actions\Simulation\MedicalRecords;

use App\Enums\MedicalRecordStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimMedicalRecord;
use App\Models\Simulation\SimRecordAttachment;
use App\Simulation\SimContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;

/**
 * Menambah lampiran simulasi ke RME (mis. hasil lab tiruan atau surat rujukan latihan dari
 * paket dosen). Hanya untuk RME yang belum final; sesudah final, koreksi lewat adendum.
 */
class AttachRecordFile
{
    public const DISK = 'local';

    public const MAX_KB = 2048;

    public function __construct(private SimContext $sim) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:120'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:'.self::MAX_KB],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'title.required' => 'Tulis judul lampiran.',
            'title.min' => 'Judul lampiran minimal 3 karakter.',
            'file.required' => 'Pilih berkas yang akan dilampirkan.',
            'file.mimes' => 'Lampiran harus berupa PDF, JPG, atau PNG.',
            'file.max' => 'Ukuran lampiran paling besar 2 MB.',
        ];
    }

    public function handle(SimMedicalRecord $record, string $title, UploadedFile $file): SimRecordAttachment
    {
        if (! $this->sim->gate->allows(SimAbility::EditRecordDraft) && ! $this->sim->gate->allows(SimAbility::VerifyRecord)) {
            $this->sim->authorize(SimAbility::EditRecordDraft);
        }
        $this->sim->assertInWorkspace($record);

        Validator::make(['title' => trim($title), 'file' => $file], self::rules(), self::messages())->validate();

        if ($record->status === MedicalRecordStatus::Final) {
            throw new BusinessRuleException('RME sudah final, jadi lampiran tidak bisa ditambah. Koreksi RME final dilakukan lewat adendum.');
        }

        $path = $file->store(sprintf('sim-files/workspace-%d/rme-%d', $record->sim_workspace_id, $record->id), self::DISK);
        if ($path === false) {
            throw new BusinessRuleException('Lampiran gagal disimpan. Coba unggah sekali lagi.');
        }

        $attachment = SimRecordAttachment::query()->create([
            'sim_medical_record_id' => $record->id,
            'title' => trim($title),
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'path' => $path,
            'mime' => (string) $file->getMimeType(),
            'size' => (int) $file->getSize(),
            'uploaded_by' => auth()->id(),
            'uploader_sim_role' => $this->sim->current->role()?->value,
        ]);

        $this->sim->activity->log('record_attachment_added', "Lampiran \"{$attachment->title}\" ditambahkan ke RME {$record->visit->visit_number}", $attachment, [
            'medical_record_id' => $record->id,
            'file' => $attachment->original_name,
        ]);

        return $attachment;
    }
}
