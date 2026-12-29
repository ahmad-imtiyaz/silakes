<?php

namespace App\Livewire\Simulation\Logistics;

use App\Actions\Simulation\Logistics\FetchSensorReadings;
use App\Actions\Simulation\Logistics\RecordManualTemperature;
use App\Enums\SimAbility;
use App\Enums\TemperatureExcursionStatus;
use App\Enums\TemperatureSource;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimTemperatureExcursion;
use App\Models\Simulation\SimTemperaturePoint;
use App\Models\Simulation\SimTemperatureReading;
use App\Models\SimWorkspace;
use App\Simulation\Logistics\LogisticsAccess;
use App\Simulation\Logistics\TemperatureMonitor;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * U-05C "Pemantauan suhu digital" (Tahap 3, rancangan 18 bagian D): kartu per titik pantau, grafik 24 jam / 7 hari
 * dengan pita batas, ambil data sensor tiruan, catatan manual, dan daftar penyimpangan.
 */
class TemperatureIndex extends Component
{
    use InteractsWithSimulation;
    use WithPagination;

    public const RANGES = ['24j' => '24 jam terakhir', '7h' => '7 hari terakhir'];

    #[Url(as: 'tab')]
    public string $tab = 'titik';

    #[Url(as: 'titik')]
    public string $point = '';

    #[Url(as: 'rentang')]
    public string $range = '24j';

    #[Url(as: 'status')]
    public string $status = '';

    public string $formPoint = '';

    public string $formAt = '';

    public string $formTemperature = '';

    public string $formNote = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(LogisticsAccess::canOpen(), 403, 'Halaman ini untuk peran logistik (U-05C).');
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function fetchSensor(FetchSensorReadings $fetch): void
    {
        $result = $this->attempt(fn () => $fetch->handle());

        if (is_array($result)) {
            $numbers = array_map(fn (SimTemperatureExcursion $e) => $e->excursion_number, $result['excursions']);
            Flux::toast(
                $numbers === [] ? 'Tidak ada penyimpangan baru.' : 'Penyimpangan tercatat: '.implode(', ', array_unique($numbers)).'. Buka tab Penyimpangan untuk menindaklanjuti.',
                heading: $result['readings'] > 0 ? angka($result['readings']).' bacaan sensor baru' : 'Data sensor sudah terbaru',
                variant: $numbers === [] ? 'success' : 'warning',
            );
        }
    }

    public function openManual(?int $pointId = null): void
    {
        $this->resetValidation();
        $this->formPoint = (string) ($pointId ?? $this->selectedPoint()?->id ?? '');
        $this->formAt = now()->format('Y-m-d\TH:i');
        $this->formTemperature = '';
        $this->formNote = '';
        Flux::modal('manual-reading')->show();
    }

    public function recordManual(RecordManualTemperature $record): void
    {
        $this->validate([
            'formPoint' => ['required', 'integer'],
            'formAt' => ['required', 'string'],
            'formTemperature' => ['required', 'string', 'max:10'],
            'formNote' => ['nullable', 'string', 'max:255'],
        ], attributes: ['formPoint' => 'titik pantau', 'formAt' => 'jam pembacaan', 'formTemperature' => 'suhu', 'formNote' => 'catatan']);

        $point = SimTemperaturePoint::query()->findOrFail((int) $this->formPoint);
        $result = $this->attempt(fn () => $record->handle($point, str_replace('T', ' ', $this->formAt), $this->formTemperature, $this->formNote));

        if (is_array($result)) {
            Flux::modal('manual-reading')->close();
            $this->point = $point->code;
            $numbers = array_map(fn (SimTemperatureExcursion $e) => $e->excursion_number, $result['excursions'] ?? []);
            Flux::toast(
                $numbers === [] ? "Catatan manual {$point->name} disimpan." : 'Suhu di luar batas. Penyimpangan tercatat: '.implode(', ', $numbers).'.',
                heading: 'Catatan suhu disimpan',
                variant: $numbers === [] ? 'success' : 'warning',
            );
        }
    }

    private function selectedPoint(): ?SimTemperaturePoint
    {
        $points = SimTemperaturePoint::query()->with(['location', 'asset'])->orderBy('code')->get();

        return $points->firstWhere('code', $this->point) ?? $points->first();
    }

    public function render(TemperatureMonitor $monitor): View
    {
        $selected = $this->selectedPoint();
        $range = array_key_exists($this->range, self::RANGES) ? $this->range : '24j';
        $to = CarbonImmutable::now();
        $from = $range === '7h' ? $to->subDays(7) : $to->subDay();
        $readings = $selected !== null ? $monitor->readings($selected, $from, $to) : collect();

        $daily = $range === '7h' && $selected !== null
            ? $readings->groupBy(fn (SimTemperatureReading $r) => $r->read_at->format('Y-m-d'))
                ->map(fn ($rows, $day) => ['date' => CarbonImmutable::parse($day), ...TemperatureMonitor::stats($selected, $rows), 'manual' => $rows->where('source', TemperatureSource::Manual)->count()])
                ->sortKeysDesc()->values()
            : collect();

        $statusFilter = TemperatureExcursionStatus::tryFrom($this->status);

        return $this->simView('livewire.simulation.logistics.temperature-index', 'Pemantauan Suhu', [
            'summaries' => $monitor->points(),
            'selected' => $selected,
            'rangeKey' => $range,
            'from' => $from,
            'to' => $to,
            'readings' => $readings,
            'chartPoints' => TemperatureMonitor::chartPoints($readings),
            'stats' => $selected !== null ? TemperatureMonitor::stats($selected, $readings) : null,
            'daily' => $daily,
            'months' => $selected !== null ? $monitor->months($selected) : [],
            'openCount' => SimTemperatureExcursion::query()->whereIn('status', [TemperatureExcursionStatus::Open->value, TemperatureExcursionStatus::Handled->value])->count(),
            'excursions' => $this->tab === 'penyimpangan'
                ? SimTemperatureExcursion::query()->with(['point', 'handler:id,name', 'verifier:id,name'])
                    ->when($statusFilter, fn ($q, TemperatureExcursionStatus $s) => $q->where('status', $s->value))
                    ->latest('started_at')->latest('id')->paginate(15)
                : null,
            'statuses' => TemperatureExcursionStatus::cases(),
            'allPoints' => SimTemperaturePoint::query()->orderBy('code')->get(),
            'canMonitor' => LogisticsAccess::allows(SimAbility::MonitorTemperature),
        ]);
    }
}
