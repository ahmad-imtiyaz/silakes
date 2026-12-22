<?php

namespace App\Simulation;

use App\Enums\BedStatus;
use App\Enums\RecordFileStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\SimDataset;
use App\Models\Simulation\SimBed;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimPatient;
use App\Models\Simulation\SimPayer;
use App\Models\Simulation\SimRecordFile;
use App\Models\Simulation\SimServiceType;
use App\Models\Simulation\SimServiceUnit;
use App\Models\Simulation\SimTariff;
use App\Models\Simulation\SimWard;
use App\Models\SimWorkspace;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Menyalin isi paket data (sim_datasets.payload) ke tabel sim_* milik satu workspace.
 *
 * Dipanggil saat sesi disiapkan dan saat workspace di-reset. Workspace harus kosong.
 * Rujukan antar-data di paket memakai KODE (mis. "POLI-UMUM"), lalu diubah ke id di sini.
 */
class SimWorkspaceSeeder
{
    public function __construct(
        private CurrentWorkspace $current,
        private SimNumberGenerator $numbers,
    ) {}

    public function seed(SimWorkspace $workspace, SimDataset $dataset): void
    {
        if (SimFacility::query()->forWorkspace($workspace)->exists()) {
            throw new BusinessRuleException('Workspace ini sudah berisi data. Kosongkan (reset) dulu sebelum diisi ulang.');
        }

        /** @var array<string, mixed> $payload */
        $payload = $dataset->payload ?? [];

        DB::transaction(function () use ($workspace, $payload): void {
            $this->current->run($workspace, fn () => $this->copy($workspace, $payload));
            $workspace->forceFill(['seeded_at' => now()])->save();
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function copy(SimWorkspace $workspace, array $payload): void
    {
        $facilities = [];
        foreach ($this->rows($payload, 'facilities') as $row) {
            $facilities[$row['code']] = SimFacility::query()->create(Arr::only($row, ['type', 'code', 'name', 'address', 'logo_path']))->id;
        }

        $units = [];
        foreach ($this->rows($payload, 'service_units') as $row) {
            $units[$row['code']] = SimServiceUnit::query()->create([
                ...Arr::only($row, ['code', 'name', 'type']),
                'sim_facility_id' => $facilities[$row['facility']],
            ])->id;
        }

        $wards = [];
        foreach ($this->rows($payload, 'wards') as $row) {
            $wards[$row['code']] = SimWard::query()->create([
                ...Arr::only($row, ['code', 'name']),
                'sim_facility_id' => $facilities[$row['facility']],
            ])->id;
        }

        foreach ($this->rows($payload, 'beds') as $row) {
            SimBed::query()->create([
                ...Arr::only($row, ['code', 'room_name', 'bed_class']),
                'sim_ward_id' => $wards[$row['ward']],
                'status' => $row['status'] ?? BedStatus::Available->value,
            ]);
        }

        foreach ($this->rows($payload, 'employees') as $row) {
            SimEmployee::query()->create([
                ...Arr::only($row, ['employee_number', 'name', 'profession', 'position', 'employment_type', 'started_on']),
                'sim_facility_id' => $facilities[$row['facility']],
                'sim_service_unit_id' => isset($row['unit']) ? $units[$row['unit']] : null,
            ]);
        }

        $payers = [];
        foreach ($this->rows($payload, 'payers') as $row) {
            $payers[$row['code']] = SimPayer::query()->create(Arr::only($row, ['code', 'name', 'type']))->id;
        }

        $serviceTypes = [];
        foreach ($this->rows($payload, 'service_types') as $row) {
            $serviceTypes[$row['code']] = SimServiceType::query()->create(Arr::only($row, ['code', 'name', 'category']))->id;
        }

        foreach ($this->rows($payload, 'tariffs') as $row) {
            SimTariff::query()->create([
                'sim_service_type_id' => $serviceTypes[$row['service']],
                'sim_payer_id' => isset($row['payer']) ? $payers[$row['payer']] : null,
                'bed_class' => $row['bed_class'] ?? null,
                'amount' => $row['amount'],
                'valid_from' => $row['valid_from'] ?? $payload['tariff_valid_from'] ?? '2026-01-01',
                'valid_to' => $row['valid_to'] ?? null,
            ]);
        }

        $highestRm = 0;
        foreach ($this->rows($payload, 'patients') as $row) {
            $patient = SimPatient::query()->create([
                ...Arr::only($row, ['rm_number', 'name', 'nik', 'birth_date', 'sex', 'address', 'phone', 'jkn_number']),
                'default_payer_id' => isset($row['payer']) ? $payers[$row['payer']] : null,
            ]);

            // Berkas fisik disimpan dengan sistem angka akhir (terminal digit): 2 digit terakhir No. RM.
            SimRecordFile::query()->create([
                'sim_patient_id' => $patient->id,
                'shelf_code' => $row['shelf_code'] ?? 'RAK-'.substr($patient->rm_number, -2),
                'status' => RecordFileStatus::Active,
            ]);

            $highestRm = max($highestRm, (int) preg_replace('/\D/', '', $patient->rm_number));
        }

        // Pasien baru melanjutkan nomor setelah pasien bawaan paket (mis. SIM-000021).
        $this->numbers->bumpTo($workspace, 'rm', $highestRm);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return list<array<string, mixed>>
     */
    private function rows(array $payload, string $key): array
    {
        return array_values($payload[$key] ?? []);
    }
}
