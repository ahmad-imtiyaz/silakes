<?php

namespace App\Actions\Simulation\Registration;

use App\Enums\ServiceCategory;
use App\Enums\SimAbility;
use App\Enums\VisitStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimServiceType;
use App\Models\Simulation\SimVisit;
use App\Models\Simulation\SimVisitService;
use App\Simulation\SimContext;
use App\Simulation\VisitServiceRecorder;

/**
 * Mencatat layanan yang diberikan (mis. konsultasi dokter, tindakan). Harga dibekukan dari tarif saat ini.
 * Layanan penunjang dicatat otomatis saat hasilnya selesai, dan biaya kamar saat pasien pulang.
 */
class AddVisitService
{
    public function __construct(private SimContext $sim, private VisitServiceRecorder $services) {}

    public function handle(SimVisit $visit, SimServiceType $serviceType, float $qty = 1): SimVisitService
    {
        $this->sim->authorize(SimAbility::ServeVisit);
        $this->sim->assertInWorkspace($visit, $serviceType);

        if ($visit->status !== VisitStatus::InService) {
            throw new BusinessRuleException('Layanan hanya bisa dicatat saat pasien sedang dilayani.');
        }

        if (in_array($serviceType->category, [ServiceCategory::Ancillary, ServiceCategory::Room], true)) {
            throw new BusinessRuleException("{$serviceType->name} dicatat otomatis oleh sistem, bukan dari sini.");
        }

        if ($qty <= 0) {
            throw new BusinessRuleException('Jumlah layanan harus lebih dari nol.');
        }

        return $this->services->record($visit, $serviceType, $qty);
    }
}
