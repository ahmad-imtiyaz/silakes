<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis dokumen pengadaan alat (Panduan Bab VII 7.1: pengadaan disertai dokumen penerimaan
 * dan pemeriksaan fungsi alat).
 */
enum InventoryDocumentType: string
{
    use HasOptions;

    case Receipt = 'receipt';
    case FunctionCheck = 'function_check';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Receipt => 'Dokumen penerimaan / serah terima',
            self::FunctionCheck => 'Berita acara pemeriksaan fungsi',
            self::Other => 'Dokumen lain (garansi, buku petunjuk)',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Receipt => 'Penerimaan',
            self::FunctionCheck => 'Pemeriksaan fungsi',
            self::Other => 'Lainnya',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Receipt => 'info',
            self::FunctionCheck => 'teal',
            self::Other => 'gray',
        };
    }

    /**
     * Dokumen yang wajib ada untuk setiap alat menurut Panduan 7.1.
     *
     * @return list<self>
     */
    public static function required(): array
    {
        return [self::Receipt, self::FunctionCheck];
    }
}
