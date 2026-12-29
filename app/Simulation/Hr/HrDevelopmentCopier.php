<?php

namespace App\Simulation\Hr;

use App\Enums\SimRole;
use App\Enums\TrainingKind;
use App\Enums\TrainingNeedSource;
use App\Enums\TrainingResult;
use App\Enums\TrainingStatus;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimOrientation;
use App\Models\Simulation\SimTraining;
use App\Models\SimWorkspace;
use Carbon\CarbonImmutable;

/**
 * Menyalin data awal pengembangan SDM U-05A (rancangan 19) dari paket ke workspace: program orientasi
 * pegawai baru (ORT-0001 PGW-029, sebagian kegiatan umum sudah selesai) dan riwayat pelatihan (PLT-H01 …,
 * sudah selesai, peserta lulus, tanpa persetujuan ulang). Lamaran fiktif TIDAK disalin di sini: lamaran baru
 * masuk saat lowongan dibuka (DecideStaffRequest).
 */
class HrDevelopmentCopier
{
    public function __construct(private OrientationStarter $orientations) {}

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
