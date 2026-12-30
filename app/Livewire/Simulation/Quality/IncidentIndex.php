<?php

namespace App\Livewire\Simulation\Quality;

use App\Actions\Simulation\Quality\ReportIncident;
use App\Enums\IncidentGrade;
use App\Enums\IncidentStatus;
use App\Enums\IncidentType;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimIncident;
use App\Models\Simulation\SimPatient;
use App\Models\Simulation\SimQualityUnit;
use App\Models\SimWorkspace;
use App\Simulation\Quality\IncidentAccess;
use App\Simulation\Quality\QualityAccess;
use App\Simulation\Quality\QualityReports;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * U-04 "Insiden Keselamatan Pasien" (Bu Arum: "Melaporkan dan menelaah insiden fiktif, lalu membuat
 * tindakan yang tertaut ke laporan"). Semua peran ruang RS boleh melapor; register (tanpa detail) untuk
 * Pelapor, Tim Mutu, Auditor, Kepala Unit, Pimpinan, dosen. Peran lain hanya melihat laporannya sendiri.
 */
class IncidentIndex extends Component
{
    use InteractsWithSimulation;
    use WithPagination;

    #[Url(as: 'status')]
    public string $status = '';

    #[Url(as: 'jenis')]
    public string $type = '';

    #[Url(as: 'grading')]
    public string $grade = '';

    #[Url(as: 'cari')]
    public string $search = '';

    /** @var array<string, string> */
    public array $report = [];

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        QualityAccess::ensureAny(SimAbility::ReportIncidents, SimAbility::ViewIncidentRegister);
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['status', 'type', 'grade', 'search'], true)) {
            $this->resetPage();
        }
    }

    public function openReport(bool $fromCase = false): void
    {
        if (! QualityAccess::allows(SimAbility::ReportIncidents)) {
            return;
        }

        $case = QualityReports::incidentCase($this->workspace);
        $unit = $fromCase && $case ? SimQualityUnit::query()->where('name', $case['unit'])->value('id') : null;
        $this->resetValidation();
        $this->report = [
            'case_code' => $fromCase && $case ? $case['code'] : '',
            'patient_id' => '',
            'unit_id' => (string) ($unit ?? ''),
            'occurred_at' => $fromCase && $case ? today()->format('Y-m-d').'T'.$case['time'] : now()->format('Y-m-d\TH:i'),
            'incident_type' => '',
            'chronology' => '',
            'immediate_action' => '',
        ];
        Flux::modal('incident-report')->show();
    }

    public function submitReport(ReportIncident $report): void
    {
        $incident = $this->attempt(fn () => $report->handle($this->report));

        if ($incident instanceof SimIncident) {
            Flux::modal('incident-report')->close();
            Flux::toast("Tenggat telaah awal: {$incident->review_due_at->translatedFormat('d M Y H.i')} (2 × 24 jam).", heading: "Laporan {$incident->incident_number} terkirim ke Tim Mutu", variant: 'success');
        }
    }

    public function render(): View
    {
        $register = QualityAccess::canViewAny(SimAbility::ViewIncidentRegister);
        $base = SimIncident::query()->when(! $register, fn ($q) => $q->where('reporter_id', auth()->id()));

        $incidents = (clone $base)->with(['unit', 'rca:id,sim_incident_id,rca_number,status'])
            ->when(IncidentStatus::tryFrom($this->status), fn ($q, IncidentStatus $s) => $q->where('status', $s->value))
            ->when($this->status === 'terlambat', fn ($q) => $q->where('status', IncidentStatus::Reported->value)->where('review_due_at', '<', now()))
            ->when(IncidentType::tryFrom($this->type), fn ($q, IncidentType $t) => $q->where('incident_type', $t->value))
            ->when(IncidentGrade::tryFrom($this->grade), fn ($q, IncidentGrade $g) => $q->where('grade', $g->value))
            ->when(trim($this->search) !== '', fn ($q) => $q->where(fn ($w) => $w->where('incident_number', 'like', '%'.trim($this->search).'%')->orWhere('case_code', 'like', '%'.strtoupper(trim($this->search)).'%')))
            ->orderByDesc('reported_at')->orderByDesc('id')
            ->paginate(20);

        return $this->simView('livewire.simulation.quality.incident-index', 'Insiden Keselamatan Pasien', [
            'register' => $register,
            'canReport' => QualityAccess::allows(SimAbility::ReportIncidents),
            'incidents' => $incidents,
            'detailAllowed' => $incidents->getCollection()->mapWithKeys(fn (SimIncident $i) => [$i->id => IncidentAccess::canViewDetail($i)]),
            'counts' => [
                'all' => (clone $base)->count(),
                'reported' => (clone $base)->where('status', IncidentStatus::Reported->value)->count(),
                'late' => (clone $base)->where('status', IncidentStatus::Reported->value)->where('review_due_at', '<', now())->count(),
                'investigating' => (clone $base)->where('status', IncidentStatus::Investigating->value)->count(),
                'closed' => (clone $base)->where('status', IncidentStatus::Closed->value)->count(),
            ],
            'incidentCase' => QualityReports::incidentCase($this->workspace),
            'units' => SimQualityUnit::query()->orderBy('position')->get(['id', 'name']),
            'patients' => SimPatient::query()->orderBy('rm_number')->get(['id', 'rm_number']),
            'types' => IncidentType::cases(),
            'grades' => IncidentGrade::cases(),
            'statuses' => IncidentStatus::cases(),
        ]);
    }
}
