<?php

namespace App\Actions\Simulation\Quality;

use App\Enums\AuditStatus;
use App\Enums\QualityActionSource;
use App\Enums\QualityActionStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAudit;
use App\Models\Simulation\SimQualityAction;
use App\Simulation\SimContext;

/**
 * Menutup audit setelah setiap temuan punya tindak lanjut dan semua tindakannya terverifikasi efektif
 * ("lalu memverifikasi hasil perbaikan", rancangan 21 tafsiran 8).
 */
class CloseAudit
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimAudit $audit): SimAudit
    {
        $this->sim->authorize(SimAbility::ManageAudits);
        QualityRules::facility();
        $this->sim->assertInWorkspace($audit);

        if ($audit->status !== AuditStatus::Reported) {
            throw new BusinessRuleException('Audit ditutup setelah dilaporkan.');
        }

        $findings = $audit->findings()->get();
        $actions = SimQualityAction::query()->fromSource(QualityActionSource::Finding, $findings->modelKeys())->get()->groupBy('source_id');

        $withoutAction = $findings->filter(fn ($finding) => ! $actions->has($finding->id))->pluck('finding_number');
        if ($withoutAction->isNotEmpty()) {
            throw new BusinessRuleException('Temuan belum punya tindak lanjut: '.$withoutAction->implode(', ').'.');
        }

        $open = $actions->flatten()->filter(fn (SimQualityAction $action) => $action->status !== QualityActionStatus::Closed)->pluck('action_number');
        if ($open->isNotEmpty()) {
            throw new BusinessRuleException('Tindak lanjut belum terverifikasi efektif: '.$open->implode(', ').'.');
        }

        $audit->update(['status' => AuditStatus::Closed, 'closed_by' => auth()->id(), 'closed_at' => now()]);
        $this->sim->activity->log('audit_closed', "Menutup audit {$audit->audit_number}", $audit);

        return $audit;
    }
}
