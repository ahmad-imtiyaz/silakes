<?php

namespace App\Actions\Lab\Quality;

use App\Enums\LabActionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\LabActionPlan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

/**
 * PIC (atau Kepala Lab) mencatat bukti penyelesaian RTL → menunggu verifikasi Kepala Lab.
 */
class RecordLabActionEvidence
{
    public const MAX_KB = 5120;

    public function handle(LabActionPlan $plan, ?string $evidence, ?UploadedFile $file, User $by): LabActionPlan
    {
        $isPic = $plan->pic_id === $by->id;
        abort_unless($isPic || Gate::forUser($by)->allows('manage-lab-quality'), 403, 'Bukti hanya bisa diisi PIC RTL atau Kepala Lab.');
        if ($plan->status !== LabActionStatus::Open) {
            throw new BusinessRuleException('Bukti hanya bisa dicatat untuk RTL yang masih terbuka.');
        }
        if (! $plan->hasPicAndTarget()) {
            throw new BusinessRuleException('Tetapkan PIC dan target waktu RTL ini dulu.');
        }

        $data = Validator::make(['evidence' => $evidence, 'file' => $file], [
            'evidence' => ['required', 'string', 'min:5', 'max:1000'],
            'file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:'.self::MAX_KB],
        ], [
            'evidence.required' => 'Tulis bukti penyelesaian (mis. nomor dokumen, tanggal kegiatan).',
            'file.mimes' => 'Berkas bukti harus PDF, JPG, atau PNG.',
            'file.max' => 'Ukuran berkas bukti paling besar 5 MB.',
        ], ['evidence' => 'bukti penyelesaian'])->validate();

        $fields = ['evidence' => trim((string) $data['evidence']), 'status' => LabActionStatus::AwaitingVerification, 'completed_at' => now(), 'verify_note' => null];
        if ($file !== null) {
            $path = $file->store('lab/rtl/'.$plan->id, LabActionPlan::DISK);
            if ($path === false) {
                throw new RuntimeException('Berkas bukti gagal disimpan. Coba unggah sekali lagi.');
            }
            $fields['evidence_file_path'] = $path;
            $fields['evidence_file_name'] = mb_substr($file->getClientOriginalName(), 0, 255);
        }
        $plan->update($fields);
        activity('app')->event('lab_action_evidence')->causedBy($by)->performedOn($plan)->log("Bukti RTL {$plan->number} dicatat");

        return $plan;
    }
}
