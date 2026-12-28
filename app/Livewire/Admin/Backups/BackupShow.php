<?php

namespace App\Livewire\Admin\Backups;

use App\Actions\Backup\DeleteBackup;
use App\Actions\Backup\RestoreWorkspaceFromBackup;
use App\Actions\Backup\RunRestoreTest;
use App\Backup\BackupFormat;
use App\Enums\SubmissionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Backup;
use App\Models\SimWorkspace;
use App\Models\User;
use App\Practicum\SessionMonitor;
use Flux\Flux;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * /admin/cadangan/{backup}: isi cadangan, uji pemulihan pada ruang uji (catatan uji), dan pemulihan ruang simulasi sesi praktik.
 */
#[Title('Detail Cadangan')]
class BackupShow extends Component
{
    #[Locked]
    public Backup $backup;

    public string $testNotes = '';

    #[Locked]
    public ?int $restoreWorkspace = null;

    public string $restoreReason = '';

    public function mount(Backup $backup): void
    {
        Gate::authorize('manage-backups');
        $this->backup = $backup;
    }

    public function runTest(RunRestoreTest $action): void
    {
        $this->attempt(function () use ($action): void {
            $test = $action->handle($this->backup, $this->user(), $this->testNotes);
            $this->reset('testNotes');
            Flux::modal('restore-test')->close();
            $test->passed()
                ? Flux::toast('Lulus uji pemulihan. Cadangan ini boleh dipakai memulihkan sesi praktik.', variant: 'success')
                : Flux::toast('Gagal uji pemulihan. Lihat rincian pemeriksaan di bawah.', variant: 'danger');
        });
        $this->backup->unsetRelation('latestTest');
    }

    public function openRestore(int $workspaceId): void
    {
        abort_unless(collect($this->backup->workspaces())->contains('id', $workspaceId), 404);

        $this->resetErrorBag();
        $this->restoreWorkspace = $workspaceId;
        $this->restoreReason = '';
        Flux::modal('restore-workspace')->show();
    }

    public function restore(RestoreWorkspaceFromBackup $action): void
    {
        $workspace = SimWorkspace::query()->find($this->restoreWorkspace);
        if ($workspace === null) {
            Flux::toast('Ruang simulasi ini sudah tidak ada di aplikasi.', variant: 'danger');

            return;
        }

        $this->validate(['restoreReason' => ['required', 'string', 'max:500']], [], ['restoreReason' => 'alasan pemulihan']);

        $this->attempt(function () use ($action, $workspace): void {
            $restore = $action->handle($this->backup, $workspace, $this->user(), $this->restoreReason);
            Flux::modal('restore-workspace')->close();
            Flux::toast(SessionMonitor::groupName($workspace).' dipulihkan dari cadangan ('.angka($restore->rows_restored, 0).' baris). Data sebelumnya tersimpan sebagai arsip.', variant: 'success');
            $this->reset('restoreWorkspace', 'restoreReason');
        });
    }

    public function delete(DeleteBackup $action): void
    {
        $name = $this->backup->file_name;

        $this->attempt(function () use ($action, $name): void {
            $action->handle($this->backup, $this->user());
            session()->flash('backup_status', "Cadangan {$name} dihapus.");
            $this->redirectRoute('admin.backups.index', navigate: true);
        });
    }

    public function render(): View
    {
        $this->backup->loadMissing(['creator:id,name', 'latestTest.tester:id,name']);

        return view('livewire.admin.backups.backup-show', [
            'latest' => $this->backup->latestTest,
            'tests' => $this->backup->restoreTests()->with('tester:id,name')->latest('id')->get(),
            'sessions' => $this->workspaceRows(),
            'restores' => $this->backup->workspaceRestores()->with(['workspace.owner', 'restorer:id,name'])->latest('id')->get(),
            'summaryLabels' => BackupFormat::SUMMARY_TABLES,
            'usable' => $this->backup->passedLatestTest(),
            'target' => collect($this->backup->workspaces())->firstWhere('id', $this->restoreWorkspace),
        ]);
    }

    /**
     * Ruang simulasi di cadangan, dikelompokkan per sesi, dengan keadaannya di aplikasi sekarang.
     *
     * @return list<array{title: string, starts_at: ?string, rows: list<array{entry: array<string, mixed>, state: string, note: string}>}>
     */
    private function workspaceRows(): array
    {
        $entries = collect($this->backup->workspaces());
        $current = SimWorkspace::query()->with('submission')->whereIn('id', $entries->pluck('id'))->get()->keyBy('id');
        $sessions = [];

        foreach ($entries as $entry) {
            $workspace = $current->get($entry['id']);
            [$state, $note] = match (true) {
                $workspace === null => ['missing', 'Ruang ini sudah tidak ada di aplikasi.'],
                $workspace->practicum_session_id !== (int) $entry['practicum_session_id']
                    || $workspace->owner_type !== $entry['owner_type']
                    || (int) $workspace->owner_id !== (int) $entry['owner_id'] => ['different', 'Nomor ruang sama, tetapi sesi atau pemiliknya berbeda.'],
                ($entry['seeded_at'] ?? null) === null => ['empty', 'Belum berisi data simulasi saat dicadangkan.'],
                $workspace->submission?->status === SubmissionStatus::Graded => ['graded', 'Hasil kerja sudah dinilai; data tidak bisa diganti.'],
                default => ['ok', angka((int) $entry['rows'], 0).' baris data simulasi di cadangan.'],
            };

            $key = (int) $entry['practicum_session_id'];
            $sessions[$key] ??= ['title' => (string) $entry['session'], 'starts_at' => $entry['starts_at'] ?? null, 'rows' => []];
            $sessions[$key]['rows'][] = ['entry' => $entry, 'state' => $state, 'note' => $note];
        }

        return array_values($sessions);
    }

    private function user(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }

    private function attempt(callable $action): void
    {
        try {
            $action();
        } catch (BusinessRuleException|AuthorizationException $e) {
            Flux::toast($e->getMessage(), variant: 'danger');
        }
    }
}
