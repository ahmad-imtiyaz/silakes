<?php

namespace App\Livewire\Simulation\Finance;

use App\Actions\Simulation\Finance\DecideSupplierInvoice;
use App\Actions\Simulation\Finance\PaySupplierInvoice;
use App\Actions\Simulation\Finance\ReturnSupplierInvoice;
use App\Actions\Simulation\Finance\SubmitSupplierInvoice;
use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Enums\SupplierInvoiceStatus;
use App\Enums\SupplierPaymentMethod;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimSupplierInvoice;
use App\Models\Simulation\SimSupplierPayment;
use App\Models\SimWorkspace;
use App\Simulation\Finance\FinanceAccess;
use App\Simulation\Finance\InvoiceMatcher;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Satu tagihan pemasok: tabel pencocokan tiga arah (pesanan × penerimaan × tagihan), lalu
 * ajukan → setujui/tolak → bayar (BKK-), atau kembalikan ke pemasok bila tidak cocok.
 */
class SupplierInvoiceShow extends Component
{
    use InteractsWithSimulation;

    #[Locked]
    public int $invoiceId;

    public string $reason = '';

    public string $method = 'transfer';

    public string $reference = '';

    public function mount(SimWorkspace $workspace, int $invoice): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(FinanceAccess::canOpen(), 403, 'Halaman ini untuk peran keuangan (U-05B).');
        $this->invoiceId = SimSupplierInvoice::query()->findOrFail($invoice)->id;
    }

    public function submit(SubmitSupplierInvoice $submit): void
    {
        $this->attempt(fn () => $submit->handle($this->invoice()), 'Tagihan diajukan ke Pemberi Persetujuan.');
    }

    public function openReturn(): void
    {
        $this->openDialog('return-invoice');
    }

    public function openApprove(): void
    {
        $this->openDialog('approve-invoice');
    }

    public function openReject(): void
    {
        $this->openDialog('reject-invoice');
    }

    public function openPay(): void
    {
        $this->openDialog('pay-invoice');
    }

    private function openDialog(string $name): void
    {
        $this->resetValidation();
        $this->reason = '';
        $this->method = SupplierPaymentMethod::Transfer->value;
        $this->reference = '';
        Flux::modal($name)->show();
    }

    public function returnInvoice(ReturnSupplierInvoice $return): void
    {
        $this->validate(['reason' => ['required', 'string', 'min:5', 'max:500']], attributes: ['reason' => 'alasan pengembalian']);

        if ($this->attempt(fn () => $return->handle($this->invoice(), $this->reason)) instanceof SimSupplierInvoice) {
            Flux::modal('return-invoice')->close();
            Flux::toast('Tagihan dikembalikan ke pemasok dan tidak lagi dihitung sebagai utang.', variant: 'success');
        }
    }

    public function approve(DecideSupplierInvoice $decide): void
    {
        $this->validate(['reason' => ['nullable', 'string', 'max:500']]);

        if ($this->attempt(fn () => $decide->approve($this->invoice(), $this->reason)) instanceof SimSupplierInvoice) {
            Flux::modal('approve-invoice')->close();
            Flux::toast('Pembayaran disetujui. Bagian Keuangan bisa membayar tagihan ini.', variant: 'success');
        }
    }

    public function reject(DecideSupplierInvoice $decide): void
    {
        $this->validate(['reason' => ['required', 'string', 'min:5', 'max:500']], attributes: ['reason' => 'alasan penolakan']);

        if ($this->attempt(fn () => $decide->reject($this->invoice(), $this->reason)) instanceof SimSupplierInvoice) {
            Flux::modal('reject-invoice')->close();
            Flux::toast('Pembayaran ditolak; tagihan kembali ke Bagian Keuangan.', variant: 'success');
        }
    }

    public function pay(PaySupplierInvoice $pay): void
    {
        $this->validate([
            'method' => ['required', Rule::enum(SupplierPaymentMethod::class)],
            'reference' => ['nullable', 'string', 'max:60'],
        ], attributes: ['method' => 'cara bayar', 'reference' => 'rujukan']);

        $payment = $this->attempt(fn () => $pay->handle($this->invoice(), SupplierPaymentMethod::from($this->method), $this->reference));

        if ($payment instanceof SimSupplierPayment) {
            Flux::modal('pay-invoice')->close();
            Flux::toast("Tagihan dibayar dengan bukti kas keluar {$payment->payment_number}.", variant: 'success');
        }
    }

    private function invoice(): SimSupplierInvoice
    {
        return SimSupplierInvoice::query()->with(['supplier', 'order.location.costCenter', 'lines.orderLine.item', 'payment.payer:id,name', 'recorder:id,name', 'decider:id,name'])->findOrFail($this->invoiceId);
    }

    public function render(InvoiceMatcher $matcher): View
    {
        $invoice = $this->invoice();
        $match = $matcher->match($invoice);
        $status = $invoice->status;
        $canManage = FinanceAccess::allows(SimAbility::ManageSupplierInvoices);

        return $this->simView('livewire.simulation.finance.supplier-invoice-show', 'Tagihan '.$invoice->invoice_number, [
            'invoice' => $invoice,
            'match' => $match,
            'canSubmit' => $canManage && $status === SupplierInvoiceStatus::Recorded && $match->isMatched(),
            'canReturn' => $canManage && $status === SupplierInvoiceStatus::Recorded,
            'canDecide' => $status === SupplierInvoiceStatus::Submitted && FinanceAccess::allows(SimAbility::ApproveFinance),
            'canPay' => $canManage && $status === SupplierInvoiceStatus::Approved,
            'recorderRole' => SimRole::tryFrom((string) $invoice->recorder_sim_role)?->label(),
            'methods' => SupplierPaymentMethod::cases(),
            'nextStep' => match ($status) {
                SupplierInvoiceStatus::Recorded => $match->isMatched()
                    ? 'Tagihan cocok dengan pesanan dan penerimaan. Ajukan pembayarannya ke Pemberi Persetujuan.'
                    : 'Tagihan belum cocok. Bila barangnya belum diterima, tunggu penerimaan di Logistik; bila harga atau jumlahnya salah, kembalikan ke pemasok.',
                SupplierInvoiceStatus::Submitted => 'Menunggu persetujuan pembayaran dari Pemberi Persetujuan.',
                SupplierInvoiceStatus::Approved => 'Disetujui. Bagian Keuangan membayar dan mencatat bukti kas keluar.',
                SupplierInvoiceStatus::Returned => 'Dikembalikan ke pemasok. Tagihan perbaikan dicatat sebagai tagihan baru.',
                SupplierInvoiceStatus::Paid => 'Lunas. Pembayaran ini menjadi realisasi anggaran.',
            },
        ]);
    }
}
