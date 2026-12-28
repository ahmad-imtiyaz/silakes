<?php

namespace App\Simulation\Imports;

use App\Exceptions\BusinessRuleException;
use App\Simulation\Datasets\RsuSehatBersamaDataset;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Menulis templat impor (kosong) dan berkas latihan ke berkas sementara (.xlsx atau .csv).
 *
 * Susunan lembar pertama sama dengan yang dibaca ImportFileReader: baris 1 label simulasi
 * (AGENT.md §2.2), baris 2 judul kolom, data mulai baris 3. Berkas Excel punya lembar kedua
 * "Kamus Data" yang tidak ikut dibaca saat impor.
 *
 * @phpstan-import-type ReferenceList from ImportTemplateDefinition
 */
final class ImportFileWriter
{
    /**
     * @param  list<array<string, string>>  $rows
     * @param  list<ReferenceList>  $references
     * @return string jalur berkas sementara (hapus setelah dikirim)
     */
    public static function toFile(string $format, ImportTemplateDefinition $definition, array $rows = [], array $references = []): string
    {
        return match ($format) {
            'xlsx' => self::xlsx($definition, $rows, $references),
            'csv' => self::csv($definition, $rows),
            default => throw new BusinessRuleException('Format berkas harus xlsx atau csv.'),
        };
    }

    /**
     * @param  list<array<string, string>>  $rows
     * @return list<list<string>>
     */
    private static function dataLines(ImportTemplateDefinition $definition, array $rows): array
    {
        $keys = array_map(fn (ImportColumn $c) => $c->key, $definition->columns());
        $lines = [[RsuSehatBersamaDataset::LABEL], $keys];

        foreach ($rows as $row) {
            $lines[] = array_map(fn (string $key) => $row[$key] ?? '', $keys);
        }

        return $lines;
    }

    /**
     * @param  list<array<string, string>>  $rows
     * @param  list<ReferenceList>  $references
     */
    private static function xlsx(ImportTemplateDefinition $definition, array $rows, array $references): string
    {
        $path = self::tempPath('xlsx');
        $bold = (new Style)->withFontBold(true);
        $warning = (new Style)->withFontBold(true)->withFontColor('92400E')->withBackgroundColor('FFF4DE');

        $writer = new Writer;
        $writer->openToFile($path);
        $writer->getCurrentSheet()->setName('Data');

        foreach (self::dataLines($definition, $rows) as $index => $line) {
            $writer->addRow(match ($index) {
                0 => Row::fromValuesWithStyle($line, $warning),
                1 => Row::fromValuesWithStyle($line, $bold),
                default => Row::fromValues($line),
            });
        }

        $writer->addNewSheetAndMakeItCurrent()->setName('Kamus Data');
        $writer->addRow(Row::fromValuesWithStyle([RsuSehatBersamaDataset::LABEL], $warning));
        $writer->addRow(Row::fromValuesWithStyle(['KAMUS DATA – '.mb_strtoupper($definition->label())], $bold));
        $writer->addRow(Row::fromValues([$definition->description()]));
        $writer->addRow(Row::fromValues(['']));
        $writer->addRow(Row::fromValuesWithStyle(['Kolom', 'Wajib?', 'Arti', 'Format', 'Contoh', 'Aturan pemeriksaan'], $bold));
        foreach ($definition->columns() as $column) {
            $writer->addRow(Row::fromValues([$column->key, $column->required ? 'Wajib' : 'Boleh kosong', $column->meaning, $column->format, $column->example, $column->rule]));
        }

        $writer->addRow(Row::fromValues(['']));
        $writer->addRow(Row::fromValuesWithStyle(['Catatan'], $bold));
        foreach ($definition->notes() as $note) {
            $writer->addRow(Row::fromValues([$note]));
        }

        foreach ($references as $list) {
            $writer->addRow(Row::fromValues(['']));
            $writer->addRow(Row::fromValuesWithStyle(['Kode referensi: '.$list['title'].' (kolom '.$list['column'].')'], $bold));
            foreach ($list['items'] as $code => $name) {
                $writer->addRow(Row::fromValues([(string) $code, $name]));
            }
        }

        $writer->addRow(Row::fromValues(['']));
        $writer->addRow(Row::fromValues(['Isi data di lembar "Data" mulai baris 3, di bawah judul kolom. Lembar ini tidak ikut dibaca saat impor.']));
        $writer->addRow(Row::fromValuesWithStyle([RsuSehatBersamaDataset::LABEL], $warning));
        $writer->close();

        return $path;
    }

    /**
     * CSV dengan pemisah titik koma (pengaturan Excel berbahasa Indonesia) dan BOM agar UTF-8 terbaca.
     *
     * @param  list<array<string, string>>  $rows
     */
    private static function csv(ImportTemplateDefinition $definition, array $rows): string
    {
        $path = self::tempPath('csv');
        $out = fopen($path, 'w');

        if ($out === false) {
            throw new BusinessRuleException('Berkas CSV tidak bisa dibuat.');
        }

        fwrite($out, "\xEF\xBB\xBF");
        foreach (self::dataLines($definition, $rows) as $line) {
            fputcsv($out, $line, ';', '"', '');
        }
        fclose($out);

        return $path;
    }

    private static function tempPath(string $extension): string
    {
        $base = (string) tempnam(sys_get_temp_dir(), 'imp');
        @unlink($base);

        return $base.'.'.$extension;
    }
}
