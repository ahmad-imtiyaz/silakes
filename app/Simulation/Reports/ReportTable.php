<?php

namespace App\Simulation\Reports;

/**
 * Hasil satu laporan dalam bentuk tabel: dipakai apa adanya untuk tampilan layar, cetak/PDF,
 * ekspor Excel/CSV, dan salinan saat laporan difinalisasi (result_snapshot).
 *
 * Nilai disimpan mentah (angka), lalu diformat saat ditampilkan. Nilai null berarti
 * "tidak dapat dihitung" (mis. penyebut nol).
 */
final readonly class ReportTable
{
    /**
     * @param  list<array{key: string, label: string, format: string}>  $columns
     * @param  list<array<string, scalar|null>>  $rows
     * @param  array<string, scalar|null>|null  $total
     * @param  list<array{label: string, value: scalar|null, format: string}>  $summary
     * @param  list<string>  $notes
     */
    public function __construct(
        public string $title,
        public array $columns,
        public array $rows,
        public ?array $total = null,
        public array $summary = [],
        public array $notes = [],
    ) {}

    /**
     * @return array{title: string, columns: list<array{key: string, label: string, format: string}>, rows: list<array<string, scalar|null>>, total: array<string, scalar|null>|null, summary: list<array{label: string, value: scalar|null, format: string}>, notes: list<string>}
     */
    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'columns' => $this->columns,
            'rows' => $this->rows,
            'total' => $this->total,
            'summary' => $this->summary,
            'notes' => $this->notes,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        /** @var list<array{key: string, label: string, format: string}> $columns */
        $columns = $data['columns'] ?? [];
        /** @var list<array<string, scalar|null>> $rows */
        $rows = $data['rows'] ?? [];
        /** @var array<string, scalar|null>|null $total */
        $total = $data['total'] ?? null;
        /** @var list<array{label: string, value: scalar|null, format: string}> $summary */
        $summary = $data['summary'] ?? [];
        /** @var list<string> $notes */
        $notes = $data['notes'] ?? [];

        return new self((string) ($data['title'] ?? ''), $columns, $rows, $total, $summary, $notes);
    }

    /**
     * Format tampilan Indonesia: 1.234 · 12,5% · Rp1.234.567 · 22 menit · "–" bila tidak dapat dihitung.
     */
    public static function format(mixed $value, string $format): string
    {
        if ($value === null || $value === '') {
            return $format === 'text' ? '' : '–';
        }

        return match ($format) {
            'int' => number_format((float) $value, 0, ',', '.'),
            'number' => self::number((float) $value),
            'percent' => self::number((float) $value, 1).'%',
            'money' => rupiah((float) $value),
            'minutes' => self::number((float) $value, 1).' menit',
            default => (string) $value,
        };
    }

    /** Angka dengan koma desimal; nol di belakang koma dibuang (12,50 → 12,5; 3,00 → 3). */
    public static function number(float $value, int $decimals = 2): string
    {
        $text = number_format($value, $decimals, ',', '.');

        return str_contains($text, ',') ? rtrim(rtrim($text, '0'), ',') : $text;
    }

    /**
     * Nilai mentah untuk ekspor: angka tetap angka (Excel bisa menghitung), teks tetap teks.
     */
    public static function raw(mixed $value, string $format): string|int|float|null
    {
        if ($value === null) {
            return null;
        }

        return match ($format) {
            'int' => (int) $value,
            'number', 'percent', 'money', 'minutes' => (float) $value,
            default => (string) $value,
        };
    }
}
