<?php

namespace App\Simulation\Claims;

use App\Enums\BedClass;
use App\Enums\ClaimCareType;
use App\Enums\VisitType;
use App\Models\Simulation\SimBedOccupancy;
use App\Models\Simulation\SimClaimTariff;
use App\Models\Simulation\SimVisit;
use Illuminate\Support\Collection;

/**
 * Mencari tarif paket latihan untuk satu kunjungan: kelompok kasus dari kode diagnosis utama + jenis rawat; rawat
 * inap juga menurut kelas tempat tidur terakhir (VIP dibayar tarif kelas 1).
 */
final class ClaimTariffs
{
    /** @var Collection<int, SimClaimTariff>|null */
    private ?Collection $tariffs = null;

    public static function careType(SimVisit $visit): ClaimCareType
    {
        return $visit->visit_type === VisitType::Inpatient || $visit->admission !== null ? ClaimCareType::Inpatient : ClaimCareType::Outpatient;
    }

    /** Kelas tarif rawat inap: kelas tempat tidur terakhir, VIP → kelas 1, tanpa data → kelas 3. */
    public static function bedClass(SimVisit $visit): ?BedClass
    {
        if (self::careType($visit) !== ClaimCareType::Inpatient) {
            return null;
        }

        /** @var SimBedOccupancy|null $last */
        $last = $visit->admission?->occupancies->sortBy('from_at')->last();
        $class = $last?->bed?->bed_class ?? $visit->admission?->bed_class_entitlement ?? BedClass::Class3;

        return $class === BedClass::Vip ? BedClass::Class1 : $class;
    }

    public function find(SimVisit $visit, ?string $diagnosisCode): ?SimClaimTariff
    {
        if ($diagnosisCode === null) {
            return null;
        }

        $care = self::careType($visit);
        $class = self::bedClass($visit);
        $this->tariffs ??= SimClaimTariff::query()->orderBy('code')->orderBy('id')->get();

        return $this->tariffs->first(fn (SimClaimTariff $tariff) => $tariff->care_type === $care
            && ($care === ClaimCareType::Outpatient || $tariff->bed_class === $class)
            && in_array($diagnosisCode, (array) $tariff->diagnosis_codes, true));
    }
}
