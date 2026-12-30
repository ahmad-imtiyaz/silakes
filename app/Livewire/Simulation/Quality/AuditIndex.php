<?php

namespace App\Livewire\Simulation\Quality;

use App\Actions\Simulation\Quality\SaveAudit;
use App\Enums\AuditStatus;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimAudit;
use App\Models\Simulation\SimQualityUnit;
use App\Models\SimWorkspace;
use App\Simulation\Quality\QualityAccess;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * U-04 "Audit Mutu Internal" (Bu Arum: "Menyusun daftar periksa, mencatat sampel, menemukan ketidaksesuaian,
 * dan memantau tindakan korektif"). Auditor menyusun & melaksanakan; Tim Mutu, Kepala Unit, Pimpinan, dosen membaca.
 */
class AuditIndex extends Component
{
    use InteractsWithSimulation;

    #[Url(as: 'status')]
    public string $status = '';

    /** @var array<string, string> */
    public array $plan = [];

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        QualityAccess::ensure();
    }

    public function openPlan(): void
    {
        $this->resetValidation();
        $this->plan = ['title' => '', 'unit_id' => '', 'scope' => '', 'scheduled_on' => today()->toDateString(), 'criteria' => '', 'samples' => '', 'sample_note' => ''];
        Flux::modal('audit-plan')->show();
    }

    public function savePlan(SaveAudit $save): void
    {
        $audit = $this->attempt(fn () => $save->handle(null, $this->plan));
        if ($audit instanceof SimAudit) {
            $this->redirectRoute('sim.quality.audit', ['workspace' => $this->workspace, 'audit' => $audit->id], navigate: true);
        }
    }

    public function render(): View
    {
        $audits = SimAudit::query()->with(['unit', 'criteria:id,sim_audit_id', 'samples:id,sim_audit_id', 'results:id,sim_audit_id,sim_audit_criterion_id,result'])->withCount('findings')
            ->when(AuditStatus::tryFrom($this->status), fn ($q, AuditStatus $s) => $q->where('status', $s->value))
            ->orderByDesc('scheduled_on')->orderByDesc('id')->get();

        return $this->simView('livewire.simulation.quality.audit-index', 'Audit Mutu Internal', [
            'audits' => $audits,
            'canManage' => QualityAccess::allows(SimAbility::ManageAudits),
            'statuses' => AuditStatus::cases(),
            'units' => SimQualityUnit::query()->orderBy('position')->get(['id', 'name']),
        ]);
    }
}
