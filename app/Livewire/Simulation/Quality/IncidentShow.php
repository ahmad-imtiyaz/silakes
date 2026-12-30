<?php

namespace App\Livewire\Simulation\Quality;

use App\Actions\Simulation\Quality\CloseIncident;
use App\Actions\Simulation\Quality\FinalizeRcaSheet;
use App\Actions\Simulation\Quality\ReviewIncident;
use App\Actions\Simulation\Quality\SaveIncidentInvestigation;
use App\Actions\Simulation\Quality\SaveRcaSheet;
use App\Enums\IncidentGrade;
use App\Enums\IncidentStatus;
use App\Enums\IncidentType;
use App\Enums\InvestigationKind;
use App\Enums\QualityActionSource;
use App\Enums\RcaStatus;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Livewire\Simulation\Quality\Concerns\CreatesQualityActions;
use App\Models\Simulation\SimIncident;
use App\Models\Simulation\SimQualityAction;
use App\Models\SimWorkspace;
use App\Simulation\Quality\IncidentAccess;
use App\Simulation\Quality\QualityAccess;
use App\Simulation\Quality\RcaCauses;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Detail laporan insiden: laporan pelapor, telaah awal + grading (Tim Mutu), investigasi sederhana atau
 * lembar RCA, tindak lanjut tertaut, dan penyelesaian. Hanya untuk pelapornya, Tim Mutu, Pimpinan, dosen;
 * setiap pembukaan dicatat jejak.
 */
class IncidentShow extends Component
{
    use CreatesQualityActions;
    use InteractsWithSimulation;

    #[Locked]
    public int $incidentId;

    public string $rType = '';

    public string $rImpact = '';

    public string $rProbability = '';

    public string $rInvestigation = '';

    public string $rNote = '';

    public string $findings = '';

    public string $rcaTeam = '';

    /** @var list<array{time: string, event: string}> */
    public array $rcaTimeline = [];

    /** @var list<array{category: string, description: string, evidence: string}> */
    public array $rcaCauses = [];

    /** @var list<string> */
    public array $rcaWhys = [];

    public string $rcaRoot = '';

    public string $rcaRecommendation = '';

    public string $closeNote = '';

    public function mount(SimWorkspace $workspace, int $incident): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        QualityAccess::ensureAny(SimAbility::ReportIncidents, SimAbility::ViewIncidentRegister);

        $model = SimIncident::query()->findOrFail($incident);
        abort_unless(IncidentAccess::canViewDetail($model), 403, 'Detail laporan insiden hanya untuk pelapornya, Tim Mutu, Pimpinan, dan dosen.');
        IncidentAccess::open($model);

        $this->incidentId = $model->id;
        $this->rType = $model->incident_type->value;
        $this->findings = (string) $model->simple_findings;
        $this->fillRca($model);
    }

    private function incident(): SimIncident
    {
        return SimIncident::query()->with(['unit', 'patient:id,rm_number', 'reporter:id,name', 'reviewer:id,name', 'rca'])->findOrFail($this->incidentId);
    }

    private function fillRca(SimIncident $incident): void
    {
        $rca = $incident->rca;
        if ($rca === null) {
            return;
        }

        $this->rcaTeam = (string) $rca->team;
        $this->rcaTimeline = array_map(fn (array $row) => ['time' => str_replace(' ', 'T', $row['time']), 'event' => $row['event']], $rca->timeline ?? []);
        $this->rcaCauses = $rca->causes ?? [];
        $this->rcaWhys = $rca->whys ?? [];
        $this->rcaRoot = (string) $rca->root_cause;
        $this->rcaRecommendation = (string) $rca->recommendation;

        if ($rca->status === RcaStatus::Draft) {
            $this->rcaTimeline[] = ['time' => '', 'event' => ''];
            $this->rcaCauses[] = ['category' => '', 'description' => '', 'evidence' => ''];
            $this->rcaWhys = array_pad($this->rcaWhys, max(3, count($this->rcaWhys) + 1), '');
        }
    }

    // ---- Telaah awal (Tim Mutu) ----

    public function submitReview(ReviewIncident $review): void
    {
        $incident = $this->attempt(fn () => $review->handle($this->incident(), [
            'incident_type' => $this->rType,
            'impact' => $this->rImpact,
            'probability' => $this->rProbability,
            'investigation' => $this->rInvestigation,
            'review_note' => $this->rNote,
        ]));

        if ($incident instanceof SimIncident) {
            $this->fillRca($incident->load('rca'));
            Flux::toast($incident->investigation === InvestigationKind::Rca ? "Lembar {$incident->rca->rca_number} dibuka di bawah." : 'Lanjutkan dengan hasil investigasi sederhana dan tindak lanjut.', heading: "Grading {$incident->grade->label()} · {$incident->investigation->label()}", variant: 'success');
        }
    }

    public function saveFindings(SaveIncidentInvestigation $save): void
    {
        $this->attempt(fn () => $save->handle($this->incident(), $this->findings), 'Hasil investigasi sederhana disimpan.');
    }

    // ---- Lembar RCA ----

    public function addTimelineRow(): void
    {
        $this->rcaTimeline[] = ['time' => '', 'event' => ''];
    }

    public function removeTimelineRow(int $index): void
    {
        unset($this->rcaTimeline[$index]);
        $this->rcaTimeline = array_values($this->rcaTimeline);
    }

    public function addCauseRow(): void
    {
        $this->rcaCauses[] = ['category' => '', 'description' => '', 'evidence' => ''];
    }

    public function removeCauseRow(int $index): void
    {
        unset($this->rcaCauses[$index]);
        $this->rcaCauses = array_values($this->rcaCauses);
    }

    public function addWhy(): void
    {
        $this->rcaWhys[] = '';
    }

    public function saveRca(SaveRcaSheet $save): void
    {
        $this->persistRca($save, true);
    }

    private function persistRca(SaveRcaSheet $save, bool $toast): bool
    {
        $rca = $this->incident()->rca;
        if ($rca === null) {
            return false;
        }

        $saved = $this->attempt(fn () => $save->handle($rca, [
            'team' => $this->rcaTeam,
            'timeline' => $this->rcaTimeline,
            'causes' => $this->rcaCauses,
            'whys' => $this->rcaWhys,
            'root_cause' => $this->rcaRoot,
            'recommendation' => $this->rcaRecommendation,
        ]));

        if ($saved !== null) {
            $this->fillRca($this->incident());
            if ($toast) {
                Flux::toast("Lembar {$rca->rca_number} disimpan sebagai draf.", variant: 'success');
            }

            return true;
        }

        return false;
    }

    public function finalizeRca(FinalizeRcaSheet $finalize): void
    {
        if (! $this->persistRca(app(SaveRcaSheet::class), false)) {
            return;
        }

        $rca = $this->incident()->rca;
        $done = $this->attempt(fn () => $finalize->handle($rca));
        if ($done !== null) {
            $this->fillRca($this->incident());
            Flux::toast('Lembar RCA dibekukan. Insiden bisa diselesaikan; tindak lanjutnya dipantau di menu Tindak Lanjut Perbaikan.', heading: "{$rca->rca_number} final", variant: 'success');
        }
    }

    // ---- Tindak lanjut & penyelesaian ----

    public function actionForIncident(): void
    {
        $this->startAction(QualityActionSource::Incident, $this->incidentId);
    }

    public function actionForRca(): void
    {
        $rca = $this->incident()->rca;
        if ($rca !== null) {
            $this->startAction(QualityActionSource::Rca, $rca->id, (string) $rca->recommendation);
        }
    }

    public function openClose(): void
    {
        $this->closeNote = '';
        Flux::modal('incident-close')->show();
    }

    public function closeIncident(CloseIncident $close): void
    {
        $done = $this->attempt(fn () => $close->handle($this->incident(), $this->closeNote));
        if ($done !== null) {
            Flux::modal('incident-close')->close();
            Flux::toast('Laporan insiden selesai ditelaah.', heading: "{$done->incident_number} selesai", variant: 'success');
        }
    }

    public function render(): View
    {
        $incident = $this->incident();
        $preview = ctype_digit($this->rImpact) && ctype_digit($this->rProbability) ? IncidentGrade::fromMatrix((int) $this->rImpact, (int) $this->rProbability) : null;
        $sources = array_filter([QualityActionSource::Incident->value => $incident->id, QualityActionSource::Rca->value => $incident->rca?->id]);

        $actions = SimQualityAction::query()->with('pic:id,name')
            ->where(function ($q) use ($sources) {
                foreach ($sources as $type => $id) {
                    $q->orWhere(fn ($w) => $w->where('source_type', $type)->where('source_id', $id));
                }
            })
            ->orderBy('id')->get();

        return $this->simView('livewire.simulation.quality.incident-show', $incident->incident_number.' · Insiden', [
            'incident' => $incident,
            'rca' => $incident->rca,
            'actions' => $actions,
            'preview' => $preview,
            'canReview' => QualityAccess::allows(SimAbility::ReviewIncidents),
            'types' => IncidentType::cases(),
            'impacts' => IncidentGrade::IMPACTS,
            'probabilities' => IncidentGrade::PROBABILITIES,
            'investigations' => InvestigationKind::cases(),
            'causeCategories' => RcaCauses::CATEGORIES,
            'isOpen' => $incident->status !== IncidentStatus::Closed,
            ...$this->actionFormData(),
        ]);
    }
}
