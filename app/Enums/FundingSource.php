<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Sumber dana baris anggaran (fiktif, untuk latihan).
 */
enum FundingSource: string
{
    use HasOptions;

    case ServiceRevenue = 'service_revenue';
    case GovernmentSubsidy = 'government_subsidy';
    case Grant = 'grant';

    public function label(): string
    {
        return match ($this) {
            self::ServiceRevenue => 'Pendapatan layanan',
            self::GovernmentSubsidy => 'Subsidi pemerintah (tiruan)',
            self::Grant => 'Hibah (tiruan)',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::ServiceRevenue => 'success',
            self::GovernmentSubsidy => 'info',
            self::Grant => 'gray',
        };
    }
}
