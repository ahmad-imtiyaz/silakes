<?php

namespace App\Livewire\Simulation\Logistics;

use App\Actions\Simulation\Logistics\CountStockOpname;
use App\Actions\Simulation\Logistics\DecideStockOpname;
use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Enums\StockOpnameStatus;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimStockOpname;
use App\Models\Simulation\SimStockOpnameLine;
use App\Models\SimWorkspace;
use App\Simulation\Logistics\BarcodeResolver;
use App\Simulation\Logistics\LogisticsAccess;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Satu stok opname: saldo sistem yang dibekukan, hitungan fisik dan alasan selisih per bets,
 * persetujuan koreksi, dan saldo setelah koreksi. Berita acara bisa dicetak.
 */
class OpnameShow extends Component
{
    use InteractsWithSimulation;

    #[Locked]
    public int $opnameId;

    /** @var array<int, array{physical_quantity: string, difference_reason: string}> id baris => isian */
    public array $counts = [];

    public string $note = '';

    /** Kolom pindai (Tahap 3): setiap pindai label bets menambah hitungan fisik 1 satuan dasar atau 1 kemasan. */
    public string $scanCode = '';

    public bool $scanPackage = false;

    /** @var array{tone: string, text: string}|null */
    public ?array $scanResult = null;

    /** Baris yang terakhir bertambah karena pindai (disorot). */
    public ?int $scannedLineId = null;

    public function mount(SimWorkspace $workspace, int $opname): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(LogisticsAccess::canOpen(), 403, 'Halaman ini untuk peran logistik (U-05C).');
        $this->opnameId = SimStockOpname::query()->findOrFail($opname)->id;
        $this->counts = $this->opname()->lines->mapWithKeys(fn (SimStockOpnameLine $line) => [$line->id => [
            'physical_quantity' => $line->physical_quantity === null ? '' : (string) $line->physical_quantity,
            'difference_reason' => (string) $line->difference_reason,
        ]])->all();
    }

    public function save(CountStockOpname $count): void
    {
        if ($this->saveCounts($count) instanceof SimStockOpname) {
            Flux::toast('Hitungan fisik disimpan.', variant: 'success');
        }
    }

    private function saveCounts(CountStockOpname $count): ?SimStockOpname
    {
        $this->validate([
            'counts.*.physical_quantity' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'counts.*.difference_reason' => ['nullable', 'string', 'max:300'],
        ], attributes: ['counts.*.physical_quantity' => 'hitungan fisik', 'counts.*.difference_reason' => 'alasan selisih']);

        return $this->attempt(fn () => $count->record($this->opname(), $this->counts));
    }

    /** Isi semua hitungan fisik yang masih kosong dengan saldo sistem (bantuan bila fisik sama). */
    public function fillMatching(): void
    {
        foreach ($this->opname()->lines as $line) {
            if (($this->counts[$line->id]['physical_quantity'] ?? '') === '') {
                $this->counts[$line->id]['physical_quantity'] = (string) $line->system_quantity;
            }
        }
    }

    /**
     * Pindai saat menghitung fisik: label bets menambah hitungan bets itu; label barang hanya dipakai bila
     * barang itu punya satu bets di lokasi opname. Hitungan belum tersimpan sampai tombol Simpan/Ajukan.
     */
    public function scan(): void
    {
        $code = BarcodeResolver::normalize($this->scanCode);
        $this->scanCode = '';
        $opname = $this->opname();

        if ($code === '' || $opname->status !== StockOpnameStatus::Counting || ! LogisticsAccess::canManageAt($opname->location)) {
            return;
        }

        [$itemCode, $batchNumber] = array_pad(explode(BarcodeResolver::SEPARATOR, $code, 2), 2, null);
        $lines = $opname->lines->filter(fn (SimStockOpnameLine $line) => $line->item->code === $itemCode
            && ($batchNumber === null || $line->batch->batch_number === $batchNumber));

        if ($lines->isEmpty()) {
            $this->scannedLineId = null;
            $this->scanResult = ['tone' => 'danger', 'text' => "Kode {$code} tidak ada di daftar opname {$opname->location->name}. Bila barangnya memang ada di rak, catat sebagai temuan di catatan opname."];

            return;
        }

        if ($lines->count() > 1) {
            $this->scannedLineId = null;
            $this->scanResult = ['tone' => 'warning', 'text' => "{$lines->first()->item->name} punya {$lines->count()} bets di lokasi ini. Pindai label bets supaya hitungan masuk ke bets yang tepat."];

            return;
        }

        $line = $lines->first();
        $step = $this->scanPackage && $line->item->conversionLabel() ? $line->item->package_size : 1;
        $current = (int) ($this->counts[$line->id]['physical_quantity'] ?? 0);
        $this->counts[$line->id]['physical_quantity'] = (string) ($current + $step);
        $this->scannedLineId = $line->id;
        $this->scanResult = ['tone' => 'success', 'text' => "{$line->item->name} bets {$line->batch->batch_number}: +{$step} → hitungan {$this->counts[$line->id]['physical_quantity']} {$line->item->base_unit} (belum disimpan)."];
    }

    public function submit(CountStockOpname $count): void
    {
        if (! $this->saveCounts($count) instanceof SimStockOpname) {
            return;
        }

        if ($this->attempt(fn () => $count->submit($this->opname())) instanceof SimStockOpname) {
            Flux::toast('Hasil opname diajukan. Saldo baru dikoreksi setelah Pemberi Persetujuan menyetujui.', variant: 'success');
        }
    }

    public function openCancel(): void
    {
        $this->openForm('cancel-opname');
    }

    public function openApprove(): void
    {
        $this->openForm('approve-opname');
    }

    public function openReject(): void
    {
        $this->openForm('reject-opname');
    }

    private function openForm(string $modal): void
    {
        $this->resetValidation();
        $this->note = '';
        Flux::modal($modal)->show();
    }

    public function cancel(CountStockOpname $count): void
    {
        $this->validate(['note' => ['required', 'string', 'min:5', 'max:500']], attributes: ['note' => 'alasan pembatalan']);
        $this->finish($this->attempt(fn () => $count->cancel($this->opname(), $this->note)), 'cancel-opname', 'Opname dibatalkan. Saldo tidak berubah.');
    }

    public function approve(DecideStockOpname $decide): void
    {
        $this->validate(['note' => ['nullable', 'string', 'max:500']]);
        $this->finish($this->attempt(fn () => $decide->approve($this->opname(), $this->note)), 'approve-opname', 'Koreksi disetujui. Kartu stok mendapat baris koreksi dan saldo sama dengan hitungan fisik.');
    }

    public function reject(DecideStockOpname $decide): void
    {
        $this->validate(['note' => ['required', 'string', 'min:5', 'max:500']], attributes: ['note' => 'alasan penolakan']);
        $this->finish($this->attempt(fn () => $decide->reject($this->opname(), $this->note)), 'reject-opname', 'Hasil opname ditolak. Saldo tidak berubah.');
    }

    private function finish(mixed $result, string $modal, string $message): void
    {
        if ($result instanceof SimStockOpname) {
            Flux::modal($modal)->close();
            Flux::toast($message, variant: 'success');
        }
    }

    private function opname(): SimStockOpname
    {
        return SimStockOpname::query()
            ->with(['location', 'lines.item', 'lines.batch', 'counter:id,name', 'decider:id,name'])
            ->findOrFail($this->opnameId);
    }

    public function render(): View
    {
        $opname = $this->opname();
        $status = $opname->status;
        $canCount = $status === StockOpnameStatus::Counting && LogisticsAccess::canManageAt($opname->location);

        // Bets yang saldonya berubah sejak opname dibuat (persetujuan akan ditolak sistem).
        $stale = $status->isOpen()
            ? $opname->lines->filter(fn (SimStockOpnameLine $line) => $line->batch->quantity !== $line->system_quantity)->values()
            : collect();

        return $this->simView('livewire.simulation.logistics.opname-show', 'Opname '.$opname->opname_number, [
            'opname' => $opname,
            'counterRole' => SimRole::tryFrom((string) $opname->counter_sim_role)?->label(),
            'canCount' => $canCount,
            'canDecide' => $status === StockOpnameStatus::Submitted && LogisticsAccess::allows(SimAbility::ApproveLogistics),
            'stale' => $stale,
            'nextStep' => match ($status) {
                StockOpnameStatus::Counting => 'Isi hitungan fisik setiap bets. Bila berbeda dengan saldo sistem, tulis alasannya. Setelah semua terisi, ajukan untuk disetujui.',
                StockOpnameStatus::Submitted => 'Menunggu keputusan Pemberi Persetujuan. Saldo belum berubah sampai disetujui.',
                StockOpnameStatus::Approved => 'Selesai. Selisih sudah dikoreksi lewat kartu stok; saldo setelah koreksi = hitungan fisik.',
                StockOpnameStatus::Rejected => 'Ditolak. Saldo tidak berubah; buat opname baru bila perlu.',
                StockOpnameStatus::Cancelled => 'Dibatalkan. Saldo tidak berubah.',
            },
        ]);
    }
}
