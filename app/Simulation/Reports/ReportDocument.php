<?php

namespace App\Simulation\Reports;

use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimReport;

/**
 * Isi lengkap satu laporan untuk dicetak atau diekspor: identitas, saringan, status, tabel,
 * dan catatan. Bisa dari laporan tersimpan atau dari rekap yang belum disimpan.
 */
final readonly class ReportDocument
{
    /**
     * @param  array{period: string, unit: string, payer: string, source: string, program: string, region: string}  $labels
     */
    public function __construct(
        public string $title,
        public ReportType $type,
        public string $facility,
        public array $labels,
        public string $status,
        public ReportTable $table,
        public ?string $notes = null,
        public ?string $generatedBy = null,
    ) {}

    public static function fromReport(SimReport $report): self
    {
        $report->loadMissing(['facility', 'generator', 'finalizer']);

        $status = $report->status === ReportStatus::Final
            ? 'Final · angka dibekukan '.$report->finalized_at?->translatedFormat('d M Y H:i').($report->finalizer !== null ? ' oleh '.$report->finalizer->name : '')
            : 'Draf · angka dihitung ulang dari data terbaru';

        return new self(
            title: $report->title,
            type: $report->type,
            facility: (string) $report->facility?->name,
            labels: $report->filterLabels(),
            status: $status,
            table: $report->table(),
            notes: $report->notes,
            generatedBy: $report->generator?->name,
        );
    }

    /** Rekap yang belum disimpan sebagai laporan (dari halaman Rekap). */
    public static function adhoc(ReportType $type, ReportFilters $filters): self
    {
        return new self(
            title: $type->label().' '.$filters->periodLabel(),
            type: $type,
            facility: (string) SimFacility::query()->orderBy('id')->value('name'),
            labels: $filters->labels(),
            status: 'Rekap (belum disimpan sebagai laporan)',
            table: app(ReportBuilder::class)->build($type, $filters),
        );
    }

    public function fileName(string $extension): string
    {
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', mb_strtolower($this->title)), '-');

        return 'simulasi-'.($slug !== '' ? $slug : 'laporan').'.'.$extension;
    }
}
