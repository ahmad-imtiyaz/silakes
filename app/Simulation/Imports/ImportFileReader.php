<?php

namespace App\Simulation\Imports;

use App\Exceptions\BusinessRuleException;
use App\Simulation\Datasets\RsuSehatBersamaDataset;
use DateTimeInterface;
use OpenSpout\Reader\CSV\Options as CsvOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Options as XlsxOptions;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use Throwable;

/**
 * Membaca berkas impor (.xlsx atau .csv) menjadi baris mentah sesuai kolom templat.
 *
 * - Nomor baris sama dengan nomor baris di Excel (baris kosong ikut dihitung), agar
 *   kesalahan bisa ditelusuri ke berkas aslinya.
 * - Baris judul kolom dicari di 10 baris pertama yang terisi, sehingga baris label simulasi
 *   di atasnya (berkas latihan & templat) tidak mengganggu.
 * - Hanya lembar pertama yang dibaca. Sel tanggal Excel diubah ke HH/BB/TTTT JJ:MM.
 */
final class ImportFileReader
{
    public const MAX_ROWS = 1000;

    public const MAX_KILOBYTES = 2048;

    private const HEADER_SEARCH_ROWS = 10;

    /**
     * @return list<array{row: int, data: array<string, string>}>
     */
    public function read(string $path, string $extension, ImportTemplateDefinition $definition): array
    {
        if (is_file($path) && filesize($path) > self::MAX_KILOBYTES * 1024) {
            throw new BusinessRuleException('Ukuran berkas maksimal 2 MB.');
        }

        $reader = match (mb_strtolower($extension)) {
            'xlsx' => new XlsxReader(new XlsxOptions(SHOULD_PRESERVE_EMPTY_ROWS: true)),
            'csv', 'txt' => new CsvReader(new CsvOptions(SHOULD_PRESERVE_EMPTY_ROWS: true, FIELD_DELIMITER: $this->detectDelimiter($path))),
            default => throw new BusinessRuleException('Format berkas harus .xlsx atau .csv.'),
        };

        try {
            $reader->open($path);

            return $this->collect($reader, $definition);
        } catch (BusinessRuleException $e) {
            throw $e;
        } catch (Throwable) {
            throw new BusinessRuleException('Berkas tidak bisa dibaca. Pastikan memakai templat impor dan disimpan sebagai .xlsx atau .csv.');
        } finally {
            $reader->close();
        }
    }

    /**
     * @return list<array{row: int, data: array<string, string>}>
     */
    private function collect(XlsxReader|CsvReader $reader, ImportTemplateDefinition $definition): array
    {
        $map = null;
        $rows = [];
        $filled = 0;

        foreach ($reader->getSheetIterator() as $sheet) {
            $number = 0;

            foreach ($sheet->getRowIterator() as $row) {
                $number++;
                $cells = array_values(array_map(fn (mixed $value) => $this->cellText($value), $row->toArray()));

                if (implode('', $cells) === '' || $this->isLabelRow($cells)) {
                    continue;
                }

                if ($map === null) {
                    $filled++;
                    $candidate = $this->headerMap($cells, $definition);

                    if (count($candidate) >= 2) {
                        $this->assertRequiredColumns($candidate, $definition, $number);
                        $map = $candidate;
                    } elseif ($filled >= self::HEADER_SEARCH_ROWS) {
                        break;
                    }

                    continue;
                }

                if (count($rows) >= self::MAX_ROWS) {
                    throw new BusinessRuleException('Maksimal '.number_format(self::MAX_ROWS, 0, ',', '.').' baris per impor. Pecah berkas menjadi beberapa bagian.');
                }

                $data = [];
                foreach ($definition->columns() as $column) {
                    $data[$column->key] = isset($map[$column->key]) ? ($cells[$map[$column->key]] ?? '') : '';
                }

                $rows[] = ['row' => $number, 'data' => $data];
            }

            break; // Hanya lembar pertama; lembar "Kamus Data" di templat diabaikan.
        }

        if ($map === null) {
            throw new BusinessRuleException('Baris judul kolom tidak ditemukan. Gunakan templat impor dari halaman Kamus Data (baris judul berisi no_kunjungan, no_rm, dan seterusnya).');
        }

        if ($rows === []) {
            throw new BusinessRuleException('Berkas belum berisi data. Isi data mulai baris di bawah judul kolom.');
        }

        return $rows;
    }

    /**
     * @param  list<string>  $cells
     * @return array<string, int> kunci kolom => indeks sel
     */
    private function headerMap(array $cells, ImportTemplateDefinition $definition): array
    {
        $lookup = [];
        foreach ($definition->columns() as $column) {
            foreach ($column->headerKeys() as $header) {
                $lookup[$header] ??= $column->key;
            }
        }

        $map = [];
        foreach ($cells as $index => $cell) {
            $key = $lookup[ImportColumn::normalizeHeader($cell)] ?? null;

            if ($key !== null && ! isset($map[$key])) {
                $map[$key] = $index;
            }
        }

        return $map;
    }

    /**
     * @param  array<string, int>  $map
     */
    private function assertRequiredColumns(array $map, ImportTemplateDefinition $definition, int $rowNumber): void
    {
        $missing = array_values(array_filter($definition->columns(), fn (ImportColumn $c) => $c->required && ! isset($map[$c->key])));

        if ($missing !== []) {
            throw new BusinessRuleException("Kolom wajib tidak ditemukan di baris judul (baris {$rowNumber}): ".implode(', ', array_map(fn (ImportColumn $c) => $c->key, $missing)).'. Gunakan templat impor.');
        }
    }

    /**
     * @param  list<string>  $cells
     */
    private function isLabelRow(array $cells): bool
    {
        $first = collect($cells)->first(fn (string $cell) => $cell !== '');

        return $first === RsuSehatBersamaDataset::LABEL;
    }

    private function cellText(mixed $value): string
    {
        return match (true) {
            $value === null => '',
            is_int($value) => (string) $value,
            is_float($value) => floor($value) === $value ? sprintf('%.0f', $value) : (string) $value,
            is_bool($value) => $value ? '1' : '0',
            $value instanceof DateTimeInterface => $value->format(ImportDateTime::FORMAT),
            is_scalar($value) => trim((string) $value),
            default => '',
        };
    }

    private function detectDelimiter(string $path): string
    {
        $handle = @fopen($path, 'r');
        $sample = '';

        if ($handle) {
            // Baca beberapa baris: baris pertama bisa berupa label simulasi tanpa pemisah.
            for ($i = 0; $i < 3 && ($line = fgets($handle)) !== false; $i++) {
                $sample .= $line;
            }
            fclose($handle);
        }

        return substr_count($sample, ';') > substr_count($sample, ',') ? ';' : ',';
    }
}
