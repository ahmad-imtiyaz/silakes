<?php

namespace App\Livewire\Simulation\Exchange;

use App\Enums\ExchangeStatus;
use App\Enums\ExchangeType;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Livewire\Simulation\Reports\Dashboard;
use App\Models\Simulation\SimExchangeLog;
use App\Models\SimWorkspace;
use App\Simulation\CurrentWorkspace;
use App\Simulation\Exchange\ExchangeOverview;
use App\Simulation\SimGate;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * U-03 "Demo pertukaran data" (dokumen Bu Arum): daftar kunjungan selesai beserta status kirim
 * atau gagal, dan log pengiriman. Operator Data, Analis, dan dosen melihat rinciannya; Pimpinan
 * hanya kartu jumlah. Rancangan: docs/erd/10-u03-pertukaran-data.md.
 */
class ExchangeIndex extends Component
{
    use InteractsWithSimulation;
    use WithPagination;

    public const TABS = ['kunjungan' => 'Kunjungan', 'log' => 'Log pengiriman'];

    #[Url(as: 'tab')]
    public string $tab = 'kunjungan';

    /** Saringan tab Kunjungan: status kirim dan kata kunci. */
    #[Url(as: 'status')]
    public string $state = '';

    #[Url(as: 'cari')]
    public string $search = '';

    /** Saringan tab Log: jenis, hasil, dan tanggal percobaan. */
    #[Url(as: 'jenis')]
    public string $logType = '';

    #[Url(as: 'hasil')]
    public string $logStatus = '';

    #[Url(as: 'dari')]
    public string $from = '';

    #[Url(as: 'sampai')]
    public string $to = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(self::canOpen(), 403, 'Halaman ini untuk Operator Data, Analis, dan Pimpinan.');

        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'kunjungan';
        }
    }

    /** Peran U-03 dan dosen pengampu. */
    public static function canOpen(): bool
    {
        return Dashboard::canOpen() || app(SimGate::class)->canView(SimAbility::ExchangeData);
    }

    /** Rincian (data tingkat pasien) hanya untuk Operator Data, Analis, dan dosen. */
    public static function canSeeDetails(): bool
    {
        return app(CurrentWorkspace::class)->isSupervisor() || app(SimGate::class)->canView(SimAbility::ViewSourceData);
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['tab', 'state', 'search', 'logType', 'logStatus', 'from', 'to'], true)) {
            $this->resetPage();
        }
    }

    /**
     * Saringan log, juga dipakai tautan ekspor.
     *
     * @return array{type: string, status: string, from: string, to: string}
     */
    public function logFilters(): array
    {
        return ['type' => $this->logType, 'status' => $this->logStatus, 'from' => $this->from, 'to' => $this->to];
    }

    public function render(): View
    {
        $details = self::canSeeDetails();
        $visits = null;
        $logs = null;
        $states = collect();

        if ($details && $this->tab === 'kunjungan') {
            $visits = ExchangeOverview::visits(array_key_exists($this->state, ExchangeOverview::STATES) ? $this->state : '', $this->search)
                ->with(['patient:id,rm_number,name', 'serviceUnit:id,name', 'medicalRecord.codes.referenceCode'])
                ->latest('finished_at')
                ->latest('id')
                ->paginate(15);

            $states = SimExchangeLog::query()
                ->where('type', ExchangeType::VisitBundle->value)
                ->whereIn('sim_visit_id', $visits->pluck('id'))
                ->get()
                ->groupBy('sim_visit_id')
                ->map(fn ($group) => ExchangeOverview::stateOf($group));
        }

        if ($details && $this->tab === 'log') {
            $logs = ExchangeOverview::logs($this->logFilters())->paginate(20);
        }

        return $this->simView('livewire.simulation.exchange.exchange-index', 'Pertukaran Data', [
            'counts' => ExchangeOverview::counts(),
            'details' => $details,
            'visits' => $visits,
            'sendStates' => $states,
            'logs' => $logs,
            'types' => ExchangeType::cases(),
            'statuses' => ExchangeStatus::cases(),
            'canSend' => $this->allows(SimAbility::ExchangeData),
        ]);
    }
}
