<?php

namespace App\Models\Simulation;

use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use App\Simulation\Puskesmas\ProgramCheck;
use App\Simulation\Puskesmas\ProgramReportChecks;
use App\Simulation\Reports\ReportBuilder;
use App\Simulation\Reports\ReportFilters;
use App\Simulation\Reports\ReportTable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Laporan U-03; angka disalin ke result_snapshot saat final.
 */
#[Fillable(['sim_workspace_id', 'sim_facility_id', 'type', 'title', 'period_start', 'period_end', 'filters', 'result_snapshot', 'notes', 'status', 'generated_by', 'finalized_by', 'finalized_at'])]
class SimReport extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ReportType::class,
            'period_start' => 'date',
            'period_end' => 'date',
            'filters' => 'array',
            'result_snapshot' => 'array',
            'status' => ReportStatus::class,
            'finalized_at' => 'datetime',
        ];
    }

    /** Saringan laporan (periode dari kolom tanggal; unit, penjamin, dan sumber data dari filters). */
    public function reportFilters(): ReportFilters
    {
        return ReportFilters::fromArray([
            ...($this->filters ?? []),
            'from' => $this->period_start->toDateString(),
            'to' => $this->period_end->toDateString(),
        ]);
    }

    /**
     * Tabel laporan: draf dihitung ulang dari data terbaru, final memakai angka yang dibekukan.
     */
    public function table(): ReportTable
    {
        if ($this->status === ReportStatus::Final && is_array($this->result_snapshot['table'] ?? null)) {
            return ReportTable::fromArray($this->result_snapshot['table']);
        }

        return app(ReportBuilder::class)->build($this->type, $this->reportFilters());
    }

    /**
     * Keterangan saringan; untuk laporan final memakai salinan saat difinalisasi.
     *
     * @return array{period: string, unit: string, payer: string, source: string, program: string, region: string}
     */
    public function filterLabels(): array
    {
        if ($this->status === ReportStatus::Final && is_array($this->result_snapshot['labels'] ?? null)) {
            /** @var array{period: string, unit: string, payer: string, source?: string, program?: string, region?: string} $labels */
            $labels = $this->result_snapshot['labels'];

            // Laporan final sebelum ada pilihan sumber data selalu dari transaksi aplikasi.
            return [...$labels, 'source' => $labels['source'] ?? ReportFilters::SOURCE_APP, 'program' => $labels['program'] ?? '–', 'region' => $labels['region'] ?? 'Semua desa wilayah program'];
        }

        return $this->reportFilters()->labels();
    }

    /**
     * Pemeriksaan V-1–V-5 laporan cakupan program U-06: laporan final memakai hasil yang dibekukan, draf
     * diperiksa ulang dari data terbaru. Jenis laporan lain tidak punya pemeriksaan ini.
     *
     * @return list<ProgramCheck>
     */
    public function programChecks(): array
    {
        if ($this->type !== ReportType::ProgramCoverage) {
            return [];
        }

        if ($this->status === ReportStatus::Final) {
            return array_values(array_map(fn ($check) => ProgramCheck::fromArray((array) $check), (array) ($this->result_snapshot['checks'] ?? [])));
        }

        $filters = $this->reportFilters();
        $indicator = SimProgramIndicator::query()->find((int) $filters->indicatorId);

        return $indicator === null ? [] : ProgramReportChecks::run($indicator, $filters->from, $filters->regionId !== null ? [$filters->regionId] : null);
    }

    /**
     * @return BelongsTo<SimFacility, $this>
     */
    public function facility(): BelongsTo
    {
        return $this->belongsTo(SimFacility::class, 'sim_facility_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }
}
