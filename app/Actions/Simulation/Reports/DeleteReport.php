<?php

namespace App\Actions\Simulation\Reports;

use App\Enums\ReportStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimReport;
use App\Simulation\SimContext;

/**
 * Hanya draf yang boleh dihapus. Laporan final tetap tersimpan sebagai jejak.
 */
class DeleteReport
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimReport $report): void
    {
        $this->sim->authorize(SimAbility::ManageReports);
        $this->sim->assertInWorkspace($report);

        if ($report->status === ReportStatus::Final) {
            throw new BusinessRuleException('Laporan final tidak bisa dihapus.');
        }

        $this->sim->activity->log(event: 'report_deleted', description: "Draf laporan \"{$report->title}\" dihapus", subject: $report);
        $report->delete();
    }
}
