<?php

namespace App\Simulation\Reports;

use App\Models\Simulation\SimFacility;
use App\Simulation\Datasets\RsuSehatBersamaDataset;
use App\Simulation\Imports\ImportDateTime;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * "Ekspor data" di halaman Data Sumber untuk sumber impor: baris impor yang dihitung, dengan
 * saringan yang sama dengan rekap. Jumlah barisnya = total rekap kunjungan (uji penerimaan U-03:
 * "cocokkan total ekspor dengan rekap pada periode yang sama").
 *
 * @phpstan-import-type ImportedVisit from ImportStats
 */
final class ImportDataExporter
{
    public const COLUMNS = ['Baris berkas', 'No. kunjungan', 'No. RM', 'Nama pasien', 'Waktu daftar', 'Waktu dilayani', 'Tunggu (menit)', 'Kode unit', 'Kode penjamin', 'Kode diagnosis', 'Status baris'];

    /** Indeks baris judul kolom (setelah 10 baris keterangan). */
    private const HEADER_INDEX = 10;

    /**
     * @return list<list<string|int|float|null>>
     */
    public static function lines(ImportStats $stats): array
    {
        $labels = $stats->filters->labels();
        $rows = $stats->rows();

        $lines = [
            [RsuSehatBersamaDataset::LABEL],
            ['Ekspor data', 'Kunjungan dari data impor (baris yang dihitung di rekap)'],
            ['Fasilitas (fiktif)', (string) SimFacility::query()->orderBy('id')->value('name')],
            ['Sumber data', $labels['source']],
            ['Periode', $labels['period']],
            ['Unit', $labels['unit']],
            ['Penjamin', $labels['payer']],
            ['Jumlah baris', $rows->count()],
            ['Diunduh', now()->translatedFormat('d M Y H:i')],
            [],
            self::COLUMNS,
        ];

        foreach ($rows as $row) {
            $lines[] = self::rowLine($row);
        }

        $lines[] = [];
        $lines[] = [RsuSehatBersamaDataset::LABEL];

        return $lines;
    }

    /**
     * @param  ImportedVisit  $row
     * @return list<string|int|null>
     */
    private static function rowLine(array $row): array
    {
        return [
            $row['row_number'],
            $row['data']['no_kunjungan'] ?? '',
            $row['rm'],
            $row['data']['nama_pasien'] ?? '',
            ImportDateTime::format($row['registered_at']),
            $row['served_at'] !== null ? ImportDateTime::format($row['served_at']) : '',
            $row['wait'],
            $row['unit'],
            $row['payer'],
            $row['diagnosis'],
            $row['status']->label(),
        ];
    }

    public static function fileName(ImportStats $stats, string $extension): string
    {
        $number = $stats->import() !== null ? mb_strtolower($stats->import()->import_number) : 'impor';

        return "simulasi-data-{$number}-{$stats->filters->from->toDateString()}-{$stats->filters->to->toDateString()}.{$extension}";
    }

    public static function csv(ImportStats $stats): StreamedResponse
    {
        return ReportExporter::csvResponse(self::lines($stats), self::fileName($stats, 'csv'));
    }

    public static function xlsx(ImportStats $stats): BinaryFileResponse
    {
        return ReportExporter::xlsxResponse(self::lines($stats), self::fileName($stats, 'xlsx'), 'Data', self::HEADER_INDEX);
    }
}
