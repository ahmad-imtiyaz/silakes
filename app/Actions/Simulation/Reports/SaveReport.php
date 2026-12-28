<?php

namespace App\Actions\Simulation\Reports;

use App\Enums\ImportStatus;
use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimImport;
use App\Models\Simulation\SimReport;
use App\Simulation\Reports\ReportFilters;
use App\Simulation\SimContext;

/**
 * Operator data/analis menyimpan laporan sebagai draf. Angka draf selalu dihitung ulang
 * dari data terbaru; baru dibekukan saat difinalisasi.
 */
class SaveReport
{
    public function __construct(private SimContext $sim) {}

    public function handle(ReportType $type, ReportFilters $filters, string $title, ?string $notes = null, ?SimReport $report = null): SimReport
    {
        $this->sim->authorize(SimAbility::ManageReports);

        if ($report !== null) {
            $this->sim->assertInWorkspace($report);

            if ($report->status === ReportStatus::Final) {
                throw new BusinessRuleException('Laporan final tidak bisa diubah. Buat laporan baru bila perlu koreksi.');
            }
        }

        // Sumber impor: harus impor final di workspace ini, dan jenis rekapnya ada di data impor.
        if ($filters->fromImport()) {
            if (! $type->supportsImport()) {
                throw new BusinessRuleException(ReportType::IMPORT_UNSUPPORTED);
            }

            if (! SimImport::query()->where('status', ImportStatus::Final->value)->whereKey($filters->importId)->exists()) {
                throw new BusinessRuleException('Sumber data harus impor yang sudah final (diverifikasi Analis).');
            }
        }

        $title = trim($title) !== '' ? trim($title) : $type->label().' '.$filters->periodLabel();
        $notes = trim((string) $notes);

        $attributes = [
            'type' => $type,
            'title' => mb_substr($title, 0, 150),
            'period_start' => $filters->from->toDateString(),
            'period_end' => $filters->to->toDateString(),
            'filters' => [
                'unit' => $type->usesUnitAndPayerFilters() ? $filters->unitId : null,
                'payer' => $type->usesUnitAndPayerFilters() ? $filters->payerId : null,
                // Sumber data ikut disimpan (dokumen Bu Arum: laporan memuat sumber).
                'source' => $filters->importId,
            ],
            'notes' => $notes === '' ? null : $notes,
        ];

        if ($report === null) {
            $report = SimReport::query()->create([
                ...$attributes,
                'sim_facility_id' => SimFacility::query()->orderBy('id')->value('id'),
                'status' => ReportStatus::Draft,
                'generated_by' => auth()->id(),
            ]);

            $this->sim->activity->log(event: 'report_created', description: "Laporan \"{$report->title}\" dibuat (draf)", subject: $report, properties: ['type' => $type->value, 'filters' => $filters->toArray()]);

            return $report;
        }

        $report->update($attributes);
        $this->sim->activity->log(event: 'report_updated', description: "Draf laporan \"{$report->title}\" diperbarui", subject: $report, properties: ['filters' => $filters->toArray()]);

        return $report;
    }
}
