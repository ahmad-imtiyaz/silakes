<?php

namespace App\Livewire\Lecturer;

use App\Actions\Practicum\ArchiveAndResetWorkspace;
use App\Actions\Practicum\CloseSession;
use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Actions\Practicum\SyncMemberSimRoles;
use App\Enums\SimRole;
use App\Exceptions\BusinessRuleException;
use App\Models\PracticumSession;
use App\Models\SimWorkspace;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * @property-read Collection<int, SimWorkspace> $workspaces
 * @property-read list<int> $presentIds
 */
class SessionShow extends Component
{
    public PracticumSession $session;

    #[Locked]
    public ?int $editingWorkspaceId = null;

    #[Locked]
    public ?int $editingMemberId = null;

    /** @var list<string> */
    public array $selectedRoles = [];

    #[Locked]
    public ?int $resetWorkspaceId = null;

    public string $resetReason = '';

    public function mount(PracticumSession $session): void
    {
        Gate::authorize('manage', $session);

        $this->session = $session;
    }

    /**
     * @return Collection<int, SimWorkspace>
     */
    #[Computed]
    public function workspaces(): Collection
    {
        return $this->session->workspaces()
            ->with(['owner', 'memberUsers', 'roleAssignments', 'submission'])
            ->withCount('archives')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return list<int>
     */
    #[Computed]
    public function presentIds(): array
    {
        return array_values($this->session->attendances()->pluck('user_id')->map(fn (mixed $id): int => (int) $id)->all());
    }

    public function closeSession(CloseSession $close): void
    {
        Flux::modal('close-session')->close();
        $auto = 0;
        $this->run(function () use ($close, &$auto) {
            $auto = $close->handle($this->session, auth()->user());
        }, 'Sesi ditutup. Hasil kerja siap dinilai di menu Penilaian.');

        if ($auto > 0) {
            Flux::toast("{$auto} hasil kerja yang belum dikumpulkan ikut dikumpulkan otomatis.", variant: 'warning');
        }
    }

    public function prepare(PrepareSession $prepare): void
    {
        $this->run(fn () => $prepare->handle($this->session, auth()->user()), 'Sesi disiapkan. Ruang simulasi tiap kelompok sudah berisi data awal.');
    }

    public function start(StartSession $start): void
    {
        $this->run(fn () => $start->handle($this->session, auth()->user()), 'Sesi dibuka. Tampilkan kode presensi kepada mahasiswa.');
    }

    public function editRoles(int $workspaceId, int $memberId): void
    {
        $workspace = $this->findWorkspace($workspaceId);
        $member = $workspace->members()->firstWhere('id', $memberId) ?? abort(404);

        $this->editingWorkspaceId = $workspace->id;
        $this->editingMemberId = $member->id;
        $this->selectedRoles = array_map(fn (SimRole $role) => $role->value, $workspace->rolesFor($member));

        Flux::modal('edit-roles')->show();
    }

    public function saveRoles(SyncMemberSimRoles $sync): void
    {
        $workspace = $this->findWorkspace((int) $this->editingWorkspaceId);
        $member = User::query()->findOrFail($this->editingMemberId);
        $roles = array_values(array_filter(array_map(fn (string $value) => SimRole::tryFrom($value), $this->selectedRoles)));

        $this->run(fn () => $sync->handle($workspace, $member, $roles, auth()->user()), "Peran {$member->name} disimpan.");
        Flux::modal('edit-roles')->close();
    }

    public function confirmReset(int $workspaceId): void
    {
        $this->resetWorkspaceId = $this->findWorkspace($workspaceId)->id;
        $this->resetReason = '';
        Flux::modal('reset-workspace')->show();
    }

    public function resetWorkspace(ArchiveAndResetWorkspace $reset): void
    {
        $this->validate(['resetReason' => ['required', 'string', 'max:500']], attributes: ['resetReason' => 'alasan reset']);
        $workspace = $this->findWorkspace((int) $this->resetWorkspaceId);

        $this->run(fn () => $reset->handle($workspace, auth()->user(), $this->resetReason), 'Hasil kerja diarsipkan dan ruang simulasi kembali ke data awal.');
        Flux::modal('reset-workspace')->close();
    }

    public function render(): View
    {
        $this->session->load(['scenario.roleTemplates', 'practicumClass.course', 'practicumClass.students', 'room']);

        return view('livewire.lecturer.session-show', [
            'roleGroups' => collect(SimRole::cases())->groupBy(fn (SimRole $role) => $role->unitCode())->sortKeys(),
        ])->title('Kelola sesi');
    }

    private function findWorkspace(int $id): SimWorkspace
    {
        return $this->session->workspaces()->with(['owner', 'memberUsers', 'roleAssignments'])->findOrFail($id);
    }

    private function run(callable $action, string $success): void
    {
        try {
            $action();
            Flux::toast($success, variant: 'success');
        } catch (BusinessRuleException $e) {
            Flux::toast($e->getMessage(), variant: 'danger');
        }

        $this->session->refresh();
        unset($this->workspaces);
    }
}
