<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\EmploymentEndingStatus;
use App\Enums\EmploymentType;
use App\Enums\PayrollGroup;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimServiceUnit;
use App\Simulation\Hr\HrSettings;
use App\Simulation\Payroll\PayrollSettings;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Bagian SDM menambah atau mengubah data pegawai fiktif (dokumen Bu Arum U-05A: "Catat nomor pegawai,
 * profesi, jabatan, penempatan, jenis hubungan kerja, mulai kerja, dan status aktif. Tautkan ke unit
 * serta pusat biaya"). Pusat biaya kosong diisi pusat biaya milik unit penempatan.
 */
class SaveEmployee
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data, ?SimEmployee $employee = null): SimEmployee
    {
        $this->sim->authorize(SimAbility::ManageEmployees);
        if ($employee !== null) {
            $this->sim->assertInWorkspace($employee);
        }

        $number = mb_strtoupper((string) HrRules::text($data['employee_number'] ?? null));
        if (preg_match('/^[A-Z0-9][A-Z0-9.\/-]{2,29}$/', $number) !== 1) {
            throw new BusinessRuleException('Nomor pegawai 3–30 karakter: huruf, angka, titik, garis miring, atau tanda hubung (mis. PGW-029).');
        }

        $name = HrRules::text($data['name'] ?? null, 255) ?? throw new BusinessRuleException('Tulis nama pegawai.');
        $profession = HrRules::text($data['profession'] ?? null, 60) ?? throw new BusinessRuleException('Pilih profesi pegawai.');
        $settings = HrSettings::for($this->sim->workspace());

        if (! $settings->hasProfession($profession)) {
            throw new BusinessRuleException("Profesi \"{$profession}\" tidak ada di daftar profesi paket data.");
        }

        $unit = SimServiceUnit::query()->find((int) ($data['sim_service_unit_id'] ?? 0)) ?? throw new BusinessRuleException('Pilih unit penempatan pegawai.');
        $center = $this->costCenter($data, $unit);
        $type = EmploymentType::tryFrom((string) ($data['employment_type'] ?? '')) ?? throw new BusinessRuleException('Pilih jenis hubungan kerja.');
        $startedOn = HrRules::date($data['started_on'] ?? null, 'tanggal mulai kerja');

        if ($startedOn->isAfter(now())) {
            throw new BusinessRuleException('Tanggal mulai kerja tidak boleh di masa depan.');
        }

        $rate = HrRules::isBlank($data['overtime_rate'] ?? null)
            ? null
            : HrRules::number($data['overtime_rate'], 'Tarif lembur per jam', 0, 10_000_000);

        $attributes = [
            'employee_number' => $number,
            'name' => $name,
            'profession' => $profession,
            'position' => HrRules::text($data['position'] ?? null, 100),
            'sim_facility_id' => $unit->sim_facility_id,
            'sim_service_unit_id' => $unit->id,
            'sim_cost_center_id' => $center?->id,
            'employment_type' => $type,
            'started_on' => $startedOn->toDateString(),
            'is_active' => filter_var($data['is_active'] ?? true, FILTER_VALIDATE_BOOL),
            'overtime_rate' => $rate,
        ];

        // Gaji fiktif (Tahap 3, rancangan 20 bagian E): diubah Bagian SDM. Pegawai baru tanpa isian gaji memakai
        // tabel paket per profesi/jabatan; ubahan tanpa isian gaji tidak menyentuh gajinya.
        if (array_key_exists('payroll_group', $data)) {
            $attributes = [...$attributes, ...$this->salary($data)];
        } elseif ($employee === null) {
            $attributes = [...$attributes, ...PayrollSettings::for($this->sim->workspace())->fieldsFor($profession, $attributes['position'], $type)];
        }

        return DB::transaction(function () use ($employee, $attributes, $number): SimEmployee {
            $taken = SimEmployee::withTrashed()->where('employee_number', $number)
                ->when($employee, fn ($q) => $q->whereKeyNot($employee?->id))
                ->exists();

            if ($taken) {
                throw new BusinessRuleException("Nomor pegawai {$number} sudah dipakai.");
            }

            if ($employee === null) {
                $employee = SimEmployee::query()->create($attributes);
                $this->sim->activity->log('employee_created', "Menambah pegawai {$employee->employee_number} {$employee->name}", $employee, [
                    'profession' => $employee->profession,
                    'unit' => $employee->serviceUnit?->code,
                ]);

                return $employee;
            }

            $employee = SimEmployee::query()->lockForUpdate()->findOrFail($employee->id);

            // Rancangan 19 tafsiran 6: status aktif pegawai yang punya akhir masa kerja ditetapkan hanya diubah lewat menu itu.
            $ending = $employee->employmentEndings()->whereIn('status', [EmploymentEndingStatus::Established->value, EmploymentEndingStatus::Completed->value])->first();
            if ($ending !== null && $attributes['is_active'] !== $employee->is_active) {
                throw new BusinessRuleException("Status aktif {$employee->name} diatur akhir masa kerja {$ending->ending_number}; ubah lewat menu Mutasi & Akhir Masa Kerja.");
            }

            $employee->update($attributes);
            $changes = array_keys($employee->getChanges());
            $changes = array_values(array_diff($changes, ['updated_at']));

            if ($changes !== []) {
                $this->sim->activity->log('employee_updated', "Mengubah data pegawai {$employee->employee_number} {$employee->name}", $employee, [
                    'fields' => $changes,
                    'is_active' => $employee->is_active,
                ]);
            }

            return $employee;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    /**
     * @param  array<string, mixed>  $data
     * @return array{payroll_group: PayrollGroup, base_salary: ?float, allowance: ?float}
     */
    private function salary(array $data): array
    {
        $group = PayrollGroup::tryFrom((string) $data['payroll_group']) ?? throw new BusinessRuleException('Pilih kelompok penggajian.');

        if ($group === PayrollGroup::None) {
            return ['payroll_group' => $group, 'base_salary' => null, 'allowance' => null];
        }

        $label = $group === PayrollGroup::Honorarium ? 'Honor tetap' : 'Gaji pokok';
        $base = HrRules::isBlank($data['base_salary'] ?? null) ? null : HrRules::number($data['base_salary'], $label, 0, 1_000_000_000);
        $allowance = $group === PayrollGroup::Honorarium || HrRules::isBlank($data['allowance'] ?? null)
            ? ($group === PayrollGroup::Honorarium ? 0.0 : null)
            : HrRules::number($data['allowance'], 'Tunjangan tetap', 0, 1_000_000_000);

        return ['payroll_group' => $group, 'base_salary' => $base, 'allowance' => $allowance];
    }

    private function costCenter(array $data, SimServiceUnit $unit): ?SimCostCenter
    {
        $id = (int) ($data['sim_cost_center_id'] ?? 0);

        if ($id === 0) {
            return SimCostCenter::query()->where('sim_service_unit_id', $unit->id)->where('is_active', true)->first();
        }

        $center = SimCostCenter::query()->find($id);
        if ($center === null || ! $center->is_active) {
            throw new BusinessRuleException('Pilih pusat biaya yang aktif.');
        }

        return $center;
    }
}
