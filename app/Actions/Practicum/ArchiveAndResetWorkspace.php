<?php

namespace App\Actions\Practicum;

use App\Enums\SubmissionStatus;
use App\Exceptions\BusinessRuleException;
use App\Grading\AutoFeedback;
use App\Models\SimWorkspace;
use App\Models\SimWorkspaceArchive;
use App\Models\User;
use App\Simulation\SimActivity;
use App\Simulation\SimWorkspaceSeeder;
use App\Simulation\WorkspaceArchiver;
use App\Simulation\WorkspaceData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Reset workspace ke data awal paket. WAJIB menyimpan arsip hasil kerja dulu
 * (dokumen dosen: "setelah salinan hasil praktik disimpan").
 */
class ArchiveAndResetWorkspace
{
    public const DISK = WorkspaceArchiver::DISK;

    public function __construct(
        private WorkspaceData $data,
        private WorkspaceArchiver $archiver,
        private SimWorkspaceSeeder $seeder,
        private SimActivity $activity,
        private AutoFeedback $autoFeedback,
    ) {}

    public function handle(SimWorkspace $workspace, User $by, string $reason): SimWorkspaceArchive
    {
        Gate::forUser($by)->authorize('reset', $workspace);

        $reason = trim($reason);
        if ($reason === '') {
            throw new BusinessRuleException('Alasan reset wajib diisi.');
        }

        if ($workspace->submission?->status === SubmissionStatus::Graded) {
            throw new BusinessRuleException('Hasil kerja workspace ini sudah dinilai sehingga tidak bisa di-reset.');
        }

        $dataset = $workspace->session->scenario->dataset
            ?? throw new BusinessRuleException('Skenario belum memilih paket data simulasi.');

        // 1) Simpan arsip ke berkas lebih dulu. Bila gagal, reset tidak dijalankan.
        $resetNumber = $workspace->reset_count + 1;
        $path = $this->archiver->store($workspace, $by, $reason, $resetNumber);

        // 2) Kosongkan lalu isi ulang dari paket data, dalam satu transaksi.
        try {
            return DB::transaction(function () use ($workspace, $dataset, $by, $reason, $resetNumber, $path): SimWorkspaceArchive {
                /** @var SimWorkspaceArchive $archive */
                $archive = $workspace->archives()->create([
                    'reset_number' => $resetNumber,
                    'snapshot_path' => $path,
                    'reason' => $reason,
                    'archived_by' => $by->id,
                ]);

                $this->data->wipe($workspace);
                $workspace->stepProgress()->delete();
                // Data kembali ke awal, jadi hasil yang sempat dikumpulkan dikerjakan ulang.
                if ($workspace->submission?->status === SubmissionStatus::Submitted) {
                    $workspace->submission->update(['status' => SubmissionStatus::InProgress, 'submitted_at' => null]);
                }
                if ($workspace->submission !== null) {
                    $this->autoFeedback->clear($workspace->submission);
                }
                $this->seeder->seed($workspace, $dataset);
                $workspace->forceFill(['reset_count' => $resetNumber])->save();

                $this->activity->log(
                    event: 'workspace_reset',
                    description: 'Workspace diarsipkan lalu di-reset ke data awal',
                    subject: $archive,
                    reason: $reason,
                    workspace: $workspace,
                    causer: $by,
                );

                return $archive;
            });
        } catch (Throwable $e) {
            Storage::disk(self::DISK)->delete($path);

            throw $e;
        }
    }
}
