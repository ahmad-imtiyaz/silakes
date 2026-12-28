<?php

namespace App\Simulation\Puskesmas;

use App\Models\Simulation\SimProgramActivity;
use App\Models\Simulation\SimProgramIndicator;
use App\Simulation\Reports\ReportFilters;
use App\Simulation\Reports\ReportTable;

/**
 * Laporan bulanan cakupan program (dokumen Bu Arum U-06, Pelaporan dan profil Puskesmas: "Rekap data per
 * periode, program, dan wilayah"): pembilang, penyebut, cakupan, target, dan selisih per desa + gabungan,
 * dengan ringkasan kegiatan (terencana vs terlaksana, kunjungan vs orang). Tabel yang sama dipakai menu
 * U-06 Pelaporan dan U-03 Laporan/Rekap (aliran U-06 → U-03), cetak, ekspor, dan salinan final.
 */
final class ProgramCoverageReport
{
    public static function table(ReportFilters $filters): ReportTable
    {
        $columns = [
            ['key' => 'region', 'label' => 'Desa/kelurahan', 'format' => 'text'],
            ['key' => 'numerator', 'label' => 'Pembilang (orang dilayani)', 'format' => 'int'],
            ['key' => 'denominator', 'label' => 'Penyebut', 'format' => 'int'],
            ['key' => 'coverage', 'label' => 'Cakupan', 'format' => 'percent'],
            ['key' => 'target', 'label' => 'Target', 'format' => 'percent'],
            ['key' => 'gap', 'label' => 'Selisih (poin)', 'format' => 'number'],
            ['key' => 'status', 'label' => 'Status', 'format' => 'text'],
            ['key' => 'visits', 'label' => 'Kunjungan dilayani', 'format' => 'int'],
        ];

        $indicator = $filters->indicatorId !== null ? SimProgramIndicator::query()->with('program')->find($filters->indicatorId) : null;
        if ($indicator === null) {
            return new ReportTable('Cakupan program', $columns, [], null, [], ['Pilih indikator program untuk menghitung cakupan.']);
        }

        $month = $filters->from->startOfMonth();
        $regionIds = $filters->regionId !== null ? [$filters->regionId] : null;
        $result = app(CoverageCalculator::class)->calculate($indicator, $month, $regionIds);
        $calendar = ActivityCalendar::month($month, $indicator->sim_program_id, $regionIds);
        $activities = SimProgramActivity::query()
            ->where('sim_program_id', $indicator->sim_program_id)
            ->whereDate('held_on', '>=', $month->toDateString())
            ->whereDate('held_on', '<=', $month->endOfMonth()->toDateString())
            ->when($regionIds !== null, fn ($q) => $q->whereIn('sim_region_id', $regionIds))
            ->get();

        return new ReportTable(
            title: "Cakupan {$indicator->code} {$indicator->name} · {$month->translatedFormat('F Y')}",
            columns: $columns,
            rows: array_map(fn (CoverageRow $row) => self::row($row, $row->region->name ?? '–'), $result->rows),
            total: self::row($result->total, 'Gabungan (Σ pembilang ÷ Σ penyebut)'),
            summary: [
                ['label' => 'Orang dilayani', 'value' => $result->total->numerator, 'format' => 'int'],
                ['label' => 'Kunjungan dilayani', 'value' => $result->total->visits, 'format' => 'int'],
                ['label' => 'Kegiatan terencana (RPK)', 'value' => count($calendar), 'format' => 'int'],
                ['label' => 'Kegiatan terencana yang terlaksana', 'value' => count(array_filter($calendar, fn (array $entry) => $entry['status'] === ActivityCalendar::DONE)), 'format' => 'int'],
                ['label' => 'Kegiatan dicatat (termasuk di luar rencana)', 'value' => $activities->count(), 'format' => 'int'],
                ['label' => 'Peserta dilayani tanpa pengenal', 'value' => $result->unidentifiedVisits, 'format' => 'int'],
            ],
            notes: [
                "Program {$indicator->program->code} {$indicator->program->name}; indikator {$indicator->code}, target {$indicator->target_percent}%.",
                'Pembilang: '.rtrim($indicator->numerator_definition, '.').'.',
                'Penyebut: '.rtrim($indicator->denominator_definition, '.').' (sumber penyebut: '.$indicator->denominator_source->label().').',
                'Desa dihitung dari domisili sasaran, bukan tempat kegiatan. Satu orang yang dilayani lebih dari sekali dalam sebulan tetap dihitung satu (kunjungan bisa lebih besar dari orang).',
                'Kegiatan yang dihitung: '.implode(', ', array_map(fn (string $kind) => $indicator->program->activityKindName($kind), $indicator->counted_kinds)).'.',
            ],
        );
    }

    /**
     * @return array<string, scalar|null>
     */
    private static function row(CoverageRow $row, string $label): array
    {
        return [
            'region' => $label,
            'numerator' => $row->numerator,
            'denominator' => $row->denominator,
            'coverage' => $row->coverage(),
            'target' => $row->targetPercent,
            'gap' => $row->gap(),
            'status' => match ($row->reached()) {
                true => 'Tercapai',
                false => 'Belum tercapai',
                null => 'Tidak dapat dihitung',
            },
            'visits' => $row->visits,
        ];
    }
}
