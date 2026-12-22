<?php

namespace App\Livewire\Simulation\Billing;

use App\Actions\Simulation\Billing\CorrectPayment;
use App\Actions\Simulation\Billing\FinalizeBill;
use App\Actions\Simulation\Billing\GenerateBill;
use App\Actions\Simulation\Billing\RecordPayment;
use App\Enums\BillStatus;
use App\Enums\PayerType;
use App\Enums\PaymentMethod;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimBill;
use App\Models\Simulation\SimPayment;
use App\Models\SimWorkspace;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Detail tagihan + kasir: rincian layanan (harga beku), finalisasi, pembayaran, kuitansi, koreksi.
 *
 * @property-read SimBill $bill
 */
class BillShow extends Component
{
    use InteractsWithSimulation;

    #[Locked]
    public int $billId;

    public string $method = '';

    public string $amount = '';

    #[Locked]
    public ?int $correctingId = null;

    public string $correctionReason = '';

    public function mount(SimWorkspace $workspace, int $bill): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(BillIndex::canOpen(), 403, 'Halaman ini untuk Kasir dan Pimpinan.');

        $this->billId = SimBill::query()->findOrFail($bill)->id;
    }

    #[Computed]
    public function bill(): SimBill
    {
        return SimBill::query()
            ->with(['visit.patient', 'visit.serviceUnit', 'visit.doctor', 'payer', 'items.visitService', 'payments.receiver', 'payments.approver', 'payments.corrections'])
            ->findOrFail($this->billId);
    }

    public function refreshItems(GenerateBill $generate): void
    {
        $this->attempt(fn () => $generate->handle($this->bill->visit), 'Rincian tagihan diperbarui.');
        unset($this->bill);
    }

    public function finalize(FinalizeBill $finalize): void
    {
        $this->attempt(fn () => $finalize->handle($this->bill), 'Tagihan difinalisasi. Pembayaran sekarang bisa diterima.');
        unset($this->bill);
    }

    public function openPayment(): void
    {
        $bill = $this->bill;
        $this->method = $bill->payer->type === PayerType::SelfPay ? PaymentMethod::Cash->value : PaymentMethod::Guarantor->value;
        $this->amount = (string) (int) round($bill->balance());
        $this->resetValidation();
        Flux::modal('payment')->show();
    }

    public function pay(RecordPayment $record): void
    {
        $this->validate([
            'method' => ['required', 'in:'.implode(',', PaymentMethod::values())],
            'amount' => ['required', 'numeric', 'min:1'],
        ], attributes: ['method' => 'cara bayar', 'amount' => 'jumlah dibayar']);

        $payment = $this->attempt(
            fn () => $record->handle($this->bill, PaymentMethod::from($this->method), (float) $this->amount),
        );

        if ($payment !== null) {
            Flux::modal('payment')->close();
            Flux::toast("Pembayaran diterima. Kuitansi {$payment->receipt_number} terbit.", variant: 'success');
        }

        unset($this->bill);
    }

    public function openCorrection(int $paymentId): void
    {
        $this->correctingId = SimPayment::query()->where('sim_bill_id', $this->billId)->findOrFail($paymentId)->id;
        $this->correctionReason = '';
        $this->resetValidation();
        Flux::modal('correction')->show();
    }

    public function correct(CorrectPayment $correct): void
    {
        $this->validate(['correctionReason' => ['required', 'string', 'min:5', 'max:500']], attributes: ['correctionReason' => 'alasan koreksi']);

        $result = $this->attempt(
            fn () => $correct->handle(SimPayment::query()->findOrFail($this->correctingId), $this->correctionReason),
            'Koreksi dicatat sebagai baris negatif. Pembayaran lama tetap tersimpan.',
        );

        if ($result !== null) {
            Flux::modal('correction')->close();
        }

        unset($this->bill);
    }

    public function render(): View
    {
        $bill = $this->bill;
        $selfPay = $bill->payer->type === PayerType::SelfPay;

        return $this->simView('livewire.simulation.billing.bill-show', 'Tagihan '.$bill->bill_number, [
            'bill' => $bill,
            'pending' => $bill->status === BillStatus::Open ? GenerateBill::unbilledServices($bill->visit)->count() : 0,
            'methods' => array_filter(PaymentMethod::options(), fn (string $value) => ! ($selfPay && $value === PaymentMethod::Guarantor->value), ARRAY_FILTER_USE_KEY),
            'selfPay' => $selfPay,
            'can' => [
                'manage' => $bill->status === BillStatus::Open && $this->allows(SimAbility::ManageBilling),
                'pay' => in_array($bill->status, [BillStatus::Final, BillStatus::PartiallyPaid], true) && $this->allows(SimAbility::RecordPayment),
                'correct' => $this->allows(SimAbility::ApprovePaymentCorrection),
            ],
        ]);
    }
}
