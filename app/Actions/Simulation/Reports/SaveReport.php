<?php

namespace App\Actions\Simulation\Reports;

use App\Actions\Simulation\Puskesmas\PuskesmasRules;
use App\Enums\ImportStatus;
use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimImport;
use App\Models\Simulation\SimProgramIndicator;
use App\Models\Simulation\SimReport;
use App\Simulation\Reports\ReportFilters;
use App\Simulation\SimContext;

/**
 * Operator data/analis menyimpan laporan sebagai draf. Angka draf selalu dihitung ulang
 * dari data terbaru; baru dibekukan saat difinalisasi.
 *
 * Di ruang Puskesmas, laporan bulanan cakupan program U-06 (jenis program_coverage) disimpan di tabel yang
 * sama dengan kode fasilitas, program/indikator, desa, dan periode satu bulan (aliran U-06 → U-03).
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

        $puskesmas = SimFacility::query()->orderBy('id')->first()?->isPuskesmas() ?? false;
        if (! $type->availableAt($puskesmas)) {
            throw new BusinessRuleException($puskesmas
                ? 'Laporan ini hanya untuk rumah sakit (data tempat tidur tidak ada di Puskesmas).'
                : 'Laporan cakupan program hanya tersedia di ruang simulasi Puskesmas.');
        }

        $defaultTitle = $type->label().' '.$filters->periodLabel();
        if ($type === ReportType::ProgramCoverage) {
            [$filters, $defaultTitle] = $this->programFilters($filters);
        }

        $title = trim($title) !== '' ? trim($title) : $defaultTitle;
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
                // Cakupan program U-06: indikator (→ program) dan desa.
                'indicator' => $filters->indicatorId,
                'region' => $filters->regionId,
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

    /**
     * Laporan bulanan U-06: indikator wajib, desa (opsional) di wilayah program, periode dibulatkan ke satu
     * bulan yang sudah berjalan.
     *
     * @return array{0: ReportFilters, 1: string}
     */
    private function programFilters(ReportFilters $filters): array
    {
        PuskesmasRules::facility();
        $indicator = SimProgramIndicator::query()->with('program')->find((int) $filters->indicatorId) ?? throw new BusinessRuleException('Pilih indikator program yang dilaporkan.');
        $region = PuskesmasRules::programRegion($indicator->program, $filters->regionId);

        if ($filters->from->startOfMonth()->isAfter(now()->startOfMonth())) {
            throw new BusinessRuleException('Laporan bulanan hanya untuk bulan yang sudah berjalan.');
        }

        $filters = ReportFilters::programMonth($filters->from, $indicator->id, $region?->id);

        return [$filters, "Laporan bulanan {$indicator->code} ".($region !== null ? "{$region->name} " : '').$filters->from->translatedFormat('F Y')];
    }
}
