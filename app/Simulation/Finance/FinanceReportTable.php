<?php

namespace App\Simulation\Finance;

use App\Models\Simulation\SimFacility;
use App\Simulation\Datasets\RsuSehatBersamaDataset;

/**
 * Laporan keuangan U-05B (rekonsiliasi, realisasi anggaran, kas, piutang, biaya per layanan) dalam
 * satu bentuk yang dipakai layar, cetak, dan ekspor .xlsx/.csv, sehingga angkanya selalu sama.
 * Bentuk yang sama dipakai laporan SDM U-05A (rekap hadir/cuti/lembur, laporan SDM per periode).
 */
final readonly class FinanceReportTable
{
    /**
     * @param  array<string, string>  $meta
     * @param  list<FinanceReportSection>  $sections
     */
    public function __construct(
        public string $key,
        public string $title,
        public string $description,
        public array $meta,
        public array $sections,
        public string $filePrefix = 'laporan-keuangan',
    ) {}

    /**
     * Baris ekspor: label simulasi, keterangan, lalu tiap bagian (judul, kolom, baris, jumlah).
     *
     * @return list<list<string|int|float|null>>
     */
    public function lines(): array
    {
        $lines = [
            [RsuSehatBersamaDataset::LABEL],
            ['Laporan', $this->title],
            ['Keterangan', $this->description],
            ['Fasilitas (fiktif)', (string) SimFacility::query()->orderBy('id')->value('name')],
        ];

        foreach ($this->meta as $label => $value) {
            $lines[] = [$label, $value];
        }

        $lines[] = ['Diunduh', now()->translatedFormat('d M Y H:i')];

        foreach ($this->sections as $section) {
            $lines[] = [];
            $lines[] = [$section->title];
            $lines[] = $section->columns;
            foreach ($section->rows as $row) {
                $lines[] = $row;
            }
            if ($section->footer !== null) {
                $lines[] = $section->footer;
            }
        }

        $lines[] = [];
        $lines[] = [RsuSehatBersamaDataset::LABEL];

        return $lines;
    }

    /** Indeks baris judul kolom bagian pertama (dicetak tebal di .xlsx). */
    public function headerIndex(): int
    {
        return 4 + count($this->meta) + 1 + 2;
    }

    public function fileName(string $extension): string
    {
        return $this->filePrefix.'-'.$this->key.'-'.now()->format('Ymd-His').'.'.$extension;
    }
}
