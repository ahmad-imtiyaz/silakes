<?php

namespace App\Simulation\Finance;

use App\Enums\BedClass;
use App\Enums\CostLineKind;
use App\Enums\PayerType;
use App\Enums\ServiceCategory;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimCostSheet;
use App\Models\Simulation\SimPayer;
use App\Models\Simulation\SimServiceType;
use App\Simulation\TariffResolver;
use Carbon\CarbonInterface;

/**
 * Menghitung lembar biaya. Alokasi baris biaya bersama = biaya bersama × nilai dasar unit ini ÷
 * total dasar, dibulatkan ke rupiah. Tarif pembanding = tarif penjamin Umum yang berlaku di akhir
 * periode (kamar: kelas 3); lembar final memakai tarif yang dibekukan saat finalisasi.
 */
class CostSheetCalculator
{
    public function __construct(private TariffResolver $tariffs) {}

    public static function allocate(float $amount, float $baseValue, float $baseTotal): float
    {
        if ($baseTotal <= 0) {
            return 0.0;
        }

        return round($amount * $baseValue / $baseTotal);
    }

    public function calculate(SimCostSheet $sheet): CostSheetResult
    {
        $direct = 0.0;
        $pool = 0.0;
        $allocated = 0.0;

        foreach ($sheet->lines as $line) {
            if ($line->kind === CostLineKind::Direct) {
                $direct += (float) $line->allocated_amount;
            } else {
                $pool += (float) $line->amount;
                $allocated += (float) $line->allocated_amount;
            }
        }

        $tariff = $sheet->isDraft()
            ? $this->generalTariff($sheet->serviceType, $sheet->period_end)
            : ($sheet->tariff_amount !== null ? (float) $sheet->tariff_amount : null);

        return new CostSheetResult(round($direct, 2), round($pool, 2), round($allocated, 2), $sheet->volume, $tariff);
    }

    /** Tarif penjamin Umum (bayar sendiri) yang berlaku pada tanggal itu; null bila belum ada. */
    public function generalTariff(SimServiceType $type, CarbonInterface $at): ?float
    {
        $self = SimPayer::query()->where('type', PayerType::SelfPay->value)->first();

        try {
            return (float) $this->tariffs->resolve($type, $self, $type->category === ServiceCategory::Room ? BedClass::Class3 : null, $at->copy()->endOfDay())->amount;
        } catch (BusinessRuleException) {
            return null;
        }
    }
}
