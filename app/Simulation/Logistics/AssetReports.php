<?php

namespace App\Simulation\Logistics;

use App\Models\Simulation\SimAssetDepreciation;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimDepreciationRun;
use App\Models\Simulation\SimFacility;
use App\Simulation\Datasets\RsuSehatBersamaDataset;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Daftar penyusutan aset satu bulan (Tahap 3, rancangan 18 bagian E). Satu sumber untuk layar, cetak, dan ekspor:
 * bila bulan itu sudah ditetapkan (`PSY-`), angka dibaca dari baris yang dibekukan; bila belum, dari pratinjau
 * jadwal garis lurus.
 */
final class AssetReports
{
    public const COLUMNS = ['No. aset', 'Nama aset', 'Kelompok', 'Lokasi', 'Pusat biaya', 'Harga perolehan (Rp)', 'Bulan ke-', 'Umur (bulan)', 'Penyusutan (Rp)', 'Akumulasi (Rp)', 'Nilai buku (Rp)'];

    /** Indeks baris judul kolom (setelah 8 baris keterangan). */
    public const HEADER_INDEX = 8;

    public function __construct(private DepreciationPreview $preview) {}

    /**
     * @return array{month: CarbonImmutable, run: ?SimDepreciationRun, lines: list<array{asset_id: int, asset_number: string, name: string, group: string, location: string, center_code: string, center_name: string, cost: float, month_number: int, life: int, amount: float, accumulated: float, book_value: float}>, total: float, centers: list<array{code: string, name: string, count: int, amount: float}>}
     */
    public function depreciation(CarbonInterface $month): array
    {
        $month = CarbonImmutable::instance($month)->startOfMonth();
        $run = $this->preview->run($month);

        if ($run !== null) {
            $lines = $run->lines->sortBy(fn (SimAssetDepreciation $line) => $line->asset->asset_number)->map(fn (SimAssetDepreciation $line) => [
                'asset_id' => $line->asset->id,
                'asset_number' => $line->asset->asset_number,
                'name' => $line->asset->name,
                'group' => $line->asset->asset_group->label(),
                'location' => $line->location->name ?? '–',
                'center_code' => $line->costCenter->code ?? '–',
                'center_name' => $line->costCenter->name ?? 'Tanpa pusat biaya',
                'cost' => (float) $line->asset->acquisition_cost,
                'month_number' => $line->month_number,
                'life' => $line->asset->useful_life_months,
                'amount' => (float) $line->amount,
                'accumulated' => (float) $line->accumulated,
                'book_value' => (float) $line->book_value,
            ])->values()->all();
        } else {
            $centers = SimCostCenter::query()->get(['id', 'code', 'name'])->keyBy('id');
            $lines = array_map(fn (array $line) => [
                'asset_id' => $line['asset']->id,
                'asset_number' => $line['asset']->asset_number,
                'name' => $line['asset']->name,
                'group' => $line['asset']->asset_group->label(),
                'location' => $line['asset']->location->name ?? '–',
                'center_code' => $centers->get($line['cost_center_id'])->code ?? '–',
                'center_name' => $centers->get($line['cost_center_id'])->name ?? 'Tanpa pusat biaya',
                'cost' => (float) $line['asset']->acquisition_cost,
                'month_number' => $line['month_number'],
                'life' => $line['asset']->useful_life_months,
                'amount' => $line['amount'],
                'accumulated' => $line['accumulated'],
                'book_value' => $line['book_value'],
            ], $this->preview->lines($month));
        }

        $centers = collect($lines)->groupBy('center_code')->map(fn ($rows, $code) => [
            'code' => (string) $code,
            'name' => (string) $rows->first()['center_name'],
            'count' => $rows->count(),
            'amount' => round((float) $rows->sum('amount'), 2),
        ])->sortKeys()->values()->all();

        return [
            'month' => $month,
            'run' => $run,
            'lines' => $lines,
            'total' => round(array_sum(array_column($lines, 'amount')), 2),
            'centers' => $centers,
        ];
    }

    /**
     * Baris lembar ekspor daftar penyusutan (label simulasi di atas dan bawah).
     *
     * @param  array{month: CarbonImmutable, run: ?SimDepreciationRun, lines: list<array<string, mixed>>, total: float, centers: list<array<string, mixed>>}  $report
     * @return list<list<string|int|float|null>>
     */
    public static function exportLines(array $report): array
    {
        $rows = [
            [RsuSehatBersamaDataset::LABEL],
            ['Daftar penyusutan aset', 'Garis lurus: (harga perolehan − nilai sisa) ÷ umur manfaat, mulai bulan setelah bulan perolehan'],
            ['Fasilitas (fiktif)', (string) SimFacility::query()->orderBy('id')->value('name')],
            ['Bulan', $report['month']->translatedFormat('F Y')],
            ['Status', $report['run'] ? "Ditetapkan {$report['run']->run_number} ({$report['run']->posted_at?->translatedFormat('d M Y H:i')})" : 'Pratinjau, belum ditetapkan'],
            ['Diunduh', now()->translatedFormat('d M Y H:i')],
            [],
            [],
            self::COLUMNS,
        ];

        foreach ($report['lines'] as $line) {
            $rows[] = [$line['asset_number'], $line['name'], $line['group'], $line['location'], $line['center_code'].' '.$line['center_name'],
                $line['cost'], $line['month_number'], $line['life'], $line['amount'], $line['accumulated'], $line['book_value']];
        }

        $rows[] = ['Total', null, null, null, null, null, null, null, $report['total'], null, null];
        $rows[] = [];
        $rows[] = ['Per pusat biaya'];
        foreach ($report['centers'] as $center) {
            $rows[] = [$center['code'], $center['name'], $center['count'].' aset', null, null, null, null, null, $center['amount'], null, null];
        }
        $rows[] = [];
        $rows[] = [RsuSehatBersamaDataset::LABEL];

        return $rows;
    }
}
