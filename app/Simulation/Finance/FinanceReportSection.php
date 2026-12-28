<?php

namespace App\Simulation\Finance;

/**
 * Satu bagian tabel laporan keuangan (judul, kolom, baris, baris jumlah). Kolom rupiah ditandai
 * agar layar dan cetak memformatnya sama, sedangkan ekspor tetap berupa angka.
 */
final readonly class FinanceReportSection
{
    /**
     * @param  list<string>  $columns
     * @param  list<list<string|int|float|null>>  $rows
     * @param  list<int>  $money  indeks kolom bernilai rupiah
     * @param  list<string|int|float|null>|null  $footer
     */
    public function __construct(
        public string $title,
        public array $columns,
        public array $rows,
        public array $money = [],
        public ?array $footer = null,
        public string $empty = 'Tidak ada data pada periode ini.',
    ) {}

    public function isMoney(int $column): bool
    {
        return in_array($column, $this->money, true);
    }

    /** Nilai sel untuk layar dan cetak. */
    public function display(int $column, string|int|float|null $value): string
    {
        if ($value === null || $value === '') {
            return $value === null ? '' : '–';
        }

        if ($this->isMoney($column) && is_numeric($value)) {
            return rupiah((float) $value);
        }

        if (is_float($value)) {
            return number_format($value, $value == (int) $value ? 0 : 2, ',', '.');
        }

        if (is_int($value)) {
            return number_format($value, 0, ',', '.');
        }

        return $value;
    }
}
