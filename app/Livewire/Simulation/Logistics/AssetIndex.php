<?php

namespace App\Livewire\Simulation\Logistics;

use App\Actions\Simulation\Logistics\PostDepreciation;
use App\Enums\AssetDisposalStatus;
use App\Enums\AssetGroup;
use App\Enums\AssetStatus;
use App\Enums\SimAbility;
use App\Enums\StockLocationType;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimAsset;
use App\Models\Simulation\SimAssetDisposal;
use App\Models\Simulation\SimAssetMovement;
use App\Models\Simulation\SimDepreciationRun;
use App\Models\Simulation\SimStockLocation;
use App\Models\SimWorkspace;
use App\Simulation\Logistics\AssetReports;
use App\Simulation\Logistics\DepreciationSchedule;
use App\Simulation\Logistics\LogisticsAccess;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * U-05C "Integrasi aset" (Tahap 3, rancangan 18 bagian E): register aset dengan nilai buku, mutasi `MTA-`,
 * penghapusan `PHA-`, dan penyusutan bulanan (pratinjau + penetapan `PSY-` oleh Bagian Keuangan).
 */
class AssetIndex extends Component
{
    use InteractsWithSimulation;
    use WithPagination;

    public const TABS = ['register' => 'Register aset', 'mutasi' => 'Mutasi', 'penghapusan' => 'Penghapusan', 'penyusutan' => 'Penyusutan'];

    #[Url(as: 'tab')]
    public string $tab = 'register';

    #[Url(as: 'lokasi')]
    public string $location = '';

    #[Url(as: 'kelompok')]
    public string $group = '';

    #[Url(as: 'status')]
    public string $status = '';

    #[Url(as: 'cari')]
    public string $search = '';

    #[Url(as: 'bulan')]
    public string $month = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(LogisticsAccess::canOpen(), 403, 'Halaman ini untuk peran logistik (U-05C).');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['tab', 'location', 'group', 'status', 'search'], true)) {
            $this->resetPage();
        }
    }

    /** Bulan pilihan tab Penyusutan; bawaan bulan lalu. */
    public static function parseMonth(string $value): CarbonImmutable
    {
        $parsed = ProcurementIndex::parseMonth($value);

        return $parsed !== null && $parsed->lessThanOrEqualTo(now()->startOfMonth()) ? $parsed : now()->toImmutable()->startOfMonth()->subMonth();
    }

    public function post(PostDepreciation $post): void
    {
        $run = $this->attempt(fn () => $post->handle(self::parseMonth($this->month)->format('Y-m')));

        if ($run instanceof SimDepreciationRun) {
            Flux::toast('Total '.rupiah((float) $run->total)." untuk {$run->asset_count} aset. Lembar biaya U-05B kini bisa menarik penyusutan ini.", heading: "Penyusutan {$run->run_number} ditetapkan", variant: 'success');
        }
    }

    /**
     * @return Builder<SimAsset>
     */
    public static function registerQuery(string $location, string $group, string $status, string $search): Builder
    {
        return SimAsset::query()->with(['location', 'item:id,code'])
            ->when(ctype_digit($location), fn ($q) => $q->where('sim_stock_location_id', (int) $location))
            ->when(AssetGroup::tryFrom($group), fn ($q, AssetGroup $g) => $q->where('asset_group', $g->value))
            ->when(AssetStatus::tryFrom($status), fn ($q, AssetStatus $s) => $q->where('status', $s->value), fn ($q) => $status === '' ? $q->where('status', '!=', AssetStatus::Disposed->value) : $q)
            ->when(trim($search) !== '', fn ($q) => $q->where(fn ($w) => $w->where('asset_number', 'like', '%'.trim($search).'%')
                ->orWhere('name', 'like', '%'.trim($search).'%')->orWhere('serial_number', 'like', '%'.trim($search).'%')))
            ->orderBy('asset_number');
    }

    public function render(AssetReports $reports): View
    {
        $active = SimAsset::query()->where('status', '!=', AssetStatus::Disposed->value)->get();
        $month = self::parseMonth($this->month);
        if ($this->tab === 'penyusutan') {
            $this->month = $month->format('Y-m'); // pilihan bulan di layar = bulan yang benar-benar ditampilkan
        }
        $currentMonth = now()->toImmutable()->startOfMonth();

        $firstAcquired = SimAsset::query()->min('acquired_on');
        $months = [];
        $start = $firstAcquired ? CarbonImmutable::parse((string) $firstAcquired)->startOfMonth()->addMonth() : $currentMonth;
        for ($m = $currentMonth; $m->greaterThanOrEqualTo($start) && count($months) < 24; $m = $m->subMonth()) {
            $months[] = $m;
        }

        $data = [
            'tabs' => self::TABS,
            'totals' => [
                'count' => $active->count(),
                'in_storage' => $active->where('status', AssetStatus::InStorage)->count(),
                'cost' => round((float) $active->sum('acquisition_cost'), 2),
                'book' => round($active->sum(fn (SimAsset $asset) => DepreciationSchedule::bookValue($asset)), 2),
                'pending' => SimAssetDisposal::query()->where('status', AssetDisposalStatus::Submitted->value)->count(),
            ],
            'locations' => SimStockLocation::query()->where('type', '!=', StockLocationType::Quarantine->value)->orderBy('id')->get(),
            'groups' => AssetGroup::cases(),
            'statuses' => AssetStatus::cases(),
            'canManage' => LogisticsAccess::allows(SimAbility::ManageAssets),
            'canApprove' => LogisticsAccess::allows(SimAbility::ApproveLogistics),
            'canPost' => LogisticsAccess::allows(SimAbility::PostDepreciation),
        ];

        $data += match ($this->tab) {
            'mutasi' => ['movements' => SimAssetMovement::query()->with(['asset', 'fromLocation', 'toLocation', 'mover:id,name'])->latest('moved_at')->latest('id')->paginate(15)],
            'penghapusan' => ['disposals' => SimAssetDisposal::query()->with(['asset.location', 'requester:id,name', 'decider:id,name'])
                ->orderByRaw('case when status = ? then 0 else 1 end', [AssetDisposalStatus::Submitted->value])->latest('id')->paginate(15)],
            'penyusutan' => [
                'report' => $reports->depreciation($month),
                'selectedMonth' => $month,
                'months' => $months,
                'isPast' => $month->lessThan($currentMonth),
                'runs' => SimDepreciationRun::query()->with('poster:id,name')->latest('period')->get(),
            ],
            default => ['assets' => self::registerQuery($this->location, $this->group, $this->status, $this->search)->paginate(20)],
        };

        return $this->simView('livewire.simulation.logistics.asset-index', 'Aset & Penyusutan', $data);
    }
}
