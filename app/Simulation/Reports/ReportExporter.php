<?php

namespace App\Simulation\Reports;

use App\Enums\ReportType;
use App\Simulation\Datasets\RsuSehatBersamaDataset;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Ekspor laporan ke Excel (.xlsx) dan CSV. Isinya sama persis dengan tabel di layar
 * (ReportTable yang sama), diawali dan diakhiri label simulasi (AGENT.md §2.2).
 * Angka diekspor sebagai angka agar bisa dihitung ulang di Excel.
 */
final class ReportExporter
{
    /**
     * Baris-baris berkas ekspor.
     *
     * @return list<list<string|int|float|null>>
     */
    public static function lines(ReportDocument $doc): array
    {
        $table = $doc->table;
        $lines = [
            [RsuSehatBersamaDataset::LABEL],
            ['Laporan', $doc->title],
            ['Fasilitas (fiktif)', $doc->facility],
            ['Jenis laporan', $doc->type->label()],
            ['Periode', $doc->labels['period']],
            ...($doc->type === ReportType::ProgramCoverage
                ? [['Program & indikator', $doc->labels['program']], ['Desa/kelurahan', $doc->labels['region']], ['Sumber data', 'Register sasaran dan peserta kegiatan program (U-06)']]
                : [['Unit', $doc->labels['unit']], ['Penjamin', $doc->labels['payer']], ['Sumber data', $doc->labels['source']]]),
            ['Status', $doc->status],
            ['Diunduh', now()->translatedFormat('d M Y H:i')],
            [],
        ];

        if ($table->summary !== []) {
            $lines[] = ['Ringkasan'];
            foreach ($table->summary as $item) {
                $lines[] = [$item['label'], ReportTable::raw($item['value'], $item['format'])];
            }
            $lines[] = [];
        }

        $lines[] = [$table->title];
        $lines[] = array_map(fn (array $c) => $c['label'], $table->columns);
        foreach ([...$table->rows, ...($table->total !== null ? [$table->total] : [])] as $row) {
            $lines[] = array_map(fn (array $c) => ReportTable::raw($row[$c['key']] ?? null, $c['format']), $table->columns);
        }

        if ($doc->checks !== []) {
            $lines[] = [];
            $lines[] = ['Pemeriksaan sebelum final (V-1–V-5)'];
            foreach ($doc->checks as $check) {
                $lines[] = [$check->code, $check->title, $check->passed() ? 'Lolos' : ($check->blocking ? 'Gagal (memblokir)' : 'Peringatan'), implode('; ', $check->details)];
            }
        }

        $lines[] = [];
        $lines[] = ['Definisi & sumber'];
        foreach ($table->notes as $note) {
            $lines[] = [$note];
        }

        if ($doc->notes !== null && $doc->notes !== '') {
            $lines[] = [];
            $lines[] = ['Catatan analisis', $doc->notes];
        }

        $lines[] = [];
        $lines[] = [RsuSehatBersamaDataset::LABEL];

        return $lines;
    }

    public static function csv(ReportDocument $doc): StreamedResponse
    {
        return self::csvResponse(self::lines($doc), $doc->fileName('csv'));
    }

    public static function xlsx(ReportDocument $doc): BinaryFileResponse
    {
        $headerIndex = 12 + ($doc->table->summary !== [] ? count($doc->table->summary) + 2 : 0);

        return self::xlsxResponse(self::lines($doc), $doc->fileName('xlsx'), 'Laporan', $headerIndex);
    }

    /**
     * Baris-baris menjadi unduhan CSV (dipakai juga ekspor data impor).
     *
     * @param  list<list<string|int|float|null>>  $lines
     */
    public static function csvResponse(array $lines, string $fileName): StreamedResponse
    {
        return response()->streamDownload(function () use ($lines): void {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                return;
            }

            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            foreach ($lines as $line) {
                // Pemisah titik koma dan koma desimal, sesuai pengaturan Excel berbahasa Indonesia.
                fputcsv($out, array_map(fn ($v) => is_float($v) ? str_replace('.', ',', (string) round($v, 2)) : $v, $line), ';', '"', '');
            }

            fclose($out);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Baris-baris menjadi unduhan Excel; label simulasi disorot, baris judul kolom ditebalkan.
     *
     * @param  list<list<string|int|float|null>>  $lines
     */
    public static function xlsxResponse(array $lines, string $fileName, string $sheet, int $headerIndex): BinaryFileResponse
    {
        $base = (string) tempnam(sys_get_temp_dir(), 'lap');
        @unlink($base);
        $path = $base.'.xlsx';

        $bold = (new Style)->withFontBold(true);
        $warning = (new Style)->withFontBold(true)->withFontColor('92400E')->withBackgroundColor('FFF4DE');

        $writer = new Writer;
        $writer->openToFile($path);
        $writer->getCurrentSheet()->setName($sheet);

        foreach ($lines as $index => $line) {
            $values = array_map(fn ($v) => $v ?? '', $line);
            $style = match (true) {
                $line === [RsuSehatBersamaDataset::LABEL] => $warning,
                $index === $headerIndex => $bold,
                default => null,
            };
            $writer->addRow($style !== null ? Row::fromValuesWithStyle($values, $style) : Row::fromValues($values));
        }

        $writer->close();

        return response()->download($path, $fileName)->deleteFileAfterSend();
    }
}
