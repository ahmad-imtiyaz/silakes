<?php

namespace App\Simulation\Puskesmas;

use App\Models\Simulation\SimFollowUpAction;
use App\Models\Simulation\SimProgramEvaluation;
use App\Simulation\Finance\FinanceReportSection;
use App\Simulation\Finance\FinanceReportTable;
use Carbon\CarbonInterface;

/**
 * Tabel ekspor/cetak U-06 dalam bentuk FinanceReportTable (sama dengan laporan U-05A/U-05B), sehingga angka
 * layar = cetak = ekspor: profil ringkas Puskesmas per bulan dan lembar evaluasi + RTL.
 */
final class PuskesmasReports
{
    public static function profile(CarbonInterface $month): FinanceReportTable
    {
        $summary = ProfileSummary::for($month);
        $label = $summary['month']->translatedFormat('F Y');

        $programRows = [];
        foreach ($summary['programs'] as $result) {
            foreach ([...$result->rows, $result->total] as $row) {
                $programRows[] = [
                    $result->indicator->program->code.' · '.$result->indicator->code.' '.$result->indicator->name,
                    $row->region->name ?? 'Gabungan (Σ/Σ)',
                    $row->numerator,
                    $row->denominator,
                    $row->coverage() === null ? null : round($row->coverage(), 1),
                    round($row->targetPercent, 1),
                    match ($row->reached()) {
                        true => 'Tercapai',
                        false => 'Di bawah target',
                        null => 'Penyebut kosong',
                    },
                ];
            }
        }

        return new FinanceReportTable(
            key: 'profil-'.$summary['month']->format('Y-m'),
            title: "Profil Ringkas Puskesmas {$label}",
            description: 'Ringkasan profil wilayah, layanan, dan capaian program. Cakupan = orang sasaran berbeda yang dilayani ÷ penyebut, per desa domisili; gabungan = Σ pembilang ÷ Σ penyebut.',
            meta: [
                'Periode' => $label,
                'Jumlah penduduk' => angka($summary['population'], 0),
                'Jumlah KK' => angka($summary['households'], 0),
                'Jejaring' => collect($summary['networks'])->map(fn (int $count, string $type) => "{$type} {$count}")->implode(', ') ?: '–',
                'Kunjungan' => angka($summary['visits'], 0),
                'Rujukan keluar' => angka($summary['referrals'], 0),
            ],
            sections: [
                new FinanceReportSection(
                    title: 'Wilayah kerja',
                    columns: ['Desa/kelurahan', 'Penduduk', 'KK', 'Jejaring', 'Sumber data penduduk'],
                    rows: array_map(fn (array $item) => [
                        $item['region']->name,
                        (int) $item['region']->population,
                        (int) $item['region']->households,
                        collect($item['networks'])->map(fn (int $count, string $type) => "{$type} {$count}")->implode(', ') ?: '–',
                        trim(($item['region']->data_source ?? '').' '.($item['region']->data_year ?? '')) ?: '–',
                    ], $summary['regions']),
                    footer: ['Jumlah', $summary['population'], $summary['households'], '', ''],
                ),
                new FinanceReportSection(
                    title: 'Layanan dalam gedung (kunjungan tidak batal)',
                    columns: ['Poli/unit', 'Kunjungan', 'Selesai dilayani'],
                    rows: array_map(fn (array $row) => [$row['unit'], $row['visits'], $row['done']], $summary['services']),
                    footer: ['Jumlah', $summary['visits'], array_sum(array_column($summary['services'], 'done'))],
                    empty: 'Belum ada kunjungan pada bulan ini.',
                ),
                new FinanceReportSection(
                    title: 'Capaian program',
                    columns: ['Indikator', 'Wilayah', 'Pembilang (orang)', 'Penyebut', 'Cakupan (%)', 'Target (%)', 'Status'],
                    rows: $programRows,
                    empty: 'Belum ada indikator program yang aktif.',
                ),
            ],
            filePrefix: 'u06',
        );
    }

    public static function evaluation(SimProgramEvaluation $evaluation): FinanceReportTable
    {
        $sheet = EvaluationSheet::for($evaluation);
        $indicator = $evaluation->indicator;

        $lines = [];
        $actions = [];
        foreach ($sheet['rows'] as $row) {
            $coverage = $row['coverage'];
            $lines[] = [
                $coverage->region->name ?? '–',
                $coverage->numerator,
                $coverage->denominator,
                $coverage->visits,
                $coverage->coverage() === null ? null : round($coverage->coverage(), 1),
                round($coverage->targetPercent, 1),
                $coverage->gap() === null ? null : round($coverage->gap(), 1),
                $row['line']->constraints ?? '–',
            ];
            foreach ($row['actions'] as $action) {
                $actions[] = self::actionRow($action);
            }
        }

        foreach ($evaluation->followUps->whereNull('sim_region_id') as $action) {
            $actions[] = self::actionRow($action);
        }

        $total = $sheet['total'];

        return new FinanceReportTable(
            key: strtolower($evaluation->evaluation_number),
            title: "Lembar Evaluasi {$evaluation->evaluation_number}",
            description: 'Evaluasi capaian indikator per desa, kendala, dan rencana tindak lanjut (RTL). '.($evaluation->isFinal() ? 'Angka dibekukan saat final.' : 'Draf: angka dihitung ulang dari data terbaru.'),
            meta: [
                'Indikator' => $indicator->program->code.' · '.$indicator->code.' '.$indicator->name,
                'Periode' => $evaluation->periodLabel(),
                'Tanggal lokakarya mini' => $evaluation->meeting_on?->translatedFormat('d M Y') ?? '–',
                'Status' => $evaluation->status->label(),
            ],
            sections: [
                new FinanceReportSection(
                    title: 'Capaian per desa',
                    columns: ['Desa/kelurahan', 'Pembilang (orang)', 'Penyebut', 'Kunjungan', 'Cakupan (%)', 'Target (%)', 'Selisih (poin)', 'Kendala'],
                    rows: $lines,
                    footer: ['Gabungan (Σ/Σ)', $total->numerator, $total->denominator, $total->visits, $total->coverage() === null ? null : round($total->coverage(), 1), round($total->targetPercent, 1), $total->gap() === null ? null : round($total->gap(), 1), ''],
                ),
                new FinanceReportSection(
                    title: 'Rencana tindak lanjut (RTL)',
                    columns: ['No. RTL', 'Desa', 'Masalah', 'Tindakan', 'Penanggung jawab', 'Batas waktu', 'Status'],
                    rows: $actions,
                    empty: 'Belum ada RTL.',
                ),
            ],
            filePrefix: 'u06-evaluasi',
        );
    }

    /**
     * @return list<string|null>
     */
    private static function actionRow(SimFollowUpAction $action): array
    {
        return [
            $action->action_number,
            $action->region->name ?? 'Semua desa',
            $action->problem,
            $action->action,
            $action->pic->name ?? '–',
            $action->due_on->translatedFormat('d M Y'),
            $action->status->label().($action->status_note ? ' · '.$action->status_note : ''),
        ];
    }
}
