<?php

namespace App\Simulation\Imports;

/**
 * Satu kolom templat impor. Isinya sekaligus menjadi baris kamus data (arti, wajib, format,
 * contoh, aturan), jadi kamus dan pemeriksa baris selalu sama.
 */
final readonly class ImportColumn
{
    /**
     * @param  list<string>  $aliases  variasi judul kolom yang dikenali (sudah dinormalkan: huruf kecil, tanpa spasi/tanda baca)
     */
    public function __construct(
        public string $key,
        public string $label,
        public bool $required,
        public string $meaning,
        public string $format,
        public string $example,
        public string $rule,
        public int $maxLength = 100,
        public array $aliases = [],
    ) {}

    /**
     * Judul kolom dinormalkan agar "No. RM", "no_rm", dan "NO RM" dianggap sama.
     */
    public static function normalizeHeader(string $header): string
    {
        return preg_replace('/[^a-z0-9]/', '', mb_strtolower($header)) ?? '';
    }

    /**
     * @return list<string>
     */
    public function headerKeys(): array
    {
        return array_values(array_unique([self::normalizeHeader($this->key), ...$this->aliases]));
    }
}
