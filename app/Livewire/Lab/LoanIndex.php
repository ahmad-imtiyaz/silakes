<?php

namespace App\Livewire\Lab;

use App\Actions\Lab\ProcessLoan;
use App\Actions\Lab\RequestLoan;
use App\Enums\AppRole;
use App\Enums\LoanStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\InventoryItem;
use App\Models\Loan;
use App\Models\User;
use App\Support\LoanAvailability;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Peminjaman alat. Laboran melayani (/lab/peminjaman), Kepala Lab melihat (/admin/peminjaman).
 */
#[Title('Peminjaman Alat')]
class LoanIndex extends Component
{
    use WithPagination;

    public const TABS = ['tindakan' => 'Perlu tindakan', 'dipinjam' => 'Sedang dipinjam', 'riwayat' => 'Riwayat', 'semua' => 'Semua'];

    #[Locked]
    public bool $readOnly = false;

    #[Url(as: 'tab')]
    public string $tab = 'tindakan';

    #[Url(as: 'cari')]
    public string $search = '';

    #[Locked]
    public ?int $detailId = null;

    public string $reason = '';

    public string $returnCondition = 'good';

    public string $returnNote = '';

    // Peminjaman langsung di meja laboran
    public string $borrowerSearch = '';

    public string $directBorrowerId = '';

    public string $directItemId = '';

    public string $directQuantity = '1';

    public string $directPurpose = '';

    public string $directDueAt = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', Loan::class);

        $this->readOnly = str_starts_with((string) request()->route()?->getName(), 'admin.') || ! Gate::allows('manage', Loan::class);
        $this->tab = array_key_exists($this->tab, self::TABS) ? $this->tab : 'tindakan';
    }

    public function setTab(string $tab): void
    {
        $this->tab = array_key_exists($tab, self::TABS) ? $tab : 'tindakan';
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function showDetail(int $id): void
    {
        $this->detailId = Loan::query()->findOrFail($id)->id;
        $this->resetValidation();
        $this->reset('reason', 'returnNote');
        $this->returnCondition = 'good';

        Flux::modal('loan-detail')->show();
    }

    public function approve(ProcessLoan $process): void
    {
        $this->run(fn (Loan $loan, User $by) => $process->approve($loan, $by), 'Peminjaman disetujui. Alat siap diambil.');
    }

    public function handOver(ProcessLoan $process): void
    {
        $this->run(fn (Loan $loan, User $by) => $process->handOver($loan, $by), 'Alat diserahkan ke peminjam.', close: true);
    }

    public function reject(ProcessLoan $process): void
    {
        $this->run(fn (Loan $loan, User $by) => $process->reject($loan, $this->reason, $by), 'Peminjaman ditolak.', close: true);
    }

    public function receive(ProcessLoan $process): void
    {
        $this->run(function (Loan $loan, User $by) use ($process) {
            $process->receive($loan, ['condition' => $this->returnCondition, 'note' => $this->returnNote], $by);
        }, $this->returnCondition === 'good' ? 'Alat diterima kembali dalam kondisi baik.' : 'Alat diterima kembali. Kerusakannya otomatis masuk Laporan Kerusakan.', close: true);
    }

    public function openDirect(): void
    {
        abort_if($this->readOnly, 403);
        $this->resetValidation();
        $this->reset('borrowerSearch', 'directBorrowerId', 'directItemId', 'directPurpose');
        $this->directQuantity = '1';
        $due = CarbonImmutable::now()->addHours(3)->startOfHour();
        $this->directDueAt = ($due->hour >= 17 || ! $due->isSameDay(today()) ? today()->addDay()->setTime(12, 0) : $due)->format('Y-m-d\TH:i');

        Flux::modal('loan-direct')->show();
    }

    public function chooseBorrower(int $id): void
    {
        $this->directBorrowerId = (string) $this->borrowers()->whereKey($id)->firstOrFail()->id;
    }

    public function saveDirect(RequestLoan $request): void
    {
        abort_if($this->readOnly, 403);
        $this->resetErrorBag();

        if ($this->directBorrowerId === '') {
            $this->addError('directBorrowerId', 'Pilih peminjamnya dulu.');

            return;
        }
        if ($this->directItemId === '') {
            $this->addError('directItemId', 'Pilih alatnya dulu.');

            return;
        }

        try {
            $request->handle(
                InventoryItem::query()->findOrFail((int) $this->directItemId),
                ['quantity' => $this->directQuantity, 'purpose' => $this->directPurpose, 'dueAt' => $this->directDueAt],
                $this->borrowers()->findOrFail((int) $this->directBorrowerId),
                $this->actor(),
                direct: true,
            );
        } catch (ValidationException $e) {
            foreach ($e->errors() as $key => $messages) {
                $this->addError('direct'.ucfirst($key), $messages[0]);
            }

            return;
        } catch (BusinessRuleException $e) {
            $this->addError('directQuantity', $e->getMessage());

            return;
        }

        Flux::modal('loan-direct')->close();
        Flux::toast('Peminjaman dicatat dan alat diserahkan.', variant: 'success');
        $this->setTab('dipinjam');
    }

    public function render(): View
    {
        $term = trim($this->search);
        $now = now();

        return view('livewire.lab.loan-index', [
            'loans' => Loan::query()->with(['item', 'borrower:id,name,nim,nidn'])
                ->when($this->tab === 'tindakan', fn (Builder $q) => $q->whereIn('status', [LoanStatus::Requested, LoanStatus::Approved]))
                ->when($this->tab === 'dipinjam', fn (Builder $q) => $q->where('status', LoanStatus::Borrowed))
                ->when($this->tab === 'riwayat', fn (Builder $q) => $q->whereIn('status', [LoanStatus::Returned, LoanStatus::Rejected, LoanStatus::Cancelled]))
                ->when($term !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w
                    ->whereHas('item', fn (Builder $i) => $i->where(fn (Builder $x) => $x->where('name', 'like', "%{$term}%")->orWhere('code', 'like', "%{$term}%")))
                    ->orWhereHas('borrower', fn (Builder $u) => $u->where(fn (Builder $x) => $x->where('name', 'like', "%{$term}%")->orWhere('nim', 'like', "%{$term}%")))))
                ->when(in_array($this->tab, ['tindakan', 'dipinjam'], true), fn (Builder $q) => $q->orderBy($this->tab === 'dipinjam' ? 'due_at' : 'starts_at'), fn (Builder $q) => $q->latest('updated_at'))
                ->paginate(15),
            'counts' => Loan::query()->select('status')->selectRaw('count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'overdue' => Loan::query()->where('status', LoanStatus::Borrowed)->where('due_at', '<', $now)->count(),
            'detail' => $this->detailId ? Loan::query()->with(['item.room', 'borrower', 'decider:id,name', 'handedOverBy:id,name', 'receiver:id,name', 'damageReport'])->find($this->detailId) : null,
            'detailAvailable' => $this->detailAvailable(),
            'borrowerResults' => mb_strlen(trim($this->borrowerSearch)) >= 2
                ? $this->borrowers()->where(fn (Builder $q) => $q->where('name', 'like', '%'.trim($this->borrowerSearch).'%')->orWhere('nim', 'like', '%'.trim($this->borrowerSearch).'%')->orWhere('nidn', 'like', '%'.trim($this->borrowerSearch).'%'))->orderBy('name')->limit(6)->get(['id', 'name', 'nim', 'nidn'])
                : collect(),
            'chosenBorrower' => $this->directBorrowerId !== '' ? User::query()->find((int) $this->directBorrowerId, ['id', 'name', 'nim', 'nidn']) : null,
            'loanableItems' => InventoryItem::query()->where('is_loanable', true)->orderBy('code')->get(['id', 'code', 'name', 'quantity', 'condition', 'is_loanable']),
        ]);
    }

    private function detailAvailable(): ?int
    {
        $loan = $this->detailId ? Loan::query()->with('item')->find($this->detailId) : null;
        if ($loan === null || ! in_array($loan->status, [LoanStatus::Requested, LoanStatus::Approved], true) || $loan->due_at->isPast()) {
            return null;
        }

        return LoanAvailability::for($loan->item, $loan->starts_at->gt(now()) ? $loan->starts_at : now(), $loan->due_at, $loan->id);
    }

    /**
     * @return Builder<User>
     */
    private function borrowers(): Builder
    {
        return User::query()->where('is_active', true)->whereHas('roles', fn ($q) => $q->whereIn('name', [AppRole::Mahasiswa->value, AppRole::Dosen->value]));
    }

    /**
     * @param  callable(Loan, User): mixed  $action
     */
    private function run(callable $action, string $success, bool $close = false): void
    {
        abort_if($this->readOnly, 403);
        $this->resetErrorBag();

        try {
            $action(Loan::query()->with(['item', 'borrower'])->findOrFail($this->detailId), $this->actor());
        } catch (ValidationException $e) {
            foreach ($e->errors() as $key => $messages) {
                $this->addError($key === 'note' ? 'returnNote' : ($key === 'condition' ? 'returnCondition' : $key), $messages[0]);
            }

            return;
        } catch (BusinessRuleException $e) {
            Flux::toast($e->getMessage(), variant: 'danger');

            return;
        }

        if ($close) {
            Flux::modal('loan-detail')->close();
        }
        Flux::toast($success, variant: 'success');
    }

    private function actor(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
