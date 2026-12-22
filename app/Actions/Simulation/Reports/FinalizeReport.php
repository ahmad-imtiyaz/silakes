<?php

namespace App\Actions\Simulation\Reports;

use App\Enums\ReportStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimReport;
use App\Simulation\Reports\ReportBuilder;
use App\Simulation\SimContext;

/**
 * Membekukan angka laporan: tabel hasil hitung saat ini disalin ke result_snapshot, sehingga
 * laporan final tidak berubah walau data sumber bertambah (dokumen Bu Arum: status draf/final).
 */
class FinalizeReport
{
    public function __construct(private SimContext $sim, private ReportBuilder $builder) {}

    public function handle(SimReport $report): SimReport
    {
        $this->sim->authorize(SimAbility::ManageReports);
        $this->sim->assertInWorkspace($report);

        if ($report->status === ReportStatus::Final) {
            throw new BusinessRuleException('Laporan ini sudah final.');
        }

        $filters = $report->reportFilters();
        $table = $this->builder->build($report->type, $filters);

        $report->update([
            'status' => ReportStatus::Final,
            'result_snapshot' => [
                'table' => $table->toArray(),
                'labels' => $filters->labels(),
                'computed_at' => now()->toIso8601String(),
            ],
            'finalized_by' => auth()->id(),
            'finalized_at' => now(),
        ]);

        $this->sim->activity->log(
            event: 'report_finalized',
            description: "Laporan \"{$report->title}\" difinalisasi",
            subject: $report,
            properties: ['type' => $report->type->value, 'total' => $table->total],
        );

        return $report;
    }
}
