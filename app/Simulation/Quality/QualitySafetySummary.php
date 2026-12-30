<?php

namespace App\Simulation\Quality;

use App\Enums\AuditStatus;
use App\Enums\FmeaStatus;
use App\Enums\IncidentStatus;
use App\Enums\QualityActionSource;
use App\Enums\QualityActionStatus;
use App\Enums\RiskLevel;
use App\Models\Simulation\SimAudit;
use App\Models\Simulation\SimAuditFinding;
use App\Models\Simulation\SimFmeaSheet;
use App\Models\Simulation\SimIncident;
use App\Models\Simulation\SimQualityAction;
use App\Models\Simulation\SimRisk;
use Illuminate\Support\Collection;

/**
 * Ringkasan keselamatan pasien & perbaikan untuk Dashboard Mutu (rancangan 21, menu Dashboard Mutu: "menampilkan
 * ... tindak lanjut"): insiden, tindak lanjut, temuan audit, risiko, FMEA. Hanya jumlah, tanpa detail insiden.
 */
final class QualitySafetySummary
{
    /**
     * @return array{incidents: array<string, int>, actions: array<string, int>, overdue: Collection<int, SimQualityAction>, findings: array<string, int>, risks: array<string, int>, fmea: array<string, int>}
     */
    public function summary(): array
    {
        $actions = SimQualityAction::query()->get(['id', 'source_type', 'source_id', 'status', 'due_on']);
        $findings = SimAuditFinding::query()->whereHas('audit', fn ($q) => $q->where('status', '!=', AuditStatus::Closed->value))->pluck('id');
        $findingActions = $actions->where('source_type', QualityActionSource::Finding)->whereIn('source_id', $findings->all());

        return [
            'incidents' => [
                'month' => SimIncident::query()->where('reported_at', '>=', now()->startOfMonth())->count(),
                'awaiting' => SimIncident::query()->where('status', IncidentStatus::Reported->value)->count(),
                'late' => SimIncident::query()->where('status', IncidentStatus::Reported->value)->where('review_due_at', '<', now())->count(),
                'investigating' => SimIncident::query()->where('status', IncidentStatus::Investigating->value)->count(),
            ],
            'actions' => [
                'open' => $actions->where('status', QualityActionStatus::Open)->count(),
                'awaiting' => $actions->where('status', QualityActionStatus::AwaitingVerification)->count(),
                'overdue' => $actions->filter(fn (SimQualityAction $a) => $a->isOverdue())->count(),
                'closed' => $actions->where('status', QualityActionStatus::Closed)->count(),
            ],
            'overdue' => SimQualityAction::query()->overdue()->with('pic:id,name')->orderBy('due_on')->limit(5)->get(),
            'findings' => [
                'open_audits' => SimAudit::query()->where('status', '!=', AuditStatus::Closed->value)->count(),
                'open' => $findings->count(),
                'without_action' => $findings->reject(fn (int $id) => $findingActions->contains('source_id', $id))->count(),
            ],
            'risks' => [
                'total' => SimRisk::query()->count(),
                'high' => SimRisk::query()->whereIn('level', [RiskLevel::High->value, RiskLevel::VeryHigh->value])->count(),
                'high_without_residual' => SimRisk::query()->whereIn('level', [RiskLevel::High->value, RiskLevel::VeryHigh->value])->whereNull('residual_level')->count(),
            ],
            'fmea' => [
                'draft' => SimFmeaSheet::query()->where('status', FmeaStatus::Draft->value)->count(),
                'final' => SimFmeaSheet::query()->where('status', FmeaStatus::Final->value)->count(),
            ],
        ];
    }
}
