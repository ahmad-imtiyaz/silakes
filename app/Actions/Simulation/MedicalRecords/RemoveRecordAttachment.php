<?php

namespace App\Actions\Simulation\MedicalRecords;

use App\Enums\MedicalRecordStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimRecordAttachment;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\Storage;

/**
 * Menghapus lampiran yang salah unggah, selama RME belum final. Tercatat di jejak aktivitas.
 */
class RemoveRecordAttachment
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimRecordAttachment $attachment): void
    {
        if (! $this->sim->gate->allows(SimAbility::EditRecordDraft) && ! $this->sim->gate->allows(SimAbility::VerifyRecord)) {
            $this->sim->authorize(SimAbility::EditRecordDraft);
        }
        $this->sim->assertInWorkspace($attachment);

        $record = $attachment->medicalRecord;
        if ($record->status === MedicalRecordStatus::Final) {
            throw new BusinessRuleException('RME sudah final, jadi lampirannya tidak bisa dihapus.');
        }

        $attachment->delete();
        Storage::disk(AttachRecordFile::DISK)->delete($attachment->path);

        $this->sim->activity->log('record_attachment_removed', "Lampiran \"{$attachment->title}\" dihapus dari RME {$record->visit->visit_number}", $record, [
            'file' => $attachment->original_name,
        ]);
    }
}
