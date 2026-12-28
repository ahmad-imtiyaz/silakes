<?php

namespace App\Actions\Simulation\Reports;

use App\Actions\Simulation\Puskesmas\PuskesmasRules;
use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimProgramIndicator;
use App\Models\Simulation\SimReport;
use App\Simulation\Puskesmas\ProgramCheck;
use App\Simulation\Puskesmas\ProgramReportChecks;
use App\Simulation\Reports\ReportBuilder;
use App\Simulation\SimContext;

/**
 * Membekukan angka laporan: tabel hasil hitung saat ini disalin ke result_snapshot, sehingga
 * laporan final tidak berubah walau data sumber bertambah (dokumen Bu Arum: status draf/final).
 *
 * Laporan bulanan cakupan program U-06 menjalankan pemeriksaan V-1–V-5 lebih dulu: V-1/V-2 memblokir,
 * V-3–V-5 boleh final bila laporan diberi catatan. Hasil pemeriksaan ikut dibekukan.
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
        $checks = $report->type === ReportType::ProgramCoverage ? $this->programChecks($report) : null;
        $table = $this->builder->build($report->type, $filters);

        $report->update([
            'status' => ReportStatus::Final,
            'result_snapshot' => [
                'table' => $table->toArray(),
                'labels' => $filters->labels(),
                'computed_at' => now()->toIso8601String(),
                ...($checks !== null ? ['checks' => array_map(fn (ProgramCheck $check) => $check->toArray(), $checks)] : []),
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

    /**
     * @return list<ProgramCheck>
     */
    private function programChecks(SimReport $report): array
    {
        PuskesmasRules::facility();
        $filters = $report->reportFilters();
        $indicator = SimProgramIndicator::query()->find((int) $filters->indicatorId) ?? throw new BusinessRuleException('Indikator laporan tidak ditemukan.');
        $checks = ProgramReportChecks::run($indicator, $filters->from, $filters->regionId !== null ? [$filters->regionId] : null);

        if (ProgramReportChecks::blocked($checks)) {
            $failed = array_filter($checks, fn (ProgramCheck $check) => $check->blocking && ! $check->passed());

            throw new BusinessRuleException('Laporan belum bisa difinalkan: '.implode('; ', array_map(fn (ProgramCheck $check) => "{$check->code} ".implode(', ', $check->details), $failed)).'.');
        }

        if (ProgramReportChecks::hasWarnings($checks) && trim((string) $report->notes) === '') {
            $codes = array_map(fn (ProgramCheck $check) => $check->code, array_filter($checks, fn (ProgramCheck $check) => ! $check->passed()));

            throw new BusinessRuleException('Ada peringatan '.implode(', ', $codes).'. Tulis catatan laporan yang menjelaskan peringatan itu sebelum finalisasi, atau rapikan datanya dulu.');
        }

        return $checks;
    }
}
