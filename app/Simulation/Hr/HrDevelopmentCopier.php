<?php

namespace App\Simulation\Hr;

use App\Enums\CredentialKind;
use App\Enums\CredentialStatus;
use App\Enums\PrivilegeRecommendation;
use App\Enums\SimRole;
use App\Enums\TrainingKind;
use App\Enums\TrainingNeedSource;
use App\Enums\TrainingResult;
use App\Enums\TrainingStatus;
use App\Models\Simulation\SimCredential;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimOrientation;
use App\Models\Simulation\SimTraining;
use App\Models\SimWorkspace;
use App\Simulation\SimNumberGenerator;
use Carbon\CarbonImmutable;

/**
 * Menyalin data awal pengembangan SDM U-05A (rancangan 19) dari paket ke workspace: program orientasi
 * pegawai baru (ORT-0001 PGW-029, sebagian kegiatan umum sudah selesai) dan riwayat pelatihan (PLT-H01 …,
 * sudah selesai, peserta lulus, tanpa persetujuan ulang), dan riwayat SPK pegawai lama (KRD-/SPK-, 23-4).
 * Lamaran fiktif TIDAK disalin di sini: lamaran baru
 * masuk saat lowongan dibuka (DecideStaffRequest).
 */
class HrDevelopmentCopier
{
    public function __construct(private OrientationStarter $orientations, private SimNumberGenerator $numbers) {}

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, int>  $employees  nomor pegawai => id
     */
    public function copy(SimWorkspace $workspace, array $payload, array $employees, CarbonImmutable $today): void
    {
        $settings = HrDevelopmentSettings::fromPayload($payload);
        $now = CarbonImmutable::now();

        foreach ((array) ($payload['orientations'] ?? []) as $row) {
            $employee = isset($employees[$row['employee']]) ? SimEmployee::query()->find($employees[$row['employee']]) : null;
            if ($employee === null) {
                continue;
            }

            $startsOn = CarbonImmutable::instance($employee->started_on)->startOfDay();
            $orientation = $this->orientations->start($workspace, $employee, $startsOn, $settings);
            $this->markDone($orientation, (int) ($row['done'] ?? 0), $startsOn, $now);
        }

        foreach ((array) ($payload['training_history'] ?? []) as $row) {
            $date = $today->subDays((int) $row['days_ago']);
            $completedAt = $date->setTime(16, 0)->min($now->subMinute());

            $training = SimTraining::query()->create([
                'training_number' => $row['number'],
                'title' => $row['title'],
                'kind' => TrainingKind::tryFrom((string) ($row['kind'] ?? '')) ?? TrainingKind::Internal,
                'organizer' => $row['organizer'],
                'starts_on' => $date->toDateString(),
                'ends_on' => $date->toDateString(),
                'hours' => (float) $row['hours'],
                'certificate_name' => $row['certificate_name'] ?? null,
                'certificate_valid_years' => $row['certificate_valid_years'] ?? null,
                'notes' => 'Riwayat pelatihan dari paket data (simulasi).',
                'status' => TrainingStatus::Completed,
                'is_history' => true,
                'completed_at' => $completedAt,
            ]);

            foreach ((array) ($row['participants'] ?? []) as $number) {
                if (isset($employees[$number])) {
                    $training->participants()->create([
                        'sim_employee_id' => $employees[$number],
                        'need_source' => TrainingNeedSource::Other,
                        'note' => 'Riwayat pelatihan dari paket data (simulasi).',
                        'result' => TrainingResult::Passed,
                    ]);
                }
            }
        }

        $this->copyCredentials($workspace, $payload, $employees, $today, $settings, $now);
    }

    /**
     * Riwayat SPK pegawai lama (rancangan 19, paket): terbit `issued_days_ago` hari lalu (tidak sebelum 30 hari
     * sesudah mulai kerja) atau berakhir `expires_in_days` lagi; berlaku sesuai masa berlaku paket; semua butir
     * kewenangan mandiri. Nomor KRD-/SPK- diambil berurutan menurut tanggal terbit agar nomor baru melanjutkan.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, int>  $employees
     */
    private function copyCredentials(SimWorkspace $workspace, array $payload, array $employees, CarbonImmutable $today, HrDevelopmentSettings $settings, CarbonImmutable $now): void
    {
        $rows = [];

        foreach ((array) ($payload['credentials'] ?? []) as $row) {
            $employee = isset($employees[$row['employee'] ?? '']) ? SimEmployee::query()->find($employees[$row['employee']]) : null;
            if ($employee === null) {
                continue;
            }

            if (isset($row['expires_in_days'])) {
                $until = $today->addDays((int) $row['expires_in_days']);
                $from = $until->addDay()->subYearsNoOverflow($settings->credentialValidYears);
            } else {
                $from = $today->subDays((int) ($row['issued_days_ago'] ?? 365));
                if ($employee->started_on !== null) {
                    $from = $from->max(CarbonImmutable::instance($employee->started_on)->startOfDay()->addDays(30));
                }
                $until = $from->addYearsNoOverflow($settings->credentialValidYears)->subDay();
            }

            if ($from->gt($today)) {
                continue;
            }

            $rows[] = [$employee, $from, $until];
        }

        usort($rows, fn (array $a, array $b) => [$a[1]->timestamp, $a[0]->employee_number] <=> [$b[1]->timestamp, $b[0]->employee_number]);

        foreach ($rows as [$employee, $from, $until]) {
            $decidedAt = $from->setTime(10, 0)->min($now->subMinute());

            $credential = SimCredential::query()->create([
                'credential_number' => $this->numbers->hrNumber($workspace, 'KRD'),
                'sim_employee_id' => $employee->id,
                'kind' => CredentialKind::Initial,
                'status' => CredentialStatus::Established,
                'spk_number' => $this->numbers->hrNumber($workspace, 'SPK'),
                'valid_from' => $from->toDateString(),
                'valid_until' => $until->toDateString(),
                'is_history' => true,
                'submitted_at' => $decidedAt->subDays(7),
                'recommended_at' => $decidedAt->subDays(3),
                'decided_at' => $decidedAt,
                'decision_note' => 'Riwayat SPK dari paket data (simulasi).',
            ]);

            foreach ($settings->privilegesFor($employee->profession) as $index => $privilege) {
                $credential->privileges()->create([
                    'position' => $index + 1,
                    'privilege' => mb_substr($privilege, 0, 255),
                    'recommendation' => PrivilegeRecommendation::Independent,
                ]);
            }
        }
    }

    /** Kegiatan pertama sebanyak $count dianggap sudah dicentang Bagian SDM pada hari-hari awal orientasi. */
    private function markDone(SimOrientation $orientation, int $count, CarbonImmutable $startsOn, CarbonImmutable $now): void
    {
        foreach ($orientation->items()->limit(max(0, $count))->get() as $index => $item) {
            $item->update([
                'done_at' => $startsOn->addDays($index)->setTime(10, 0)->min($now->subMinute()),
                'doer_sim_role' => SimRole::HrOfficer->value,
                'note' => 'Data paket (simulasi).',
            ]);
        }
    }
}
