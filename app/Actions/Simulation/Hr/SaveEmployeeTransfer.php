<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\EmploymentEndingStatus;
use App\Enums\SimAbility;
use App\Enums\TransferKind;
use App\Enums\TransferStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimEmployeeTransfer;
use App\Models\Simulation\SimEmploymentEnding;
use App\Models\Simulation\SimServiceUnit;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Bagian SDM menyusun mutasi pegawai (rancangan 19 F): rotasi (unit berubah), promosi atau penyesuaian jabatan
 * (jabatan berubah). Data asal dibekukan saat disusun; tanggal efektif hari ini sampai 180 hari ke depan; alasan
 * wajib. Satu pegawai hanya punya satu perubahan yang belum berlaku (mutasi atau akhir masa kerja).
 */
class SaveEmployeeTransfer
{
    public const MAX_DAYS_AHEAD = 180;

    public function __construct(private SimContext $sim) {}

    /**
     * @param  array<string, mixed>  $data  sim_employee_id (baru), kind, to_unit_id, to_position, to_cost_center_id, effective_on, reason
     */
    public function handle(array $data, ?SimEmployeeTransfer $transfer = null): SimEmployeeTransfer
    {
        $this->sim->authorize(SimAbility::ManageEmploymentChanges);
        if ($transfer !== null) {
            $this->sim->assertInWorkspace($transfer);
        }

        return DB::transaction(function () use ($data, $transfer): SimEmployeeTransfer {
            if ($transfer !== null) {
                $transfer = SimEmployeeTransfer::query()->lockForUpdate()->findOrFail($transfer->id);
                if ($transfer->status !== TransferStatus::Draft) {
                    throw new BusinessRuleException("Mutasi {$transfer->transfer_number} sudah {$transfer->status->label()}; tidak bisa diubah.");
                }
            }

            $employee = SimEmployee::query()->lockForUpdate()->find($transfer?->sim_employee_id ?? (int) ($data['sim_employee_id'] ?? 0))
                ?? throw new BusinessRuleException('Pilih pegawai yang dimutasi.');
            $this->sim->assertInWorkspace($employee);

            if (! $employee->is_active) {
                throw new BusinessRuleException("{$employee->name} tidak aktif.");
            }

            $this->assertNoOtherChange($employee, $transfer?->id);

            $kind = TransferKind::tryFrom((string) ($data['kind'] ?? '')) ?? throw new BusinessRuleException('Pilih jenis mutasi.');
            $unit = SimServiceUnit::query()->find((int) ($data['to_unit_id'] ?? 0)) ?? throw new BusinessRuleException('Pilih unit tujuan.');
            $position = HrRules::text($data['to_position'] ?? null, 100) ?? throw new BusinessRuleException('Tulis jabatan tujuan.');
            $effective = HrRules::date($data['effective_on'] ?? null, 'Tanggal efektif');
            $reason = HrRules::reason($data['reason'] ?? null, 'mutasi');

            $today = now()->startOfDay();
            if ($effective->lt($today) || $effective->gt($today->copy()->addDays(self::MAX_DAYS_AHEAD))) {
                throw new BusinessRuleException('Tanggal efektif mutasi antara hari ini dan '.self::MAX_DAYS_AHEAD.' hari ke depan.');
            }

            $from = $transfer === null
                ? ['from_unit_id' => $employee->sim_service_unit_id, 'from_position' => $employee->position, 'from_cost_center_id' => $employee->sim_cost_center_id]
                : ['from_unit_id' => $transfer->from_unit_id, 'from_position' => $transfer->from_position, 'from_cost_center_id' => $transfer->from_cost_center_id];

            if ($kind === TransferKind::Rotation && $unit->id === $from['from_unit_id']) {
                throw new BusinessRuleException('Rotasi memindahkan pegawai ke unit lain; pilih unit tujuan yang berbeda.');
            }

            if ($kind !== TransferKind::Rotation && mb_strtolower($position) === mb_strtolower((string) $from['from_position'])) {
                throw new BusinessRuleException("{$kind->label()} mengubah jabatan; tulis jabatan tujuan yang berbeda dari jabatan sekarang.");
            }

            $attributes = $from + [
                'kind' => $kind,
                'to_unit_id' => $unit->id,
                'to_position' => $position,
                'to_cost_center_id' => $this->costCenter($data, $unit, $from),
                'effective_on' => $effective->toDateString(),
                'reason' => $reason,
            ];

            if ($transfer === null) {
                $transfer = SimEmployeeTransfer::query()->create($attributes + [
                    'transfer_number' => $this->sim->numbers->hrNumber($this->sim->workspace(), 'MPG'),
                    'sim_employee_id' => $employee->id,
                    'status' => TransferStatus::Draft,
                    'prepared_by' => auth()->id(),
                    'preparer_sim_role' => $this->sim->current->role()?->value,
                ]);
                $event = 'employee_transfer_created';
                $verb = 'Menyusun';
            } else {
                $transfer->update($attributes);
                $event = 'employee_transfer_updated';
                $verb = 'Mengubah';
            }

            $this->sim->activity->log($event, "{$verb} {$kind->label()} {$transfer->transfer_number} {$employee->employee_number} {$employee->name}", $transfer, [
                'to_unit' => $unit->code,
                'to_position' => $position,
                'effective_on' => $effective->toDateString(),
            ], $reason);

            return $transfer;
        });
    }

    public function submit(SimEmployeeTransfer $transfer): SimEmployeeTransfer
    {
        $this->sim->authorize(SimAbility::ManageEmploymentChanges);
        $this->sim->assertInWorkspace($transfer);

        return DB::transaction(function () use ($transfer): SimEmployeeTransfer {
            $transfer = SimEmployeeTransfer::query()->with('employee')->lockForUpdate()->findOrFail($transfer->id);

            if ($transfer->status !== TransferStatus::Draft) {
                throw new BusinessRuleException("Mutasi {$transfer->transfer_number} sudah {$transfer->status->label()}.");
            }

            if ($transfer->effective_on->lt(now()->startOfDay())) {
                throw new BusinessRuleException('Tanggal efektif mutasi sudah lewat; ubah tanggal efektifnya dulu.');
            }

            $transfer->update(['status' => TransferStatus::Submitted, 'submitted_at' => now()]);
            $this->sim->activity->log('employee_transfer_submitted', "Mengajukan mutasi {$transfer->transfer_number} {$transfer->employee->employee_number} {$transfer->employee->name}", $transfer);

            return $transfer;
        });
    }

    public function delete(SimEmployeeTransfer $transfer): void
    {
        $this->sim->authorize(SimAbility::ManageEmploymentChanges);
        $this->sim->assertInWorkspace($transfer);

        DB::transaction(function () use ($transfer): void {
            $transfer = SimEmployeeTransfer::query()->with('employee')->lockForUpdate()->findOrFail($transfer->id);

            if ($transfer->status !== TransferStatus::Draft) {
                throw new BusinessRuleException("Hanya draf mutasi yang bisa dihapus; {$transfer->transfer_number} sudah {$transfer->status->label()}.");
            }

            $this->sim->activity->log('employee_transfer_deleted', "Menghapus draf mutasi {$transfer->transfer_number} {$transfer->employee->employee_number} {$transfer->employee->name}", $transfer);
            $transfer->delete();
        });
    }

    /** Satu pegawai hanya punya satu perubahan yang belum berlaku. */
    public static function assertNoOtherChange(SimEmployee $employee, ?int $ignoreTransferId = null, ?int $ignoreEndingId = null): void
    {
        $pending = SimEmployeeTransfer::query()
            ->where('sim_employee_id', $employee->id)
            ->whereIn('status', [TransferStatus::Draft->value, TransferStatus::Submitted->value, TransferStatus::Established->value])
            ->when($ignoreTransferId !== null, fn ($query) => $query->whereKeyNot($ignoreTransferId))
            ->first();

        if ($pending !== null) {
            throw new BusinessRuleException("{$employee->name} masih punya mutasi {$pending->transfer_number} ({$pending->status->label()}).");
        }

        $ending = SimEmploymentEnding::query()
            ->where('sim_employee_id', $employee->id)
            ->whereIn('status', [EmploymentEndingStatus::Submitted->value, EmploymentEndingStatus::Established->value, EmploymentEndingStatus::Completed->value])
            ->when($ignoreEndingId !== null, fn ($query) => $query->whereKeyNot($ignoreEndingId))
            ->first();

        if ($ending !== null) {
            throw new BusinessRuleException("{$employee->name} punya akhir masa kerja {$ending->ending_number} ({$ending->status->label()}).");
        }
    }

    /**
     * Pusat biaya tujuan: pilihan isian, bawaan pusat biaya aktif unit tujuan, atau tetap bila unit tidak berubah.
     *
     * @param  array<string, mixed>  $data
     * @param  array{from_unit_id: ?int, from_position: ?string, from_cost_center_id: ?int}  $from
     */
    private function costCenter(array $data, SimServiceUnit $unit, array $from): ?int
    {
        if (! HrRules::isBlank($data['to_cost_center_id'] ?? null)) {
            $center = SimCostCenter::query()->find((int) $data['to_cost_center_id']);
            if ($center === null || ! $center->is_active) {
                throw new BusinessRuleException('Pilih pusat biaya tujuan yang aktif.');
            }

            return $center->id;
        }

        if ($unit->id === $from['from_unit_id']) {
            return $from['from_cost_center_id'];
        }

        return SimCostCenter::query()->where('sim_service_unit_id', $unit->id)->where('is_active', true)->value('id') ?? $from['from_cost_center_id'];
    }
}
