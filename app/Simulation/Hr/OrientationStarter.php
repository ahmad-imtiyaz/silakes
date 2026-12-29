<?php

namespace App\Simulation\Hr;

use App\Enums\OrientationStatus;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimOrientation;
use App\Models\SimWorkspace;
use App\Simulation\SimNumberGenerator;
use Carbon\CarbonImmutable;

/**
 * Membuat program orientasi (ORT-) untuk pegawai baru dari templat paket: kegiatan umum lalu kegiatan unit,
 * tanggal rencana selesai = mulai + lama orientasi latihan (hanya keterangan, tafsiran bawaan 1).
 */
class OrientationStarter
{
    public function __construct(private SimNumberGenerator $numbers) {}

    public function start(SimWorkspace $workspace, SimEmployee $employee, CarbonImmutable $startsOn, HrDevelopmentSettings $settings): SimOrientation
    {
        $orientation = SimOrientation::query()->create([
            'orientation_number' => $this->numbers->hrNumber($workspace, 'ORT'),
            'sim_employee_id' => $employee->id,
            'starts_on' => $startsOn->toDateString(),
            'planned_end_on' => $startsOn->addDays($settings->orientationDays)->toDateString(),
            'status' => OrientationStatus::InProgress,
        ]);

        foreach ($settings->orientationTemplate() as $position => $item) {
            $orientation->items()->create([
                'position' => $position + 1,
                'category' => $item['category'],
                'title' => $item['title'],
            ]);
        }

        return $orientation;
    }
}
