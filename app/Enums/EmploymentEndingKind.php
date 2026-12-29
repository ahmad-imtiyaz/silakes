<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis akhir masa kerja (AMK-). Pengunduran diri diajukan Pegawai; jenis lain disusun Bagian SDM.
 */
enum EmploymentEndingKind: string
{
    use HasOptions;

    case Resignation = 'resignation';
    case Retirement = 'retirement';
    case ContractEnd = 'contract_end';
    case Death = 'death';
    case Dismissal = 'dismissal';

    public function label(): string
    {
        return match ($this) {
            self::Resignation => 'Mengundurkan diri',
            self::Retirement => 'Pensiun',
            self::ContractEnd => 'Kontrak berakhir',
            self::Death => 'Meninggal dunia',
            self::Dismissal => 'Diberhentikan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Resignation => 'info',
            self::Retirement => 'teal',
            self::ContractEnd => 'gray',
            self::Death => 'gray',
            self::Dismissal => 'danger',
        };
    }
}
