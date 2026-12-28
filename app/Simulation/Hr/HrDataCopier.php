<?php

namespace App\Simulation\Hr;

use App\Enums\JobDescriptionStatus;
use App\Enums\VerificationStatus;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimEmployeeDocument;
use App\Models\Simulation\SimJobDescription;
use App\Models\SimWorkspace;
use App\Simulation\SimNumberGenerator;
use Carbon\CarbonImmutable;

/**
 * Menyalin data SDM U-05A dari paket data ke workspace (dipanggil SimWorkspaceSeeder SETELAH data
 * keuangan, karena pegawai ditautkan ke pusat biaya): pusat biaya pegawai, register dokumen pegawai,
 * dan uraian jabatan contoh yang sudah disetujui. Tanggal dokumen di paket ditulis relatif terhadap
 * saat data dimuat (mis. SIP yang kedaluwarsa 10 hari lalu), jadi jebakannya selalu terlihat.
 */
class HrDataCopier
{
    public function __construct(private SimNumberGenerator $numbers) {}

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, int>  $units  kode unit layanan => id
     */
    public function copy(SimWorkspace $workspace, array $payload, array $units): void
    {
        $this->linkCostCenters($payload);

        $employees = SimEmployee::query()->pluck('id', 'employee_number');
        $today = CarbonImmutable::now()->startOfDay();

        foreach ($this->rows($payload, 'employee_documents') as $row) {
            if (! isset($employees[$row['employee']])) {
                continue;
            }

            $issued = $today->subDays((int) ($row['issued_days_ago'] ?? 0));
            $verified = (bool) ($row['verified'] ?? true);

            SimEmployeeDocument::query()->create([
                'sim_employee_id' => $employees[$row['employee']],
                'type' => $row['type'],
                'name' => $row['name'],
                'number' => $row['number'],
                'issued_on' => $issued->toDateString(),
                'expires_on' => isset($row['expires_in_days']) ? $today->addDays((int) $row['expires_in_days'])->toDateString() : null,
                'verification_status' => $verified ? VerificationStatus::Verified : VerificationStatus::Pending,
                'verified_at' => $verified ? CarbonImmutable::now()->subDays(min(7, (int) ($row['issued_days_ago'] ?? 0)))->subHour() : null,
                'verification_note' => $verified ? 'Diverifikasi dari paket data (simulasi).' : null,
                'notes' => $row['notes'] ?? null,
            ]);
        }

        foreach ($this->rows($payload, 'job_descriptions') as $row) {
            $effective = ($row['effective'] ?? 'year_start') === 'year_start' ? $today->startOfYear() : CarbonImmutable::parse((string) $row['effective']);
            $decidedAt = $effective->setTime(9, 0)->min(CarbonImmutable::now()->subMinute());

            SimJobDescription::query()->create([
                'job_number' => $this->numbers->hrNumber($workspace, 'UJ'),
                'position' => $row['position'],
                'sim_service_unit_id' => isset($row['unit']) ? ($units[$row['unit']] ?? null) : null,
                'version' => (int) ($row['version'] ?? 1),
                'purpose' => $row['purpose'],
                'duties' => $row['duties'],
                'responsibilities' => $row['responsibilities'],
                'outputs' => $row['outputs'],
                'competencies' => $row['competencies'],
                'qualifications' => $row['qualifications'],
                'effective_from' => $effective->toDateString(),
                'status' => JobDescriptionStatus::Approved,
                'submitted_at' => $decidedAt,
                'decided_at' => $decidedAt,
                'decision_note' => 'Uraian jabatan awal dari paket data (simulasi).',
            ]);
        }
    }

    /**
     * Pusat biaya pegawai: yang ditulis di paket (`cost_center`), atau pusat biaya milik unit pegawai.
     *
     * @param  array<string, mixed>  $payload
     */
    private function linkCostCenters(array $payload): void
    {
        $byCode = SimCostCenter::query()->pluck('id', 'code');
        $byUnit = SimCostCenter::query()->whereNotNull('sim_service_unit_id')->pluck('id', 'sim_service_unit_id');

        if ($byCode->isEmpty()) {
            return; // paket tanpa data keuangan lanjutan
        }

        $explicit = collect($this->rows($payload, 'employees'))->filter(fn (array $row) => isset($row['cost_center']))->pluck('cost_center', 'employee_number');

        foreach (SimEmployee::query()->get() as $employee) {
            $center = isset($explicit[$employee->employee_number]) ? ($byCode[$explicit[$employee->employee_number]] ?? null) : ($byUnit[$employee->sim_service_unit_id] ?? null);

            if ($center !== null) {
                $employee->update(['sim_cost_center_id' => $center]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return list<array<string, mixed>>
     */
    private function rows(array $payload, string $key): array
    {
        return array_values((array) ($payload[$key] ?? []));
    }
}
