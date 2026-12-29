<?php

namespace App\Livewire\Simulation\Finance;

use App\Actions\Simulation\Finance\RecordSupplierInvoice;
use App\Enums\SimAbility;
use App\Enums\SupplierInvoiceStatus;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimPurchaseOrder;
use App\Models\Simulation\SimSupplierInvoice;
use App\Models\Simulation\SimSupplierPayment;
use App\Models\SimWorkspace;
use App\Simulation\Finance\FinanceAccess;
use App\Simulation\Finance\IncomingSupplierInvoices;
use App\Simulation\Finance\InvoiceMatcher;
use App\Simulation\Finance\SupplierPayables;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Menu "Belanja & Utang Pemasok" (dokumen Bu Arum: "Cocokkan pesanan dan penerimaan dari logistik
 * dengan tagihan pemasok. Catat utang, persetujuan pembayaran, dan bukti transaksi"): tagihan masuk
 * tiruan, register tagihan, utang & jatuh tempo, dan belanja yang sudah dibayar.
 */
class SupplierInvoiceIndex extends Component
{
    use InteractsWithSimulation;

    public const TABS = ['masuk' => 'Tagihan masuk', 'register' => 'Register tagihan', 'utang' => 'Utang & jatuh tempo', 'belanja' => 'Belanja (dibayar)'];

    #[Url(as: 'tab')]
    public string $tab = 'masuk';

    #[Url(as: 'status')]
    public string $status = '';

    // Formulir pencatatan tagihan
    public string $orderId = '';

    public string $invoiceNumber = '';

    public string $invoiceDate = '';

    public string $dueDate = '';

    public string $invoiceNotes = '';

    /** @var array<int, array{quantity: string, unit_price: string}> id baris pesanan => isian */
    public array $invoiceLines = [];

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(FinanceAccess::canOpen(), 403, 'Halaman ini untuk peran keuangan (U-05B).');

        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'masuk';
        }
    }

    public function updatedTab(): void
    {
        $this->status = '';
    }

    /** Formulir dari tagihan masuk tiruan: isian sama persis dengan dokumen pemasok. */
    public function openIncoming(int $index, IncomingSupplierInvoices $incoming): void
    {
        $invoice = $incoming->all($this->workspace)[$index] ?? null;

        if ($invoice === null || $invoice->order === null || ! FinanceAccess::allows(SimAbility::ManageSupplierInvoices)) {
            return;
        }

        $this->resetValidation();
        $this->orderId = (string) $invoice->order->id;
        $this->invoiceNumber = $invoice->number;
        $this->invoiceDate = $invoice->date->toDateString();
        $this->dueDate = $invoice->dueDate->toDateString();
        $this->invoiceNotes = $invoice->notes;
        $this->invoiceLines = [];
        foreach ($invoice->formLines() as $lineId => $line) {
            $this->invoiceLines[$lineId] = ['quantity' => (string) $line['quantity'], 'unit_price' => (string) $line['unit_price']];
        }
        Flux::modal('record-invoice')->show();
    }

    /** Formulir kosong untuk tagihan lain (mis. tagihan perbaikan dari pemasok). */
    public function openManual(): void
    {
        if (! FinanceAccess::allows(SimAbility::ManageSupplierInvoices)) {
            return;
        }

        $this->resetValidation();
        $this->orderId = '';
        $this->invoiceNumber = '';
        $this->invoiceDate = now()->toDateString();
        $this->dueDate = now()->addDays(30)->toDateString();
        $this->invoiceNotes = '';
        $this->invoiceLines = [];
        Flux::modal('record-invoice')->show();
    }

    /** Ganti pesanan di formulir: baris diisi jumlah yang sudah diterima dengan harga pesanan. */
    public function updatedOrderId(): void
    {
        $this->invoiceLines = [];
        $order = $this->orderId !== '' ? SimPurchaseOrder::query()->with('lines')->find((int) $this->orderId) : null;

        foreach ($order->lines ?? [] as $line) {
            $this->invoiceLines[$line->id] = ['quantity' => (string) $line->received_quantity, 'unit_price' => (string) (float) $line->unit_price];
        }
    }

    public function recordInvoice(RecordSupplierInvoice $record): void
    {
        $this->validate([
            'orderId' => ['required', 'integer'],
            'invoiceNumber' => ['required', 'string', 'max:60'],
            'invoiceDate' => ['required', 'date'],
            'dueDate' => ['required', 'date'],
            'invoiceNotes' => ['nullable', 'string', 'max:500'],
            'invoiceLines.*.quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'invoiceLines.*.unit_price' => ['required', 'numeric', 'min:0', 'max:1000000000'],
        ], attributes: [
            'orderId' => 'pesanan', 'invoiceNumber' => 'nomor tagihan pemasok', 'invoiceDate' => 'tanggal tagihan',
            'dueDate' => 'jatuh tempo', 'invoiceLines.*.quantity' => 'jumlah', 'invoiceLines.*.unit_price' => 'harga satuan',
        ]);

        $lines = [];
        foreach ($this->invoiceLines as $lineId => $line) {
            $lines[(int) $lineId] = ['quantity' => (int) $line['quantity'], 'unit_price' => $line['unit_price']];
        }

        $invoice = $this->attempt(fn () => $record->handle(SimPurchaseOrder::query()->findOrFail((int) $this->orderId), [
            'supplier_invoice_number' => $this->invoiceNumber,
            'invoice_date' => $this->invoiceDate,
            'due_date' => $this->dueDate,
            'notes' => $this->invoiceNotes,
            'lines' => $lines,
        ]));

        if ($invoice instanceof SimSupplierInvoice) {
            Flux::modal('record-invoice')->close();
            Flux::toast("Tagihan dicatat sebagai {$invoice->invoice_number}. Periksa hasil pencocokannya.", variant: 'success');
            $this->redirectRoute('sim.finance.invoice', [$this->workspace, $invoice->id], navigate: true);
        }
    }

    /**
     * @return Collection<int, SimSupplierInvoice>
     */
    private function register(): Collection
    {
        return SimSupplierInvoice::query()->with(['supplier', 'order', 'payment'])
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->orderByDesc('id')
            ->get();
    }

    public function render(IncomingSupplierInvoices $incoming, SupplierPayables $payables, InvoiceMatcher $matcher): View
    {
        $register = $this->tab === 'register' ? $this->register() : new Collection;
        $matches = [];
        foreach ($register as $invoice) {
            $matches[$invoice->id] = $matcher->match($invoice)->isMatched();
        }

        $formOrder = $this->orderId !== '' ? SimPurchaseOrder::query()->with(['lines.item', 'supplier'])->find((int) $this->orderId) : null;
        $year = now()->year;

        return $this->simView('livewire.simulation.finance.supplier-invoice-index', 'Belanja & Utang Pemasok', [
            'incoming' => $this->tab === 'masuk' ? $incoming->all($this->workspace) : [],
            'register' => $register,
            'matches' => $matches,
            'outstanding' => $this->tab === 'utang' ? $payables->outstanding() : new Collection,
            'payments' => $this->tab === 'belanja' ? SimSupplierPayment::query()->with(['invoice.supplier', 'invoice.order', 'payer:id,name'])->orderByDesc('paid_at')->orderByDesc('id')->get() : new Collection,
            'totals' => $payables->totals(),
            'waiting' => SimSupplierInvoice::query()->where('status', SupplierInvoiceStatus::Submitted->value)->count(),
            'paidThisYear' => round((float) SimSupplierPayment::query()->whereYear('paid_at', (string) $year)->sum('amount'), 2),
            'year' => $year,
            'statuses' => SupplierInvoiceStatus::cases(),
            'orders' => SimPurchaseOrder::query()->operational()->with('supplier')->orderByDesc('id')->get(),
            'formOrder' => $formOrder,
            'canManage' => FinanceAccess::allows(SimAbility::ManageSupplierInvoices),
            'canApprove' => FinanceAccess::allows(SimAbility::ApproveFinance),
        ]);
    }
}
