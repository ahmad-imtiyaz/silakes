<?php

namespace App\Livewire\Admin\Backups;

use App\Actions\Backup\CreateBackup;
use App\Backup\BackupFormat;
use App\Backup\BackupRegistry;
use App\Enums\BackupStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Backup;
use App\Models\RestoreTest;
use App\Models\User;
use App\Models\WorkspaceRestore;
use Flux\Flux;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * /admin/cadangan (docs/erd/16-cadangan-pemulihan.md): daftar cadangan, buat cadangan, riwayat pemulihan ruang.
 */
#[Title('Cadangan & Pemulihan')]
class BackupIndex extends Component
{
    use WithPagination;

    public function mount(BackupRegistry $registry): void
    {
        Gate::authorize('manage-backups');

        // Berkas yang disalin manual ke folder cadangan (atau sesudah pemulihan penuh) ikut terdaftar.
        $added = $registry->sync();
        if ($added > 0) {
            Flux::toast("{$added} berkas cadangan di folder penyimpanan ditambahkan ke daftar.");
        }

        if (is_string($status = session('backup_status'))) {
            Flux::toast($status, variant: 'success');
        }
    }

    public function createBackup(CreateBackup $action): void
    {
        /** @var User $user */
        $user = Auth::user();

        try {
            $backup = $action->handle($user);
        } catch (BusinessRuleException|AuthorizationException $e) {
            Flux::toast($e->getMessage(), variant: 'danger');

            return;
        }

        Flux::toast("Cadangan {$backup->file_name} dibuat. Lanjutkan dengan uji pemulihan pada ruang uji.", variant: 'success');
        $this->resetPage();
    }

    public function render(): View
    {
        $completed = Backup::query()->where('status', BackupStatus::Completed);

        return view('livewire.admin.backups.backup-index', [
            'backups' => Backup::query()->with(['creator:id,name', 'latestTest'])->latest('id')->paginate(15),
            'stats' => [
                'count' => (clone $completed)->count(),
                'size' => (int) (clone $completed)->sum('size_bytes'),
                'latest' => (clone $completed)->latest('id')->first(),
                'test' => RestoreTest::query()->with('backup:id,file_name')->latest('id')->first(),
            ],
            'restores' => WorkspaceRestore::query()
                ->with(['workspace.owner', 'workspace.session.scenario:id,title', 'restorer:id,name'])
                ->latest('id')->limit(10)->get(),
            'keep' => BackupFormat::KEEP_SCHEDULED,
        ]);
    }
}
