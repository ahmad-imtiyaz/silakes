<?php

namespace App\Livewire\Lab;

use App\Actions\Lab\ProcessLoan;
use App\Actions\Lab\RequestLoan;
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
 * Pinjam alat untuk mahasiswa (/mahasiswa/pinjam) dan dosen (/dosen/pinjam): cari alat yang tersedia,
 * ajukan peminjaman, pantau status, batalkan sebelum diambil.
 */
#[Title('Pinjam Alat')]
class LoanRequestPage extends Component
{
    use WithPagination;

    #[Url(as: 'cari')]
    public string $search = '';

    #[Locked]
    public ?int $loanItemId = null;

    public string $loanQuantity = '1';

    public string $loanPurpose = '';

    public string $loanStartsAt = '';

    public string $loanDueAt = '';

    public function mount(): void
    {
        Gate::authorize('request', Loan::class);

        $code = request()->query('alat');
        if (is_string($code) && InventoryItem::query()->where('code', $code)->exists()) {
            $this->search = $code;
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function openLoanForm(int $itemId): void
    {
        Gate::authorize('request', Loan::class);
        $this->resetValidation();

        $this->loanItemId = InventoryItem::query()->where('is_loanable', true)->findOrFail($itemId)->id;
        // Bawaan: jam berikutnya pada jam kerja lab (07.00–16.00), lama 3 jam.
        $start = CarbonImmutable::now()->addHour()->startOfHour();
        $start = match (true) {
            $start->hour < 7 => $start->setTime(9, 0),
            $start->hour >= 16 => $start->addDay()->setTime(9, 0),
            default => $start,
        };
        $this->loanQuantity = '1';
        $this->loanPurpose = '';
        $this->loanStartsAt = $start->format('Y-m-d\TH:i');
        $this->loanDueAt = $start->addHours(3)->format('Y-m-d\TH:i');

        Flux::modal('loan-form')->show();
    }

    public function submitLoan(RequestLoan $request): void
    {
        $this->resetErrorBag();
        $user = $this->actor();

        try {
            $request->handle(InventoryItem::query()->findOrFail($this->loanItemId), [
                'quantity' => $this->loanQuantity,
                'purpose' => $this->loanPurpose,
                'startsAt' => $this->loanStartsAt,
                'dueAt' => $this->loanDueAt,
            ], $user, $user);
        } catch (ValidationException $e) {
            foreach ($e->errors() as $key => $messages) {
                $this->addError('loan'.ucfirst($key), $messages[0]);
            }

            return;
        } catch (BusinessRuleException $e) {
            $this->addError('loanQuantity', $e->getMessage());

            return;
        }

        Flux::modal('loan-form')->close();
        Flux::toast('Permintaan pinjam terkirim. Tunggu persetujuan laboran, lalu ambil alat di lab.', variant: 'success');
    }

    public function cancel(int $loanId, ProcessLoan $process): void
    {
        $loan = Loan::query()->where('borrower_id', auth()->id())->findOrFail($loanId);

        try {
            $process->cancel($loan, $this->actor());
        } catch (BusinessRuleException $e) {
            Flux::toast($e->getMessage(), variant: 'danger');

            return;
        }

        Flux::toast('Peminjaman dibatalkan.');
    }

    public function render(): View
    {
        $term = trim($this->search);
        $items = InventoryItem::query()->with(['unit', 'room'])->where('is_loanable', true)
            ->when($term !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w->where('name', 'like', "%{$term}%")->orWhere('code', 'like', "%{$term}%")))
            ->orderBy('code')->paginate(12);

        $formItem = $this->loanItemId ? InventoryItem::query()->find($this->loanItemId) : null;

        return view('livewire.lab.loan-request-page', [
            'items' => $items,
            'availableNow' => LoanAvailability::forItems($items->getCollection(), now(), now()->addMinute()),
            'loans' => Loan::query()->with('item')->where('borrower_id', auth()->id())
                ->orderByRaw('case when status in (?, ?, ?) then 0 else 1 end', [LoanStatus::Borrowed->value, LoanStatus::Approved->value, LoanStatus::Requested->value])
                ->latest()->paginate(10, pageName: 'riwayat'),
            'formItem' => $formItem,
            'formAvailable' => $formItem ? $this->windowAvailability($formItem) : null,
        ]);
    }

    private function windowAvailability(InventoryItem $item): ?int
    {
        $start = CarbonImmutable::createFromFormat('Y-m-d\TH:i', $this->loanStartsAt) ?: null;
        $due = CarbonImmutable::createFromFormat('Y-m-d\TH:i', $this->loanDueAt) ?: null;

        return $start && $due && $due->gt($start) ? LoanAvailability::for($item, $start, $due) : null;
    }

    private function actor(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
