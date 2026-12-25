<?php

namespace App\Actions\Simulation\Registration;

use App\Enums\QueueStatus;
use App\Enums\ServiceUnitType;
use App\Enums\SimAbility;
use App\Enums\VisitStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimDoctorSchedule;
use App\Models\Simulation\SimQueueTicket;
use App\Models\Simulation\SimServiceUnit;
use App\Models\Simulation\SimVisit;
use App\Models\Simulation\SimVisitTransfer;
use App\Simulation\DoctorSchedules;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Alih poli: kunjungan yang sama pindah ke poli lain dan mendapat antrean baru di poli tujuan.
 */
class TransferVisitUnit
{
    public function __construct(private SimContext $sim, private DoctorSchedules $schedules) {}

    public function handle(SimVisit $visit, SimServiceUnit $toUnit, ?string $reason = null): SimVisitTransfer
    {
        $this->sim->authorize(SimAbility::ServeVisit);
        $this->sim->assertInWorkspace($visit, $toUnit);

        if (! $visit->status->isActive() || $visit->admission()->exists()) {
            throw new BusinessRuleException('Alih poli hanya untuk kunjungan rawat jalan yang masih berjalan.');
        }

        if ($toUnit->type !== ServiceUnitType::OutpatientClinic || ! $toUnit->is_active) {
            throw new BusinessRuleException("{$toUnit->name} bukan poli tujuan yang valid.");
        }

        if ($toUnit->id === $visit->sim_service_unit_id) {
            throw new BusinessRuleException('Poli tujuan sama dengan poli saat ini.');
        }

        return DB::transaction(function () use ($visit, $toUnit, $reason) {
            $now = now();

            // Poli tujuan berjadwal: pasien dialihkan ke dokter yang praktik hari ini (kuota tetap dijaga).
            SimDoctorSchedule::query()->where('sim_service_unit_id', $toUnit->id)->lockForUpdate()->get(['id']);
            $schedule = $this->schedules->resolve($toUnit, null, null, $now);

            $transfer = SimVisitTransfer::query()->create([
                'sim_visit_id' => $visit->id,
                'from_unit_id' => $visit->sim_service_unit_id,
                'to_unit_id' => $toUnit->id,
                'reason' => $reason,
                'transferred_at' => $now,
            ]);

            $visit->queueTickets()
                ->whereIn('status', [QueueStatus::Waiting->value, QueueStatus::Called->value, QueueStatus::Skipped->value])
                ->update(['status' => QueueStatus::Done->value]);

            SimQueueTicket::query()->create([
                'sim_visit_id' => $visit->id,
                'sim_service_unit_id' => $toUnit->id,
                'queue_date' => $now->toDateString(),
                'number' => $this->sim->numbers->queueNumber($this->sim->workspace(), $toUnit->code, $now),
                'status' => QueueStatus::Waiting,
            ]);

            $visit->update([
                'sim_service_unit_id' => $toUnit->id,
                'doctor_id' => $schedule?->sim_employee_id,
                'sim_doctor_schedule_id' => $schedule?->id,
                'status' => VisitStatus::Waiting,
            ]);

            $this->sim->activity->log('visit_transferred', "Kunjungan {$visit->visit_number} dialihkan ke {$toUnit->name}", $transfer, reason: $reason);

            return $transfer;
        });
    }
}
