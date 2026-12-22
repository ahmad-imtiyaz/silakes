<?php

namespace App\Actions\Simulation\Inpatient;

use App\Enums\BedClass;
use App\Enums\BedStatus;
use App\Enums\DischargeStatus;
use App\Enums\SimAbility;
use App\Enums\VisitStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAdmission;
use App\Models\Simulation\SimBedOccupancy;
use App\Simulation\ServiceCodes;
use App\Simulation\SimContext;
use App\Simulation\VisitServiceRecorder;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Pasien pulang rawat inap: tutup hunian tempat tidur, hitung biaya kamar, selesaikan kunjungan.
 *
 * Biaya kamar = jumlah hari × tarif kelas, dihitung per kelas tempat tidur yang ditempati.
 * Hari dihitung dari pergantian tanggal (hari pulang tidak dihitung), minimal 1 hari.
 */
class DischargePatient
{
    public function __construct(private SimContext $sim, private VisitServiceRecorder $services) {}

    public function handle(SimAdmission $admission, DischargeStatus $status): SimAdmission
    {
        $this->sim->authorize(SimAbility::ManageAdmission);
        $this->sim->assertInWorkspace($admission);

        if ($admission->discharged_at !== null) {
            throw new BusinessRuleException('Pasien ini sudah dicatat pulang.');
        }

        DB::transaction(function () use ($admission, $status) {
            $now = now();
            $visit = $admission->visit;

            // Selalu baca dari database: objek admisi bisa membawa data hunian lama.
            if (($current = $admission->activeOccupancy()->first()) !== null) {
                $current->update(['to_at' => $now]);
                $current->bed->update(['status' => BedStatus::Cleaning]);
            }

            $admission->update(['discharged_at' => $now, 'discharge_status' => $status]);

            foreach (self::roomDays($admission->occupancies()->with('bed')->orderBy('from_at')->get(), $now) as $class => $days) {
                $this->services->recordByCode($visit, ServiceCodes::ROOM, $days, BedClass::from($class));
            }

            $visit->update(['status' => VisitStatus::Done, 'finished_at' => $now]);

            $this->sim->activity->log('patient_discharged', "Pasien {$visit->patient->rm_number} pulang ({$status->label()})", $admission);
        });

        return $admission;
    }

    /**
     * Jumlah hari rawat per kelas tempat tidur.
     *
     * @param  Collection<int, SimBedOccupancy>  $occupancies  urut dari yang paling awal
     * @return array<string, int>
     */
    public static function roomDays(Collection $occupancies, CarbonInterface $dischargedAt): array
    {
        $days = [];

        foreach ($occupancies as $occupancy) {
            $class = $occupancy->bed->bed_class->value;
            $end = $occupancy->to_at ?? $dischargedAt;
            $days[$class] = ($days[$class] ?? 0) + (int) round($occupancy->from_at->startOfDay()->diffInDays($end->startOfDay()));
        }

        if (array_sum($days) === 0 && $occupancies->isNotEmpty()) {
            return [$occupancies->last()->bed->bed_class->value => 1];
        }

        return array_filter($days, fn (int $count) => $count > 0);
    }
}
