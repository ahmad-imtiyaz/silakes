<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\ShiftStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimServiceUnit;
use App\Models\Simulation\SimShift;
use App\Models\Simulation\SimShiftType;
use App\Simulation\Hr\HrSettings;
use App\Simulation\Hr\ScheduleBoard;
use App\Simulation\SimContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Kepala Unit atau Bagian SDM menyusun jadwal dinas: menugaskan pegawai ke unit + jenis shift + tanggal,
 * atau menghapus penugasan. Penugasan baru yang berbenturan (B-1 sampai B-5) ditolak dengan pesan jelas
 * (tambahan rancangan 13: teks hanya meminta "tandai"); jadwal yang sudah lewat tidak diubah.
 */
class SaveShift
{
    /** Jadwal paling jauh disusun sekian hari ke depan. */
    public const MAX_DAYS_AHEAD = 180;

    public function __construct(private SimContext $sim) {}

    /**
     * @param  array<string, mixed>  $data  employee, unit, shift_type, date (Y-m-d), notes
     */
    public function assign(array $data): SimShift
    {
        $this->sim->authorize(SimAbility::ManageSchedule);

        $employee = SimEmployee::query()->find((int) ($data['employee'] ?? 0)) ?? throw new BusinessRuleException('Pilih pegawai yang ditugaskan.');
        $unit = SimServiceUnit::query()->find((int) ($data['unit'] ?? 0)) ?? throw new BusinessRuleException('Pilih unit tempat bertugas.');
        $type = SimShiftType::query()->find((int) ($data['shift_type'] ?? 0)) ?? throw new BusinessRuleException('Pilih jenis shift.');
        $date = HrRules::date($data['date'] ?? null, 'tanggal dinas');
        $notes = HrRules::text($data['notes'] ?? null, 500);

        self::assertEditableDate($date);

        if ($date->gt(CarbonImmutable::today()->addDays(self::MAX_DAYS_AHEAD))) {
            throw new BusinessRuleException('Jadwal dinas paling jauh disusun '.self::MAX_DAYS_AHEAD.' hari ke depan.');
        }

        return DB::transaction(function () use ($employee, $unit, $type, $date, $notes): SimShift {
            $employee = SimEmployee::query()->lockForUpdate()->findOrFail($employee->id);
            $problems = ScheduleBoard::load($date, $date, HrSettings::for($this->sim->workspace()))->problems($employee, $unit->id, $type, $date);

            if ($problems !== []) {
                throw new BusinessRuleException(self::rejection($problems));
            }

            $shift = SimShift::query()->create([
                'sim_service_unit_id' => $unit->id,
                'sim_employee_id' => $employee->id,
                'sim_shift_type_id' => $type->id,
                'shift_date' => $date->toDateString(),
                'status' => ShiftStatus::Assigned,
                'notes' => $notes,
                'created_by' => auth()->id(),
                'creator_sim_role' => $this->sim->current->role()?->value,
            ]);

            $this->sim->activity->log('shift_assigned',
                "Menugaskan {$employee->employee_number} {$employee->name} di {$unit->name} shift {$type->name} ".$date->translatedFormat('d M Y'),
                $shift, ['unit' => $unit->code, 'shift_type' => $type->code, 'date' => $date->toDateString()]);

            return $shift;
        });
    }

    /**
     * Hapus penugasan yang belum lewat dan belum punya presensi. Bila yang dihapus adalah penugasan
     * pengganti, penugasan yang digantikan kembali berstatus "perlu pengganti".
     */
    public function remove(SimShift $shift, ?string $reason = null): void
    {
        $this->sim->authorize(SimAbility::ManageSchedule);
        $this->sim->assertInWorkspace($shift);

        DB::transaction(function () use ($shift, $reason): void {
            $shift = SimShift::query()->with(['employee', 'serviceUnit', 'shiftType', 'replaces'])->lockForUpdate()->findOrFail($shift->id);

            if ($shift->status === ShiftStatus::Replaced) {
                throw new BusinessRuleException('Penugasan yang sudah digantikan tetap disimpan sebagai riwayat dan tidak bisa dihapus.');
            }

            self::assertEditableDate($shift->shift_date);

            if ($shift->attendance()->exists()) {
                throw new BusinessRuleException('Penugasan ini sudah punya data presensi, jadi tidak bisa dihapus.');
            }

            $original = $shift->replaces;
            if ($original !== null && $original->status === ShiftStatus::Replaced) {
                $original->update(['status' => ShiftStatus::NeedsReplacement]);
            }

            $this->sim->activity->log('shift_removed',
                "Menghapus penugasan {$shift->employee->employee_number} {$shift->employee->name} di {$shift->serviceUnit->name} shift {$shift->shiftType->name} "
                .$shift->shift_date->translatedFormat('d M Y'),
                $shift, ['date' => $shift->shift_date->toDateString(), 'restored_shift_id' => $original?->id], HrRules::text($reason, 500));

            $shift->delete();
        });
    }

    /** Jadwal yang sudah lewat (sebelum hari ini) tidak diubah lagi. */
    public static function assertEditableDate(\DateTimeInterface $date): void
    {
        if (CarbonImmutable::parse($date->format('Y-m-d'))->lt(CarbonImmutable::today())) {
            throw new BusinessRuleException('Jadwal tanggal yang sudah lewat tidak diubah lagi.');
        }
    }

    /**
     * @param  array<string, string>  $problems
     */
    public static function rejection(array $problems): string
    {
        $lines = [];
        foreach ($problems as $code => $message) {
            $lines[] = "{$code}: {$message}";
        }

        return 'Penugasan ditolak karena berbenturan. '.implode(' ', $lines);
    }
}
