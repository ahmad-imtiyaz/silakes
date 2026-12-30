<?php

namespace App\Livewire\Simulation\Quality;

use App\Actions\Simulation\Quality\AddAuditFinding;
use App\Actions\Simulation\Quality\CloseAudit;
use App\Actions\Simulation\Quality\RecordAuditResult;
use App\Actions\Simulation\Quality\ReportAudit;
use App\Actions\Simulation\Quality\SaveAudit;
use App\Enums\AuditResult;
use App\Enums\AuditStatus;
use App\Enums\FindingCategory;
use App\Enums\QualityActionSource;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Livewire\Simulation\Quality\Concerns\CreatesQualityActions;
use App\Models\Simulation\SimAudit;
use App\Models\Simulation\SimAuditFinding;
use App\Models\Simulation\SimQualityAction;
use App\Models\Simulation\SimQualityUnit;
use App\Models\SimWorkspace;
use App\Simulation\Quality\QualityAccess;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Detail audit: rencana, daftar periksa kriteria × sampel, persentase kepatuhan, temuan (mayor/minor/observasi)
 * dengan tindakan korektif, laporan, dan penutupan.
 */
class AuditShow extends Component
{
    use CreatesQualityActions;
    use InteractsWithSimulation;

    #[Locked]
    public int $auditId;

    /** @var array<string, string> */
    public array $plan = [];

    #[Locked]
    public ?int $cellCriterion = null;

    #[Locked]
    public ?int $cellSample = null;

    public string $cellResult = '';

    public string $cellEvidence = '';

    /** @var array<string, string> */
    public array $finding = [];

    public string $conclusion = '';

    public function mount(SimWorkspace $workspace, int $audit): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        QualityAccess::ensure();
        $this->auditId = SimAudit::query()->findOrFail($audit)->id;
    }

    private function audit(): SimAudit
    {
        return SimAudit::query()->with(['unit', 'criteria', 'samples.visit:id,visit_number', 'results', 'findings'])->findOrFail($this->auditId);
    }

    public function editPlan(): void
    {
        $audit = $this->audit();
        $this->resetValidation();
        $this->plan = [
            'title' => $audit->title,
            'unit_id' => (string) $audit->sim_quality_unit_id,
            'scope' => $audit->scope,
            'scheduled_on' => $audit->scheduled_on->toDateString(),
            'criteria' => $audit->criteria->pluck('criterion')->implode("\n"),
            'samples' => $audit->samples->pluck('label')->implode("\n"),
            'sample_note' => (string) $audit->sample_note,
        ];
        Flux::modal('audit-plan')->show();
    }

    public function savePlan(SaveAudit $save): void
    {
        if ($this->attempt(fn () => $save->handle($this->audit(), $this->plan), 'Rencana audit diperbarui.') !== null) {
            Flux::modal('audit-plan')->close();
        }
    }

    public function openCell(int $criterion, int $sample): void
    {
        $audit = $this->audit();
        abort_unless($audit->criteria->contains('id', $criterion) && $audit->samples->contains('id', $sample), 404);
        $existing = $audit->results->first(fn ($r) => $r->sim_audit_criterion_id === $criterion && $r->sim_audit_sample_id === $sample);

        $this->resetValidation();
        $this->cellCriterion = $criterion;
        $this->cellSample = $sample;
        $this->cellResult = $existing?->result->value ?? AuditResult::Conforming->value;
        $this->cellEvidence = (string) $existing?->evidence;
        Flux::modal('audit-cell')->show();
    }

    public function saveCell(RecordAuditResult $record): void
    {
        $done = $this->attempt(function () use ($record) {
            $record->handle($this->audit(), (int) $this->cellCriterion, (int) $this->cellSample, $this->cellResult, $this->cellEvidence);

            return true;
        });
        if ($done) {
            Flux::modal('audit-cell')->close();
        }
    }

    public function clearCell(RecordAuditResult $record): void
    {
        if ($this->attempt(fn () => $record->handle($this->audit(), (int) $this->cellCriterion, (int) $this->cellSample, null) ?? true)) {
            Flux::modal('audit-cell')->close();
        }
    }

    public function openFinding(?int $criterion = null): void
    {
        $this->resetValidation();
        $this->finding = ['criterion_id' => (string) ($criterion ?? ''), 'category' => FindingCategory::Minor->value, 'description' => '', 'recommendation' => ''];
        Flux::modal('audit-finding')->show();
    }

    public function saveFinding(AddAuditFinding $add): void
    {
        $finding = $this->attempt(fn () => $add->handle($this->audit(), $this->finding));
        if ($finding instanceof SimAuditFinding) {
            Flux::modal('audit-finding')->close();
            Flux::toast('Buat tindakan korektif untuk temuan ini sebelum audit ditutup.', heading: "Temuan {$finding->finding_number} dicatat", variant: 'success');
        }
    }

    public function actionForFinding(int $finding): void
    {
        $model = $this->audit()->findings->firstWhere('id', $finding);
        if ($model !== null) {
            $this->startAction(QualityActionSource::Finding, $model->id, (string) $model->recommendation);
        }
    }

    public function openReport(): void
    {
        $this->conclusion = '';
        Flux::modal('audit-report')->show();
    }

    public function report(ReportAudit $report): void
    {
        if ($this->attempt(fn () => $report->handle($this->audit(), $this->conclusion), 'Audit dilaporkan; daftar periksa dibekukan.') !== null) {
            Flux::modal('audit-report')->close();
        }
    }

    public function close(CloseAudit $close): void
    {
        $this->attempt(fn () => $close->handle($this->audit()), 'Audit ditutup: semua temuan sudah ditindaklanjuti efektif.');
    }

    public function render(): View
    {
        $audit = $this->audit();
        $actions = SimQualityAction::query()->with('pic:id,name')->fromSource(QualityActionSource::Finding, $audit->findings->modelKeys())->orderBy('id')->get()->groupBy('source_id');
        $results = $audit->results->keyBy(fn ($r) => $r->sim_audit_criterion_id.'-'.$r->sim_audit_sample_id);
        $editable = in_array($audit->status, [AuditStatus::Planned, AuditStatus::InProgress], true);

        return $this->simView('livewire.simulation.quality.audit-show', $audit->audit_number.' · Audit', [
            'audit' => $audit,
            'results' => $results,
            'actionsByFinding' => $actions,
            'compliance' => $audit->compliance(),
            'canManage' => QualityAccess::allows(SimAbility::ManageAudits),
            'editable' => $editable,
            'cellCriterionText' => $audit->criteria->firstWhere('id', $this->cellCriterion)?->criterion,
            'cellSampleText' => $audit->samples->firstWhere('id', $this->cellSample)?->label,
            'auditResults' => AuditResult::cases(),
            'categories' => FindingCategory::cases(),
            'units' => SimQualityUnit::query()->orderBy('position')->get(['id', 'name']),
            ...$this->actionFormData(),
        ]);
    }
}
