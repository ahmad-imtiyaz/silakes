<?php

namespace App\Http\Controllers;

use App\Enums\QualityActionSource;
use App\Enums\QualityActionStatus;
use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Livewire\Simulation\Quality\ActionIndex;
use App\Models\Simulation\SimAudit;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimFmeaSheet;
use App\Models\Simulation\SimIncident;
use App\Models\Simulation\SimQualityAction;
use App\Models\Simulation\SimRisk;
use App\Models\SimWorkspace;
use App\Simulation\Quality\IncidentAccess;
use App\Simulation\Quality\QualityAccess;
use App\Simulation\WorkspaceEntry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Cetakan U-04 bagian keselamatan pasien & perbaikan (rancangan 21, *Cetakan & ekspor*): register insiden
 * (tanpa nama pasien), lembar laporan + RCA, daftar tindakan + hasil verifikasi. Audit, risiko, dan FMEA
 * menyusul di controller yang sama.
 */
class SimQualitySafetyController
{
    public function incidents(Request $request, SimWorkspace $workspace): View
    {
        $facility = $this->enter($request, $workspace, SimAbility::ViewIncidentRegister);

        return view('simulation.print.quality-incidents', [
            'facility' => $facility,
            'incidents' => SimIncident::query()->with(['unit', 'rca:id,sim_incident_id,rca_number,status'])->orderBy('reported_at')->orderBy('id')->get(),
        ]);
    }

    public function incident(Request $request, SimWorkspace $workspace, int $incident): View
    {
        $facility = $this->enter($request, $workspace, SimAbility::ReportIncidents, SimAbility::ViewIncidentRegister);
        $model = SimIncident::query()->with(['unit', 'patient:id,rm_number', 'reporter:id,name', 'reviewer:id,name', 'rca'])->findOrFail($incident);
        abort_unless(IncidentAccess::canViewDetail($model), 403, 'Detail laporan insiden hanya untuk pelapornya, Tim Mutu, Pimpinan, dan dosen.');
        IncidentAccess::open($model);

        $actions = SimQualityAction::query()->with('pic:id,name')
            ->where(fn ($q) => $q->where(fn ($w) => $w->where('source_type', QualityActionSource::Incident->value)->where('source_id', $model->id))
                ->when($model->rca, fn ($w) => $w->orWhere(fn ($r) => $r->where('source_type', QualityActionSource::Rca->value)->where('source_id', $model->rca->id))))
            ->orderBy('id')->get();

        return view('simulation.print.quality-incident', ['facility' => $facility, 'incident' => $model, 'rca' => $model->rca, 'actions' => $actions]);
    }

    public function actions(Request $request, SimWorkspace $workspace): View
    {
        $facility = $this->enter($request, $workspace, SimAbility::ViewQuality);
        $status = (string) $request->query('status', '');
        $source = QualityActionSource::tryFrom((string) $request->query('sumber', ''));

        $actions = SimQualityAction::query()->with(['pic:id,name', 'unit:id,name'])
            ->when($status === 'aktif', fn ($q) => $q->where('status', '!=', QualityActionStatus::Closed->value))
            ->when($status === 'terlambat', fn ($q) => $q->overdue())
            ->when(QualityActionStatus::tryFrom($status), fn ($q, QualityActionStatus $s) => $q->where('status', $s->value))
            ->when($source, fn ($q, QualityActionSource $s) => $q->where('source_type', $s->value))
            ->orderBy('action_number')->get();

        return view('simulation.print.quality-actions', ['facility' => $facility, 'actions' => $actions, 'filterLabel' => ActionIndex::STATUS_FILTERS[$status] ?? 'Semua status', 'source' => $source]);
    }

    public function audit(Request $request, SimWorkspace $workspace, int $audit): View
    {
        $facility = $this->enter($request, $workspace, SimAbility::ViewQuality);
        $model = SimAudit::query()->with(['unit', 'criteria', 'samples', 'results', 'findings'])->findOrFail($audit);

        return view('simulation.print.quality-audit', [
            'facility' => $facility,
            'audit' => $model,
            'compliance' => $model->compliance(),
            'results' => $model->results->keyBy(fn ($r) => $r->sim_audit_criterion_id.'-'.$r->sim_audit_sample_id),
            'actionsByFinding' => SimQualityAction::query()->with('pic:id,name')->fromSource(QualityActionSource::Finding, $model->findings->modelKeys())->orderBy('id')->get()->groupBy('source_id'),
        ]);
    }

    public function risks(Request $request, SimWorkspace $workspace): View
    {
        $facility = $this->enter($request, $workspace, SimAbility::ViewQuality);
        $risks = SimRisk::query()->with(['unit:id,name', 'owner:id,name'])->orderBy('risk_number')->get();

        return view('simulation.print.quality-risks', [
            'facility' => $facility,
            'risks' => $risks,
            'actionsByRisk' => SimQualityAction::query()->fromSource(QualityActionSource::Risk, $risks->modelKeys())->orderBy('id')->get()->groupBy('source_id'),
        ]);
    }

    public function fmea(Request $request, SimWorkspace $workspace, int $fmea): View
    {
        $facility = $this->enter($request, $workspace, SimAbility::ViewQuality);
        $model = SimFmeaSheet::query()->with('modes')->findOrFail($fmea);

        return view('simulation.print.quality-fmea', [
            'facility' => $facility,
            'fmea' => $model,
            'actionsByMode' => SimQualityAction::query()->with('pic:id,name')->fromSource(QualityActionSource::FmeaMode, $model->modes->modelKeys())->orderBy('id')->get()->groupBy('source_id'),
        ]);
    }

    private function enter(Request $request, SimWorkspace $workspace, SimAbility ...$abilities): SimFacility
    {
        $user = $request->user();
        abort_if($user === null, 403);
        app(WorkspaceEntry::class)->enter($user, $workspace, SimRole::tryFrom((string) $request->session()->get(InteractsWithSimulation::roleSessionKey($workspace))));

        return QualityAccess::ensureAny(...$abilities);
    }
}
