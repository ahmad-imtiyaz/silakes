<?php

namespace App\Livewire\Simulation\Billing;

use App\Actions\Simulation\Billing\CorrectPayment;
use App\Actions\Simulation\Billing\DecideBillAdjustment;
use App\Actions\Simulation\Billing\FinalizeBill;
use App\Actions\Simulation\Billing\GenerateBill;
use App\Actions\Simulation\Billing\RecordPayment;
use App\Actions\Simulation\Billing\RequestBillAdjustment;
use App\Enums\BillAdjustmentStatus;
use App\Enums\BillStatus;
use App\Enums\PayerType;
use App\Enums\PaymentMethod;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimBill;
use App\Models\Simulation\SimBillAdjustment;
use App\Models\Simulation\SimClaimItem;
use App\Models\Simulation\SimPayment;
use App\Models\SimWorkspace;
use App\Simulation\Billing\BillComponents;
use App\Simulation\Claims\ClaimAccess;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Detail tagihan + kasir: rincian layanan per jenis layanan (harga beku), finalisasi, pembayaran,
 * kuitansi, koreksi pembayaran, dan koreksi rincian tagihan KTG- (U-05B lanjutan).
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

    public string $adjustItem = '';

    public string $adjustDirection = 'minus';

    public string $adjustAmount = '';

    public string $adjustDescription = '';

    public string $adjustReason = '';

    #[Locked]
    public ?int $decidingId = null;

    public string $decisionNote = '';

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
            ->with(['visit.patient', 'visit.serviceUnit', 'visit.doctor', 'payer', 'items.visitService.serviceType', 'payments.receiver', 'payments.approver', 'payments.corrections',
                'adjustments' => fn ($q) => $q->with(['item', 'requester:id,name', 'decider:id,name'])->orderBy('id')])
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

    public function openAdjustment(): void
    {
        $this->reset('adjustItem', 'adjustAmount', 'adjustDescription', 'adjustReason');
        $this->adjustDirection = 'minus';
        $this->resetValidation();
        Flux::modal('adjustment')->show();
    }

    public function requestAdjustment(RequestBillAdjustment $request): void
    {
        $this->validate([
            'adjustItem' => ['nullable', 'integer'],
            'adjustDirection' => ['required', 'in:minus,plus'],
            'adjustAmount' => ['required', 'numeric', 'gt:0', 'max:1000000000'],
            'adjustDescription' => ['required', 'string', 'max:255'],
            'adjustReason' => ['required', 'string', 'min:5', 'max:500'],
        ], attributes: ['adjustAmount' => 'nilai koreksi', 'adjustDescription' => 'uraian koreksi', 'adjustReason' => 'alasan koreksi']);

        $amount = (float) $this->adjustAmount * ($this->adjustDirection === 'minus' ? -1 : 1);
        $adjustment = $this->attempt(fn () => $request->handle($this->bill, [
            'sim_bill_item_id' => $this->adjustItem !== '' ? (int) $this->adjustItem : null,
            'amount' => $amount,
            'description' => $this->adjustDescription,
            'reason' => $this->adjustReason,
        ]));

        if ($adjustment instanceof SimBillAdjustment) {
            Flux::modal('adjustment')->close();
            Flux::toast("Koreksi {$adjustment->adjustment_number} diajukan ke Pemberi Persetujuan. Total tagihan berubah setelah disetujui.", variant: 'success');
        }

        unset($this->bill);
    }

    public function openApproveAdjustment(int $adjustmentId): void
    {
        $this->openDecision($adjustmentId, 'approve-adjustment');
    }

    public function openRejectAdjustment(int $adjustmentId): void
    {
        $this->openDecision($adjustmentId, 'reject-adjustment');
    }

    private function openDecision(int $adjustmentId, string $modal): void
    {
        $this->decidingId = SimBillAdjustment::query()->where('sim_bill_id', $this->billId)->findOrFail($adjustmentId)->id;
        $this->decisionNote = '';
        $this->resetValidation();
        Flux::modal($modal)->show();
    }

    public function approveAdjustment(DecideBillAdjustment $decide): void
    {
        $this->validate(['decisionNote' => ['nullable', 'string', 'max:500']]);

        if ($this->attempt(fn () => $decide->approve($this->decidingAdjustment(), $this->decisionNote)) instanceof SimBillAdjustment) {
            Flux::modal('approve-adjustment')->close();
            Flux::toast('Koreksi disetujui. Total tagihan dihitung ulang.', variant: 'success');
        }

        unset($this->bill);
    }

    public function rejectAdjustment(DecideBillAdjustment $decide): void
    {
        $this->validate(['decisionNote' => ['required', 'string', 'min:5', 'max:500']], attributes: ['decisionNote' => 'alasan penolakan']);

        if ($this->attempt(fn () => $decide->reject($this->decidingAdjustment(), $this->decisionNote)) instanceof SimBillAdjustment) {
            Flux::modal('reject-adjustment')->close();
            Flux::toast('Koreksi ditolak. Total tagihan tidak berubah.', variant: 'success');
        }

        unset($this->bill);
    }

    private function decidingAdjustment(): SimBillAdjustment
    {
        return SimBillAdjustment::query()->where('sim_bill_id', $this->billId)->findOrFail($this->decidingId);
    }

    public function render(): View
    {
        $bill = $this->bill;
        $selfPay = $bill->payer->type === PayerType::SelfPay;
        $approved = $bill->adjustments->where('status', BillAdjustmentStatus::Approved);

        return $this->simView('livewire.simulation.billing.bill-show', 'Tagihan '.$bill->bill_number, [
            'bill' => $bill,
            'groups' => BillComponents::group($bill),
            'itemsTotal' => round((float) $bill->items->sum(fn ($item) => (float) $item->amount), 2),
            'approvedAdjustments' => round((float) $approved->sum(fn (SimBillAdjustment $a) => (float) $a->amount), 2),
            'deciding' => $this->decidingId !== null ? $bill->adjustments->firstWhere('id', $this->decidingId) : null,
            'pending' => $bill->status === BillStatus::Open ? GenerateBill::unbilledServices($bill->visit)->count() : 0,
            'methods' => array_filter(PaymentMethod::options(), fn (string $value) => ! ($selfPay && $value === PaymentMethod::Guarantor->value), ARRAY_FILTER_USE_KEY),
            'selfPay' => $selfPay,
            'can' => [
                'manage' => $bill->status === BillStatus::Open && $this->allows(SimAbility::ManageBilling),
                'pay' => in_array($bill->status, [BillStatus::Final, BillStatus::PartiallyPaid], true) && $this->allows(SimAbility::RecordPayment),
                'correct' => $this->allows(SimAbility::ApprovePaymentCorrection),
                'adjust' => in_array($bill->status, [BillStatus::Final, BillStatus::PartiallyPaid, BillStatus::Paid], true) && $this->allows(SimAbility::RequestBillAdjustment),
                'decide' => $this->allows(SimAbility::ApproveFinance),
            ],
            // Status klaim kunjungan ini (langkah 24-5b): baris klaim terbaru per berkas yang memuat tagihan ini.
            'claimItems' => $selfPay ? collect() : SimClaimItem::query()->with('claim:id,claim_number,status,receipt_number')
                ->where('sim_bill_id', $bill->id)->orderBy('id')->get(),
            'canOpenClaims' => ClaimAccess::canOpen(),
        ]);
    }
}
