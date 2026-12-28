<?php

namespace App\Simulation\Logistics;

use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimStockLocation;
use App\Simulation\Datasets\RsuSehatBersamaDataset;
use Carbon\CarbonInterface;

/**
 * Ekspor "Laporan persediaan bulanan" U-05C. Angkanya sama dengan tabel di Dasbor Persediaan
 * (saringan bulan dan lokasi yang sama); label simulasi di atas dan bawah.
 */
final class InventoryReportExporter
{
    public const COLUMNS = ['Lokasi', 'Kode barang', 'Nama barang', 'Satuan', 'Saldo awal', 'Masuk', 'Keluar', 'Saldo akhir', 'Nilai awal (Rp)', 'Nilai masuk (Rp)', 'Nilai keluar (Rp)', 'Nilai akhir (Rp)'];

    /** Indeks baris judul kolom (setelah 8 baris keterangan). */
    public const HEADER_INDEX = 8;

    /**
     * @param  list<array{item: SimItem, location: SimStockLocation, opening: int, in: int, out: int, closing: int, opening_value: float, in_value: float, out_value: float, closing_value: float}>  $rows
     * @return list<list<string|int|float|null>>
     */
    public static function lines(CarbonInterface $month, ?SimStockLocation $location, array $rows): array
    {
        $lines = [
            [RsuSehatBersamaDataset::LABEL],
            ['Laporan persediaan bulanan', 'Saldo awal + masuk − keluar = saldo akhir, dihitung dari kartu stok'],
            ['Fasilitas (fiktif)', (string) SimFacility::query()->orderBy('id')->value('name')],
            ['Bulan', $month->translatedFormat('F Y')],
            ['Lokasi', $location->name ?? 'Semua gudang'],
            ['Diunduh', now()->translatedFormat('d M Y H:i')],
            [],
            [],
            self::COLUMNS,
        ];

        foreach ($rows as $row) {
            $lines[] = [
                $row['location']->name,
                $row['item']->code,
                $row['item']->name,
                $row['item']->base_unit,
                $row['opening'],
                $row['in'],
                $row['out'],
                $row['closing'],
                $row['opening_value'],
                $row['in_value'],
                $row['out_value'],
                $row['closing_value'],
            ];
        }

        $lines[] = [
            'Total nilai', null, null, null, null, null, null, null,
            round(array_sum(array_column($rows, 'opening_value')), 2),
            round(array_sum(array_column($rows, 'in_value')), 2),
            round(array_sum(array_column($rows, 'out_value')), 2),
            round(array_sum(array_column($rows, 'closing_value')), 2),
        ];
        $lines[] = [];
        $lines[] = [RsuSehatBersamaDataset::LABEL];

        return $lines;
    }
}
