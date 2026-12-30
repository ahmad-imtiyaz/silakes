<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Kategori indikator mutu di master Bu Arum: INM (Permenkes 30/2022) atau internal simulasi.
 */
enum QualityCategory: string
{
    use HasOptions;

    case Inm = 'inm';
    case Internal = 'internal';

    public function label(): string
    {
        return match ($this) {
            self::Inm => 'INM',
            self::Internal => 'Internal simulasi',
        };
    }

    /** Teks kolom "Kategori" di berkas master (impor/ekspor). */
    public function masterText(): string
    {
        return $this->label();
    }

    public static function fromMasterText(string $text): ?self
    {
        return match (mb_strtolower(trim($text))) {
            'inm' => self::Inm,
            'internal simulasi', 'internal' => self::Internal,
            default => null,
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Inm => 'info',
            self::Internal => 'gray',
        };
    }
}
