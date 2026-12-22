<?php

namespace App\Livewire\Simulation\Reports;

use App\Enums\SimAbility;
use App\Enums\VisitStatus;
use App\Livewire\Concerns\HasReportFilters;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimAdmission;
use App\Models\SimWorkspace;
use App\Simulation\CurrentWorkspace;
use App\Simulation\Reports\OperationalStats;
use App\Simulation\SimGate;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Menelusuri angka dasbor ke baris data sumbernya (dokumen Bu Arum: "hubungkan agregat ke
 * sumber bagi peran berwenang"). Hanya Operator Data, Analis, dan dosen; Pimpinan cukup agregat.
 * Query diambil dari OperationalStats yang sama, jadi jumlah barisnya sama dengan angka dasbor.
 */
class SourceData extends Component
{
    use HasReportFilters;
    use InteractsWithSimulation;
    use WithPagination;

    public const TABS = [
        'kunjungan' => 'Kunjungan',
        'rawat-inap' => 'Rawat inap',
        'pembayaran' => 'Pembayaran',
        'rme' => 'Kelengkapan RME',
    ];

    #[Url(as: 'tab')]
    public string $tab = 'kunjungan';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(
            app(CurrentWorkspace::class)->isSupervisor() || app(SimGate::class)->canView(SimAbility::ViewSourceData),
            403,
            'Data sumber hanya untuk Operator Data dan Analis. Pimpinan melihat angka agregat di dasbor.',
        );
        $this->initFilters();

        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'kunjungan';
        }
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['tab', 'preset', 'from', 'to', 'unit', 'payer'], true)) {
            $this->resetPage();
        }
    }

    public function render(): View
    {
        $stats = new OperationalStats($this->filters());
        $filters = $this->filters();

        $admissions = fn () => SimAdmission::query()
            ->where('admitted_at', '<=', $filters->end())
            ->where(fn (Builder $q) => $q->whereNull('discharged_at')->orWhere('discharged_at', '>=', $filters->start()));

        // Total seluruh baris (bukan hanya halaman ini), untuk dicocokkan dengan angka dasbor.
        $totals = match ($this->tab) {
            'rawat-inap' => [
                'Hari perawatan' => number_format($admissions()->get(['admitted_at', 'discharged_at'])
                    ->sum(fn (SimAdmission $a) => OperationalStats::patientDaysWithin($a->admitted_at, $a->discharged_at, $filters)), 0, ',', '.'),
                'Pasien keluar' => number_format($admissions()->whereBetween('discharged_at', [$filters->start(), $filters->end()])->count(), 0, ',', '.'),
            ],
            'pembayaran' => ['Total bersih' => rupiah((float) $stats->paymentQuery()->sum('amount'))],
            default => [],
        };

        $rows = match ($this->tab) {
            'rawat-inap' => $admissions()
                ->with(['visit.patient', 'visit.payer', 'occupancies.bed'])
                ->orderBy('admitted_at')
                ->paginate(25),
            'pembayaran' => $stats->paymentQuery()
                ->with(['bill.visit.patient', 'bill.payer', 'correctedPayment:id,receipt_number'])
                ->orderBy('paid_at')
                ->paginate(25),
            'rme' => $stats->visitQuery()
                ->where('status', VisitStatus::Done->value)
                ->with(['patient', 'serviceUnit', 'medicalRecord.completenessChecks' => fn ($q) => $q->orderBy('checked_at')->orderBy('id')])
                ->orderBy('registered_at')
                ->paginate(25),
            default => $stats->visitQuery()
                ->with(['patient', 'serviceUnit', 'payer'])
                ->orderBy('registered_at')
                ->paginate(25),
        };

        return $this->simView('livewire.simulation.reports.source-data', 'Data Sumber', [
            'rows' => $rows,
            'tabs' => self::TABS,
            'filtersObject' => $filters,
            'totals' => $totals,
        ]);
    }
}
