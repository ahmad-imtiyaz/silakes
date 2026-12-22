<?php

namespace App\Livewire\Admin\Users;

use App\Actions\Admin\Users\IssueTemporaryPassword;
use App\Actions\Admin\Users\SaveUser;
use App\Actions\Admin\Users\SetUserActive;
use App\Enums\AppRole;
use App\Exceptions\BusinessRuleException;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Kelola Pengguna (Kepala Lab): daftar akun, tambah/ubah, nonaktifkan, dan kata sandi sementara.
 */
#[Title('Kelola Pengguna')]
class UserIndex extends Component
{
    use WithPagination;

    #[Url(as: 'cari')]
    public string $search = '';

    #[Url(as: 'peran')]
    public string $filter = '';

    #[Locked]
    public ?int $editingId = null;

    public string $name = '';

    public string $email = '';

    public string $nim = '';

    public string $nidn = '';

    /** @var list<string> */
    public array $roles = [];

    public string $password = '';

    /** @var array{name: string, login: string, password: string}|null */
    #[Locked]
    public ?array $issued = null;

    public function mount(): void
    {
        Gate::authorize('viewAny', User::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->roles = [AppRole::Mahasiswa->value];
        Flux::modal('user-form')->show();
    }

    public function openEdit(int $id): void
    {
        $user = User::query()->findOrFail($id);

        $this->resetForm();
        $this->editingId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->nim = (string) $user->nim;
        $this->nidn = (string) $user->nidn;
        $this->roles = array_values(array_filter($user->getRoleNames()->all(), is_string(...)));
        Flux::modal('user-form')->show();
    }

    public function save(SaveUser $save): void
    {
        $user = $this->editingId ? User::query()->findOrFail($this->editingId) : null;

        try {
            $result = $save->handle([
                'name' => $this->name, 'email' => $this->email, 'nim' => $this->nim, 'nidn' => $this->nidn,
                'roles' => $this->roles, 'password' => $this->password,
            ], $user, $this->actor());
        } catch (BusinessRuleException $e) {
            Flux::toast($e->getMessage(), variant: 'danger');

            return;
        }

        Flux::modal('user-form')->close();

        if ($result['password'] !== null) {
            $this->showIssued($result['user'], $result['password']);
        } else {
            Flux::toast($user ? "Akun {$result['user']->name} diperbarui." : "Akun {$result['user']->name} dibuat.", variant: 'success');
        }

        $this->resetForm();
    }

    public function toggleActive(int $id, SetUserActive $setActive): void
    {
        $user = User::query()->findOrFail($id);

        try {
            $setActive->handle($user, ! $user->is_active, $this->actor());
            Flux::toast($user->is_active ? "Akun {$user->name} diaktifkan kembali." : "Akun {$user->name} dinonaktifkan. Ia tidak bisa masuk sampai diaktifkan lagi.", variant: 'success');
        } catch (BusinessRuleException $e) {
            Flux::toast($e->getMessage(), variant: 'danger');
        }
    }

    public function resetPassword(int $id, IssueTemporaryPassword $issue): void
    {
        $user = User::query()->findOrFail($id);

        $this->showIssued($user, $issue->handle($user, $this->actor()));
    }

    public function closeIssued(): void
    {
        $this->issued = null;
        Flux::modal('issued-password')->close();
    }

    public function render(): View
    {
        $users = User::query()
            ->with('roles')
            ->when($this->search !== '', fn (Builder $query) => $query->where(fn (Builder $q) => $q
                ->where('name', 'like', "%{$this->search}%")
                ->orWhere('email', 'like', "%{$this->search}%")
                ->orWhere('nim', 'like', "%{$this->search}%")
                ->orWhere('nidn', 'like', "%{$this->search}%")))
            ->when($this->filter === 'nonaktif', fn (Builder $query) => $query->where('is_active', false))
            ->when(AppRole::tryFrom($this->filter) !== null, fn (Builder $query) => $query->whereHas('roles', fn (Builder $q) => $q->where('name', $this->filter)))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(15);

        $counts = ['' => User::query()->count()];

        foreach (AppRole::cases() as $role) {
            $counts[$role->value] = User::query()->whereHas('roles', fn (Builder $q) => $q->where('name', $role->value))->count();
        }

        $counts['nonaktif'] = User::query()->where('is_active', false)->count();

        return view('livewire.admin.users.user-index', [
            'users' => $users,
            'counts' => $counts,
            'tabs' => ['' => 'Semua', ...AppRole::options(), 'nonaktif' => 'Nonaktif'],
        ]);
    }

    private function showIssued(User $user, string $password): void
    {
        $this->issued = ['name' => $user->name, 'login' => $user->nim ?? $user->nidn ?? $user->email, 'password' => $password];
        Flux::modal('issued-password')->show();
    }

    private function resetForm(): void
    {
        $this->reset('editingId', 'name', 'email', 'nim', 'nidn', 'roles', 'password');
        $this->resetValidation();
    }

    private function actor(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
