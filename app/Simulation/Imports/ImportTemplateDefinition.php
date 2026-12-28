<?php

namespace App\Simulation\Imports;

/**
 * Definisi satu templat impor: kolom (= kamus data), daftar kode yang berlaku, dan aturan
 * pemeriksaan per baris. Pengenal ganda diperiksa ImportChecker memakai identifierKey().
 *
 * @phpstan-type ImportError array{column: ?string, kind: string, message: string}
 * @phpstan-type ReferenceList array{title: string, column: string, items: array<string, string>}
 */
interface ImportTemplateDefinition
{
    public function label(): string;

    /** Penjelasan singkat isi templat untuk mahasiswa. */
    public function description(): string;

    /**
     * @return list<ImportColumn>
     */
    public function columns(): array;

    /** Kolom pengenal unik (tidak boleh ganda). */
    public function identifierKey(): string;

    /**
     * Daftar kode yang berlaku di workspace aktif, per nama daftar (mis. "unit" => [kode => nama]).
     * Dipakai pemeriksa baris dan halaman Kamus Data › Kode referensi.
     *
     * @return array<string, array<string, string>>
     */
    public function lookups(): array;

    /**
     * Daftar kode untuk kamus data (judul, kolom yang memakainya, isi).
     *
     * @param  array<string, array<string, string>>  $lookups
     * @return list<ReferenceList>
     */
    public function referenceLists(array $lookups): array;

    /**
     * Catatan umum kamus data: pengenal unik, format tanggal, periode laporan.
     *
     * @return list<string>
     */
    public function notes(): array;

    /**
     * Periksa satu baris (tanpa pengenal ganda).
     *
     * @param  array<string, string>  $data
     * @return list<ImportError>
     */
    public function validate(array $data, ImportCheckContext $context): array;
}
