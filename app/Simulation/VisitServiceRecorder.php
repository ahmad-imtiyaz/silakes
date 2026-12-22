<?php

namespace App\Simulation;

use App\Enums\BedClass;
use App\Enums\VisitServiceStatus;
use App\Models\Simulation\SimAncillaryOrder;
use App\Models\Simulation\SimServiceType;
use App\Models\Simulation\SimVisit;
use App\Models\Simulation\SimVisitService;
use Carbon\CarbonInterface;

/**
 * Mencatat layanan yang diterima pasien pada satu kunjungan (sumber tagihan U-05B).
 * Harga diambil dari tarif yang berlaku saat itu lalu DIBEKUKAN di baris layanan.
 */
class VisitServiceRecorder
{
    public function __construct(private TariffResolver $tariffs) {}

    public function record(
        SimVisit $visit,
        SimServiceType $serviceType,
        float $qty = 1,
        ?BedClass $bedClass = null,
        ?SimAncillaryOrder $order = null,
        ?CarbonInterface $performedAt = null,
    ): SimVisitService {
        $performedAt ??= now();
        $tariff = $this->tariffs->resolve($serviceType, $visit->payer, $bedClass, $performedAt);
        $unitPrice = (float) $tariff->amount;

        return SimVisitService::query()->create([
            'sim_visit_id' => $visit->id,
            'sim_service_type_id' => $serviceType->id,
            'sim_ancillary_order_id' => $order?->id,
            'qty' => $qty,
            'unit_price' => $unitPrice,
            'amount' => round($qty * $unitPrice, 2),
            'status' => VisitServiceStatus::Done,
            'performed_at' => $performedAt,
        ]);
    }

    /**
     * Catat layanan berdasarkan kode, bila kode itu ada di paket data.
     */
    public function recordByCode(SimVisit $visit, string $code, float $qty = 1, ?BedClass $bedClass = null): ?SimVisitService
    {
        $serviceType = SimServiceType::query()->where('code', $code)->first();

        return $serviceType === null ? null : $this->record($visit, $serviceType, $qty, $bedClass);
    }
}
