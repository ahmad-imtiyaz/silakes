<?php

namespace App\Actions\Simulation\Ancillary;

use App\Enums\AncillaryOrderStatus;
use App\Enums\ServiceCategory;
use App\Enums\ServiceUnitType;
use App\Enums\SimAbility;
use App\Enums\VisitStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAncillaryOrder;
use App\Models\Simulation\SimServiceType;
use App\Models\Simulation\SimServiceUnit;
use App\Models\Simulation\SimVisit;
use App\Simulation\SimContext;

/**
 * Petugas pelayanan meminta pemeriksaan penunjang (lab, radiologi) atau layanan farmasi.
 */
class OrderAncillary
{
    private const ANCILLARY_UNITS = [ServiceUnitType::Laboratory, ServiceUnitType::Radiology, ServiceUnitType::Pharmacy];

    public function __construct(private SimContext $sim) {}

    public function handle(SimVisit $visit, SimServiceUnit $unit, SimServiceType $serviceType): SimAncillaryOrder
    {
        $this->sim->authorize(SimAbility::OrderAncillary);
        $this->sim->assertInWorkspace($visit, $unit, $serviceType);

        if ($visit->status !== VisitStatus::InService) {
            throw new BusinessRuleException('Permintaan penunjang hanya untuk pasien yang sedang dilayani.');
        }

        if (! in_array($unit->type, self::ANCILLARY_UNITS, true)) {
            throw new BusinessRuleException("{$unit->name} bukan unit penunjang.");
        }

        if ($serviceType->category !== ServiceCategory::Ancillary) {
            throw new BusinessRuleException("{$serviceType->name} bukan layanan penunjang.");
        }

        $order = SimAncillaryOrder::query()->create([
            'sim_visit_id' => $visit->id,
            'sim_service_unit_id' => $unit->id,
            'sim_service_type_id' => $serviceType->id,
            'status' => AncillaryOrderStatus::Requested,
            'requested_at' => now(),
        ]);

        $this->sim->activity->log('ancillary_ordered', "Permintaan {$serviceType->name} untuk kunjungan {$visit->visit_number}", $order);

        return $order;
    }
}
