<?php

namespace App\Simulation\Quality;

use App\Enums\QualityCategory;
use App\Enums\QualityPeriodType;
use App\Enums\TargetOperator;
use App\Simulation\Imports\ImportCheckContext;
use App\Simulation\Imports\ImportColumn;
use App\Simulation\Imports\ImportTemplateDefinition;

/**
 * Format berkas Master Indikator Mutu RS per Unit (kiriman Bu Arum 30 Des 2026): 14 kolom, satu baris
 * satu indikator, CSV UTF-8 koma dengan desimal titik atau .xlsx. Dipakai impor master (dibaca lewat
 * ImportFileReader U-03) dan ekspor master (judul kolom persis berkas Bu Arum, jadi bisa diimpor ulang).
 *
 * @phpstan-type MasterRow array{code: string, unit: string, name: string, category: QualityCategory, target_operator: TargetOperator, target_value: float, unit_label: string, factor: int, period_type: QualityPeriodType, numerator_definition: string, denominator_definition: string, formula_text: string, data_source: ?string, definition: ?string, target_reference: ?string}
 */
final class QualityMasterTemplate implements ImportTemplateDefinition
{
    /** Judul kolom persis berkas Bu Arum (urutan = urutan kolom). */
    public const HEADERS = [
        'code' => 'Kode',
        'unit' => 'Unit pengelola',
        'name' => 'Nama indikator',
        'category' => 'Kategori',
        'operator' => 'Operator target',
        'target' => 'Nilai target',
        'unit_label' => 'Satuan',
        'period' => 'Periode',
        'numerator' => 'Data A (pembilang)',
        'denominator' => 'Data B (penyebut)',
        'formula' => 'Rumus',
        'data_source' => 'Sumber data',
        'definition' => 'Definisi dan aturan ukur',
        'reference' => 'Acuan target',
    ];

    private const OPTIONAL = ['data_source', 'definition', 'reference'];

    public function label(): string
    {
        return 'Master Indikator Mutu RS per Unit';
    }

    public function description(): string
    {
        return 'Satu baris untuk satu indikator: kode, unit pengelola, nama, kategori, operator & nilai target, satuan, periode, definisi pembilang & penyebut, rumus, sumber data, definisi, dan acuan target.';
    }

    public function columns(): array
    {
        $columns = [];
        foreach (self::HEADERS as $key => $header) {
            $columns[] = new ImportColumn(
                key: $key,
                label: $header,
                required: ! in_array($key, self::OPTIONAL, true),
                meaning: $header,
                format: 'Teks',
                example: '',
                rule: '',
                maxLength: 2000,
                aliases: [ImportColumn::normalizeHeader($header)],
            );
        }

        return $columns;
    }

    public function identifierKey(): string
    {
        return 'code';
    }

    public function lookups(): array
    {
        return [];
    }

    public function referenceLists(array $lookups): array
    {
        return [];
    }

    public function notes(): array
    {
        return [
            'Kategori: INM atau Internal simulasi. Operator target: ≥ (minimal) atau ≤ (batas atas).',
            'Nilai target angka skala 0–100 dengan desimal titik (mis. 76.61). Satuan: % atau indeks (0–100).',
            'Rumus: (A ÷ B) × 100 untuk satuan %, (A ÷ B) × 25 untuk indeks. Periode: Bulanan atau Semesteran.',
            'Kode yang sudah ada diperbarui, kode baru ditambahkan (aktif), unit pengelola baru ditambahkan otomatis.',
        ];
    }

    public function validate(array $data, ImportCheckContext $context): array
    {
        return array_map(fn (array $error) => ['column' => $error['column'], 'kind' => 'invalid', 'message' => $error['message']], self::parse($data)['errors']);
    }

    /**
     * Periksa & rapikan satu baris master.
     *
     * @param  array<string, string>  $data
     * @return array{row: ?array<string, mixed>, errors: list<array{column: ?string, message: string}>}
     */
    public static function parse(array $data): array
    {
        $errors = [];
        $error = function (string $column, string $message) use (&$errors): void {
            $errors[] = ['column' => self::HEADERS[$column] ?? $column, 'message' => $message];
        };
        $text = fn (string $key, int $max) => mb_substr(trim((string) ($data[$key] ?? '')), 0, $max);

        $code = mb_strtoupper($text('code', 40));
        if (preg_match('/^[A-Z0-9][A-Z0-9-]{1,19}$/', $code) !== 1) {
            $error('code', 'Kode 2–20 karakter: huruf, angka, atau tanda hubung (mis. INM-01).');
        }

        $unit = $text('unit', 150);
        if ($unit === '') {
            $error('unit', 'Unit pengelola wajib diisi.');
        }

        $name = $text('name', 255);
        if ($name === '') {
            $error('name', 'Nama indikator wajib diisi.');
        }

        $category = QualityCategory::fromMasterText($text('category', 40));
        if ($category === null) {
            $error('category', 'Kategori harus "INM" atau "Internal simulasi".');
        }

        $operator = TargetOperator::fromSymbol($text('operator', 5));
        if ($operator === null) {
            $error('operator', 'Operator target harus ≥ atau ≤.');
        }

        $targetText = str_replace(',', '.', $text('target', 20));
        $target = is_numeric($targetText) ? (float) $targetText : null;
        if ($target === null || $target < 0 || $target > 100) {
            $error('target', 'Nilai target harus angka 0–100 (desimal memakai titik).');
            $target = null;
        }

        $unitLabel = $text('unit_label', 30);
        $isIndex = str_starts_with(mb_strtolower($unitLabel), 'indeks');
        if ($unitLabel !== '%' && ! $isIndex) {
            $error('unit_label', 'Satuan harus % atau indeks (0–100).');
        }

        $period = QualityPeriodType::fromMasterText($text('period', 20));
        if ($period === null) {
            $error('period', 'Periode harus Bulanan atau Semesteran.');
        }

        $numerator = $text('numerator', 2000);
        if ($numerator === '') {
            $error('numerator', 'Definisi pembilang (Data A) wajib diisi.');
        }

        $denominator = $text('denominator', 2000);
        if ($denominator === '') {
            $error('denominator', 'Definisi penyebut (Data B) wajib diisi.');
        }

        $formula = $text('formula', 50);
        $factor = self::factor($formula);
        if ($factor === null) {
            $error('formula', 'Rumus harus (A ÷ B) × 100 atau (A ÷ B) × 25.');
        } elseif ($unitLabel === '%' && $factor !== 100) {
            $error('formula', 'Satuan % memakai rumus (A ÷ B) × 100.');
        } elseif ($isIndex && $factor !== 25) {
            $error('formula', 'Satuan indeks memakai rumus (A ÷ B) × 25.');
        }

        if ($errors !== []) {
            return ['row' => null, 'errors' => $errors];
        }

        $optional = fn (string $key) => ($value = $text($key, 2000)) === '' ? null : $value;

        return ['row' => [
            'code' => $code,
            'unit' => $unit,
            'name' => $name,
            'category' => $category,
            'target_operator' => $operator,
            'target_value' => round((float) $target, 2),
            'unit_label' => $unitLabel,
            'factor' => $factor,
            'period_type' => $period,
            'numerator_definition' => $numerator,
            'denominator_definition' => $denominator,
            'formula_text' => $formula,
            'data_source' => $optional('data_source'),
            'definition' => $optional('definition'),
            'target_reference' => $optional('reference'),
        ], 'errors' => []];
    }

    /** Faktor dari teks rumus: "(A ÷ B) × 100" → 100, "(A / B) x 25" → 25. */
    public static function factor(string $formula): ?int
    {
        $normalized = str_replace(['÷', '×', '*', ' '], ['/', 'x', 'x', ''], mb_strtolower($formula));

        if (preg_match('/^\(?a\/b\)?x(100|25)$/', $normalized, $match) !== 1) {
            return null;
        }

        return (int) $match[1];
    }
}
