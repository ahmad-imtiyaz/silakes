<?php

namespace App\Livewire\Simulation\Logistics;

use App\Actions\Simulation\Logistics\DecideAssetDisposal;
use App\Actions\Simulation\Logistics\MoveAsset;
use App\Actions\Simulation\Logistics\RequestAssetDisposal;
use App\Actions\Simulation\Logistics\SaveAsset;
use App\Enums\AssetCondition;
use App\Enums\AssetDisposalReason;
use App\Enums\AssetDisposalStatus;
use App\Enums\SimAbility;
use App\Enums\StockLocationType;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimAsset;
use App\Models\Simulation\SimAssetDisposal;
use App\Models\Simulation\SimAssetMovement;
use App\Models\Simulation\SimStockLocation;
use App\Models\Simulation\SimTemperaturePoint;
use App\Models\SimWorkspace;
use App\Simulation\Logistics\DepreciationSchedule;
use App\Simulation\Logistics\LogisticsAccess;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Detail aset `AST-` (Tahap 3, rancangan 18 bagian E): data & asal perolehan, nilai buku, ubah data, mutasi,
 * pengajuan & keputusan penghapusan, riwayat mutasi, dan jadwal penyusutan yang sudah ditetapkan.
 */
class AssetShow extends Component
{
    use InteractsWithSimulation;

    #[Locked]
    public int $assetId;

    public string $name = '';

    public string $serial = '';

    public string $condition = '';

    public string $notes = '';

    public string $moveTo = '';

    public string $moveReason = '';

    public string $disposalReason = '';

    public string $disposalExplanation = '';

    public string $decisionNote = '';

    public function mount(SimWorkspace $workspace, int $asset): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(LogisticsAccess::canOpen(), 403, 'Halaman ini untuk peran logistik (U-05C).');

        $this->assetId = $asset;
        $this->asset();
    }

    private function asset(): SimAsset
    {
        return SimAsset::query()->with(['item', 'location.costCenter', 'receiptLine.receipt.order'])->findOrFail($this->assetId);
    }

    private function pendingDisposal(): ?SimAssetDisposal
    {
        return SimAssetDisposal::query()->where('sim_asset_id', $this->assetId)->where('status', AssetDisposalStatus::Submitted->value)->latest('id')->first();
    }

    public function openEdit(): void
    {
        $asset = $this->asset();
        $this->resetValidation();
        $this->name = $asset->name;
        $this->serial = (string) $asset->serial_number;
        $this->condition = $asset->condition->value;
        $this->notes = (string) $asset->notes;
        Flux::modal('asset-edit')->show();
    }

    public function save(SaveAsset $save): void
    {
        $result = $this->attempt(fn () => $save->handle($this->asset(), ['name' => $this->name, 'serial_number' => $this->serial, 'condition' => $this->condition, 'notes' => $this->notes]));

        if ($result instanceof SimAsset) {
            Flux::modal('asset-edit')->close();
            Flux::toast('Data aset diperbarui.', variant: 'success');
        }
    }

    public function openMove(): void
    {
        $this->resetValidation();
        $this->moveTo = '';
        $this->moveReason = '';
        Flux::modal('asset-move')->show();
    }

    public function move(MoveAsset $move): void
    {
        $this->validate(['moveTo' => ['required', 'integer'], 'moveReason' => ['required', 'string', 'max:255']], attributes: ['moveTo' => 'lokasi tujuan', 'moveReason' => 'alasan']);

        $result = $this->attempt(fn () => $move->handle($this->asset(), SimStockLocation::query()->findOrFail((int) $this->moveTo), $this->moveReason));

        if ($result instanceof SimAssetMovement) {
            Flux::modal('asset-move')->close();
            Flux::toast("Aset kini di {$result->toLocation->name}. Cetak berita acara serah terima bila diperlukan.", heading: "Mutasi {$result->movement_number} dicatat", variant: 'success');
        }
    }

    public function openDisposal(): void
    {
        $this->resetValidation();
        $this->disposalReason = $this->asset()->condition === AssetCondition::MajorDamage ? AssetDisposalReason::MajorDamage->value : '';
        $this->disposalExplanation = '';
        Flux::modal('asset-disposal')->show();
    }

    public function requestDisposal(RequestAssetDisposal $request): void
    {
        $this->validate(['disposalReason' => ['required', 'string'], 'disposalExplanation' => ['required', 'string', 'max:500']], attributes: ['disposalReason' => 'alasan', 'disposalExplanation' => 'keterangan']);

        $result = $this->attempt(fn () => $request->handle($this->asset(), AssetDisposalReason::from($this->disposalReason), $this->disposalExplanation));

        if ($result instanceof SimAssetDisposal) {
            Flux::modal('asset-disposal')->close();
            Flux::toast('Menunggu keputusan Pemberi Persetujuan.', heading: "Penghapusan {$result->disposal_number} diajukan", variant: 'success');
        }
    }

    public function approve(DecideAssetDisposal $decide): void
    {
        $disposal = $this->pendingDisposal();
        $result = $disposal ? $this->attempt(fn () => $decide->approve($disposal, trim($this->decisionNote) !== '' ? $this->decisionNote : null)) : null;

        if ($result instanceof SimAssetDisposal) {
            Flux::modal('asset-decision')->close();
            Flux::toast('Nilai buku saat dihapus: '.rupiah((float) $result->book_value).'. Aset tidak lagi disusutkan sesudah bulan ini.', heading: "Penghapusan {$result->disposal_number} disetujui", variant: 'success');
        }
    }

    public function reject(DecideAssetDisposal $decide): void
    {
        $disposal = $this->pendingDisposal();
        $result = $disposal ? $this->attempt(fn () => $decide->reject($disposal, $this->decisionNote)) : null;

        if ($result instanceof SimAssetDisposal) {
            Flux::modal('asset-decision')->close();
            Flux::toast('Aset tetap tercatat.', heading: "Penghapusan {$result->disposal_number} ditolak", variant: 'warning');
        }
    }

    public function render(): View
    {
        $asset = $this->asset();
        $pending = $this->pendingDisposal();
        $canManage = LogisticsAccess::allows(SimAbility::ManageAssets) && ! $asset->isDisposed();
        $lastMonth = now()->toImmutable()->startOfMonth()->subMonth();
        $firstMonth = CarbonImmutable::instance($asset->acquired_on)->startOfMonth()->addMonth();

        return $this->simView('livewire.simulation.logistics.asset-show', 'Aset '.$asset->asset_number, [
            'asset' => $asset,
            'pending' => $pending,
            'monthly' => DepreciationSchedule::monthly($asset),
            'accumulated' => DepreciationSchedule::accumulatedThrough($asset, $lastMonth),
            'bookValue' => DepreciationSchedule::bookValue($asset),
            'firstMonth' => $firstMonth,
            'lastMonth' => $firstMonth->addMonths(max(1, (int) $asset->useful_life_months) - 1),
            'movements' => $asset->movements()->with(['fromLocation', 'toLocation', 'mover:id,name'])->latest('moved_at')->latest('id')->get(),
            'disposals' => $asset->disposals()->with(['requester:id,name', 'decider:id,name'])->latest('id')->get(),
            'depreciations' => $asset->depreciations()->with(['run', 'costCenter'])->get()->sortByDesc(fn ($line) => $line->run->period)->values(),
            'points' => SimTemperaturePoint::query()->where('sim_asset_id', $asset->id)->get(),
            'destinations' => SimStockLocation::query()->where('type', '!=', StockLocationType::Quarantine->value)->where('id', '!=', $asset->sim_stock_location_id)->orderBy('id')->get(),
            'conditions' => AssetCondition::cases(),
            'reasons' => AssetDisposalReason::cases(),
            'canManage' => $canManage,
            'canMove' => $canManage && $pending === null,
            'canRequestDisposal' => $canManage && $pending === null,
            'canDecide' => $pending !== null && LogisticsAccess::allows(SimAbility::ApproveLogistics),
        ]);
    }
}
