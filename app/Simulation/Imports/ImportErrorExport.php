<?php

namespace App\Simulation\Imports;

use App\Enums\ImportErrorKind;
use App\Enums\ImportRowStatus;
use App\Models\Simulation\SimImport;
use App\Models\Simulation\SimImportRow;
use App\Simulation\Datasets\RsuSehatBersamaDataset;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

/**
 * "Daftar kesalahan per baris" (keluaran dokumen Bu Arum untuk Validasi dan koreksi data):
 * setiap baris yang pernah salah, dikoreksi, atau dibuang, beserta kesalahan awal, isi asli,
 * isi koreksi, dan alasannya. Bekerja di dalam workspace aktif.
 *
 * @phpstan-import-type ImportError from ImportTemplateDefinition
 */
final class ImportErrorExport
{
    /**
     * @return list<SimImportRow>
     */
    public static function rows(SimImport $import): array
    {
        return array_values($import->rows()
            ->with('corrector:id,name')
            ->where(fn ($q) => $q->whereNotNull('initial_errors')->orWhereNotNull('errors')->orWhereIn('status', [ImportRowStatus::Corrected->value, ImportRowStatus::Excluded->value]))
            ->orderBy('row_number')
            ->get()
            ->all());
    }

    /**
     * @param  list<ImportError>|null  $errors
     */
    public static function kinds(?array $errors): string
    {
        return implode(', ', array_unique(array_map(fn (array $e) => ImportErrorKind::tryFrom($e['kind'])?->label() ?? $e['kind'], $errors ?? [])));
    }

    /**
     * @param  list<ImportError>|null  $errors
     */
    public static function messages(?array $errors): string
    {
        return implode(' ', array_map(fn (array $e) => $e['message'], $errors ?? []));
    }

    /**
     * "kolom: isi" untuk kolom yang diubah, dari isi asli atau isi koreksi.
     *
     * @param  'original_data'|'data'  $side
     */
    public static function changed(SimImportRow $row, string $side): string
    {
        $parts = [];

        foreach (array_keys($row->data + $row->original_data) as $column) {
            if ($row->isChanged($column)) {
                $value = $side === 'data' ? ($row->data[$column] ?? '') : ($row->original_data[$column] ?? '');
                $parts[] = $column.': '.($value === '' ? '(kosong)' : $value);
            }
        }

        return implode('; ', $parts);
    }

    /**
     * @return string jalur berkas sementara (hapus setelah dikirim)
     */
    public static function toFile(SimImport $import): string
    {
        $base = (string) tempnam(sys_get_temp_dir(), 'err');
        @unlink($base);
        $path = $base.'.xlsx';

        $bold = (new Style)->withFontBold(true);
        $warning = (new Style)->withFontBold(true)->withFontColor('92400E')->withBackgroundColor('FFF4DE');
        $counts = $import->statusCounts();

        $writer = new Writer;
        $writer->openToFile($path);
        $writer->getCurrentSheet()->setName('Daftar Kesalahan');

        $writer->addRow(Row::fromValuesWithStyle([RsuSehatBersamaDataset::LABEL], $warning));
        $writer->addRow(Row::fromValuesWithStyle(['DAFTAR KESALAHAN PER BARIS'], $bold));
        foreach ([
            ['Impor', $import->import_number],
            ['Templat', $import->template->label()],
            ['Berkas', $import->original_filename],
            ['Periode laporan', $import->periodLabel()],
            ['Status impor', $import->status->label()],
            ['Jumlah baris', $counts['total']],
            ['Diterima', $counts['accepted']],
            ['Gagal', $counts['rejected']],
            ['Dikoreksi', $counts['corrected']],
            ['Dibuang', $counts['excluded']],
            ['Dipakai (diterima + dikoreksi)', $counts['usable']],
            ['Diunduh', now()->translatedFormat('d M Y H:i')],
        ] as $line) {
            $writer->addRow(Row::fromValues($line));
        }

        $writer->addRow(Row::fromValues(['']));
        $writer->addRow(Row::fromValuesWithStyle(['Baris berkas', 'Status sekarang', 'Jenis kesalahan awal', 'Pesan kesalahan awal', 'Kesalahan tersisa', 'Isi asli (kolom yang diubah)', 'Isi koreksi', 'Alasan koreksi', 'Alasan dibuang', 'Dikoreksi oleh', 'Waktu koreksi'], $bold));

        foreach (self::rows($import) as $row) {
            $writer->addRow(Row::fromValues([
                $row->row_number,
                $row->status->label(),
                self::kinds($row->initial_errors),
                self::messages($row->initial_errors),
                self::messages($row->errors),
                self::changed($row, 'original_data'),
                self::changed($row, 'data'),
                $row->correction_note ?? '',
                $row->exclusion_note ?? '',
                $row->corrector->name ?? '',
                $row->corrected_at?->translatedFormat('d M Y H:i') ?? '',
            ]));
        }

        $writer->addRow(Row::fromValues(['']));
        $writer->addRow(Row::fromValuesWithStyle([RsuSehatBersamaDataset::LABEL], $warning));
        $writer->close();

        return $path;
    }
}
