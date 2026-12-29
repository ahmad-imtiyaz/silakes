<?php

namespace App\Support;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Unduhan tabel non-simulasi (rekap nilai, rekap kelas & CPMK, laporan semester) ke .xlsx dan .csv.
 * Angka tetap disimpan sebagai angka agar bisa diolah lagi (mis. dipindahkan ke SIAKAD).
 *
 * Baris pertama setiap lembar dicetak besar; baris di $bold dicetak tebal (judul kolom).
 */
final class SheetDownload
{
    /**
     * @param  list<list<string|int|float|null>>  $lines
     */
    public static function csv(array $lines, string $fileName): StreamedResponse
    {
        return response()->streamDownload(function () use ($lines): void {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                return;
            }

            fwrite($out, "\xEF\xBB\xBF");
            foreach ($lines as $line) {
                fputcsv($out, array_map(fn ($v) => is_float($v) ? str_replace('.', ',', (string) round($v, 2)) : $v, $line), ';', '"', '');
            }

            fclose($out);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @param  array<string, array{lines: list<list<string|int|float|null>>, bold?: list<int>}>  $sheets  nama lembar => isi
     */
    public static function xlsx(array $sheets, string $fileName): BinaryFileResponse
    {
        $base = (string) tempnam(sys_get_temp_dir(), 'sil');
        @unlink($base);
        $path = $base.'.xlsx';

        $bold = (new Style)->withFontBold(true);
        $title = (new Style)->withFontBold(true)->withFontSize(14);

        $writer = new Writer;
        $writer->openToFile($path);
        $first = true;

        foreach ($sheets as $name => $sheet) {
            $first ? $first = false : $writer->addNewSheetAndMakeItCurrent();
            $writer->getCurrentSheet()->setName(mb_substr($name, 0, 31));
            $boldRows = $sheet['bold'] ?? [];

            foreach ($sheet['lines'] as $index => $line) {
                $values = array_map(fn ($v) => $v ?? '', $line);
                $style = match (true) {
                    $index === 0 => $title,
                    in_array($index, $boldRows, true) => $bold,
                    default => null,
                };
                $writer->addRow($style !== null ? Row::fromValuesWithStyle($values, $style) : Row::fromValues($values));
            }
        }

        $writer->close();

        return response()->download($path, $fileName)->deleteFileAfterSend();
    }
}
