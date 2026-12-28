<?php

namespace App\Livewire\Simulation\Logistics;

use App\Actions\Simulation\Logistics\CancelStockRequest;
use App\Actions\Simulation\Logistics\DecideStockRequest;
use App\Actions\Simulation\Logistics\ReceiveStockTransfer;
use App\Actions\Simulation\Logistics\ShipStock;
use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Enums\StockMovementType;
use App\Enums\StockTransferStatus;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimStockMovement;
use App\Models\Simulation\SimStockTransfer;
use App\Models\Simulation\SimStockTransferLine;
use App\Models\SimWorkspace;
use App\Simulation\Logistics\LogisticsAccess;
use App\Simulation\Logistics\StockLedger;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Satu permintaan barang: isi, langkah (diajukan → disetujui → dikirim → diterima), bets yang
 * dikirim, dan tombol sesuai peran. Bukti serah terima bisa dicetak setelah barang dikirim.
 */
class TransferShow extends Component
{
    use InteractsWithSimulation;

    #[Locked]
    public int $transferId;

    /** @var array<int, string> id baris => jumlah (formulir setujui atau kirim) */
    public array $quantities = [];

    public string $note = '';

    public function mount(SimWorkspace $workspace, int $transfer): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(LogisticsAccess::canOpen(), 403, 'Halaman ini untuk peran logistik (U-05C).');
        $this->transferId = SimStockTransfer::query()->findOrFail($transfer)->id;
    }

    public function openApprove(): void
    {
        $this->openForm('approve');
    }

    public function openReject(): void
    {
        $this->openForm('reject');
    }

    public function openShip(): void
    {
        $this->openForm('ship');
    }

    public function openReceive(): void
    {
        $this->openForm('receive');
    }

    public function openCancel(): void
    {
        $this->openForm('cancel');
    }

    /** Siapkan formulir: jumlah awal = diminta (setujui) atau disetujui (kirim). */
    private function openForm(string $modal): void
    {
        $transfer = $this->transfer();
        $this->resetValidation();
        $this->note = '';
        $this->quantities = $transfer->lines->mapWithKeys(fn (SimStockTransferLine $line) => [
            $line->id => (string) ($modal === 'ship' ? (int) $line->approved_quantity : $line->requested_quantity),
        ])->all();

        Flux::modal($modal)->show();
    }

    public function approve(DecideStockRequest $decide): void
    {
        $this->validateQuantities();
        $this->finish($this->attempt(fn () => $decide->approve($this->transfer(), $this->intQuantities(), $this->note)), 'approve', 'Permintaan disetujui. Gudang bisa mengirim barangnya.');
    }

    public function reject(DecideStockRequest $decide): void
    {
        $this->validate(['note' => ['required', 'string', 'min:5', 'max:500']], attributes: ['note' => 'alasan penolakan']);
        $this->finish($this->attempt(fn () => $decide->reject($this->transfer(), $this->note)), 'reject', 'Permintaan ditolak.');
    }

    public function ship(ShipStock $ship): void
    {
        $this->validateQuantities();
        $this->finish($this->attempt(fn () => $ship->handle($this->transfer(), $this->intQuantities(), $this->note)), 'ship', 'Barang dikirim. Saldo gudang berkurang; barang dalam perjalanan sampai unit menerimanya.');
    }

    public function receive(ReceiveStockTransfer $receive): void
    {
        $this->validate(['note' => ['nullable', 'string', 'max:500']]);
        $this->finish($this->attempt(fn () => $receive->handle($this->transfer(), $this->note)), 'receive', 'Kiriman diterima. Saldo unit bertambah.');
    }

    public function cancel(CancelStockRequest $cancel): void
    {
        $this->validate(['note' => ['required', 'string', 'min:5', 'max:500']], attributes: ['note' => 'alasan pembatalan']);
        $this->finish($this->attempt(fn () => $cancel->handle($this->transfer(), $this->note)), 'cancel', 'Permintaan dibatalkan.');
    }

    private function validateQuantities(): void
    {
        $this->validate([
            'quantities.*' => ['required', 'integer', 'min:0', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:500'],
        ], attributes: ['quantities.*' => 'jumlah', 'note' => 'alasan']);
    }

    /**
     * @return array<int, int>
     */
    private function intQuantities(): array
    {
        return array_map('intval', $this->quantities);
    }

    private function finish(mixed $result, string $modal, string $message): void
    {
        if ($result instanceof SimStockTransfer) {
            Flux::modal($modal)->close();
            Flux::toast($message, variant: 'success');
        }
    }

    private function transfer(): SimStockTransfer
    {
        return SimStockTransfer::query()
            ->with(['source', 'destination', 'lines.item', 'requester:id,name', 'decider:id,name', 'shipper:id,name', 'receiver:id,name'])
            ->findOrFail($this->transferId);
    }

    public function render(StockLedger $ledger): View
    {
        $transfer = $this->transfer();
        $status = $transfer->status;
        $shipments = SimStockMovement::query()
            ->with(['batch', 'item'])
            ->where('reference_type', SimStockTransfer::REFERENCE)
            ->where('reference_id', $transfer->id)
            ->where('type', StockMovementType::TransferOut->value)
            ->orderBy('id')
            ->get();

        $canAct = fn (SimAbility $ability) => LogisticsAccess::allows($ability);

        return $this->simView('livewire.simulation.logistics.transfer-show', 'Permintaan '.$transfer->transfer_number, [
            'transfer' => $transfer,
            'shipments' => $shipments,
            'requesterRole' => SimRole::tryFrom((string) $transfer->requester_sim_role)?->label(),
            'available' => in_array($status, [StockTransferStatus::Submitted, StockTransferStatus::Approved], true)
                ? $transfer->lines->mapWithKeys(fn (SimStockTransferLine $line) => [$line->id => $ledger->available($line->item, $transfer->source)])->all()
                : [],
            'canDecide' => $status === StockTransferStatus::Submitted && $canAct(SimAbility::ApproveLogistics),
            'canShip' => $status === StockTransferStatus::Approved && LogisticsAccess::canManageAt($transfer->source),
            'canReceive' => $status === StockTransferStatus::InTransit && LogisticsAccess::canManageAt($transfer->destination),
            'canCancel' => in_array($status, [StockTransferStatus::Submitted, StockTransferStatus::Approved], true) && $canAct(SimAbility::RequestStock),
            'printable' => in_array($status, [StockTransferStatus::InTransit, StockTransferStatus::Received], true),
            'nextStep' => match ($status) {
                StockTransferStatus::Submitted => 'Menunggu keputusan Pemberi Persetujuan.',
                StockTransferStatus::Approved => 'Menunggu '.($transfer->source->category?->role()->label() ?? 'petugas gudang').' mengirim barang.',
                StockTransferStatus::InTransit => 'Barang dalam perjalanan. Menunggu Unit Pemakai di '.$transfer->destination->name.' menerima kiriman.',
                StockTransferStatus::Received => 'Selesai. Saldo unit sudah bertambah.',
                StockTransferStatus::Rejected => 'Ditolak Pemberi Persetujuan.',
                StockTransferStatus::Cancelled => 'Dibatalkan unit pemakai.',
            },
        ]);
    }
}
