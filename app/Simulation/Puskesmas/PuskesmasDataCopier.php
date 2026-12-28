<?php

namespace App\Simulation\Puskesmas;

use App\Enums\ActivityPlanStatus;
use App\Enums\ActivityPlanType;
use App\Models\Simulation\SimActivityParticipant;
use App\Models\Simulation\SimActivityPlan;
use App\Models\Simulation\SimActivityPlanLine;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimNetworkUnit;
use App\Models\Simulation\SimPatient;
use App\Models\Simulation\SimProgram;
use App\Models\Simulation\SimProgramActivity;
use App\Models\Simulation\SimProgramIndicator;
use App\Models\Simulation\SimProgramTarget;
use App\Models\Simulation\SimRegion;
use App\Models\Simulation\SimTargetEstimate;
use App\Models\Simulation\SimVisit;
use App\Models\SimWorkspace;
use App\Simulation\SimNumberGenerator;
use Carbon\CarbonImmutable;

/**
 * Menyalin data Puskesmas U-06 dari paket data ke workspace (dipanggil SimWorkspaceSeeder SETELAH
 * kunjungan riwayat, karena peserta kegiatan dalam gedung menunjuk kunjungan poli): wilayah kerja,
 * jejaring, tabel sasaran, register sasaran, program + indikator, RUK/RPK yang sudah disetujui, dan
 * kegiatan beserta pesertanya.
 *
 * Tanggal di paket ditulis relatif terhadap saat data dimuat ({months_ago, day}, {days_from_now},
 * {days_ago}), sehingga kegiatan "bulan lalu" (bukti praktik 45/50 dan 33/50) selalu berada di bulan
 * kalender sebelum sesi. Rujukan antar-data memakai kode/kunci paket, lalu diubah ke id di sini.
 *
 * Tahun rencana (RUK/RPK) = tahun "bulan lalu", agar kegiatan bulan lalu selalu berada di tahun rencananya
 * walau data dimuat bulan Januari. Tabel sasaran dibuat untuk tahun itu dan tahun berjalan. Baris RPK yang
 * jatuh setelah akhir tahun rencana digeser ke 31 Desember bila tahun rencana = tahun berjalan (muat akhir
 * Desember), atau dilewati bila tahun rencana sudah lewat (muat Januari).
 */
class PuskesmasDataCopier
{
    public function __construct(private SimNumberGenerator $numbers) {}

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, int>  $units  kode unit layanan => id
     */
    public function copy(SimWorkspace $workspace, array $payload, int $facilityId, array $units): void
    {
        if ($this->rows($payload, 'regions') === []) {
            return; // paket tanpa data Puskesmas
        }

        $today = CarbonImmutable::now()->startOfDay();
        $employees = SimEmployee::query()->pluck('id', 'employee_number');

        $regions = [];
        foreach ($this->rows($payload, 'regions') as $row) {
            $regions[$row['code']] = SimRegion::query()->create([
                'sim_facility_id' => $facilityId,
                'code' => $row['code'],
                'name' => $row['name'],
                'type' => $row['type'] ?? 'village',
                'population' => $row['population'] ?? null,
                'households' => $row['households'] ?? null,
                'data_source' => $row['data_source'] ?? null,
                'data_year' => $today->year + (int) ($row['data_year_offset'] ?? 0),
            ])->id;
        }

        $networks = [];
        foreach ($this->rows($payload, 'network_units') as $row) {
            $networks[$row['code']] = SimNetworkUnit::query()->create([
                'sim_region_id' => $regions[$row['region']],
                'type' => $row['type'],
                'code' => $row['code'],
                'name' => $row['name'],
                'address' => $row['address'] ?? null,
                'cadre_count' => $row['cadre_count'] ?? null,
                'is_active' => $row['is_active'] ?? true,
            ])->id;
        }

        foreach ($this->rows($payload, 'target_estimates') as $row) {
            foreach (array_unique([self::planYear($today), $today->year]) as $year) {
                SimTargetEstimate::query()->create([
                    'sim_region_id' => $regions[$row['region']],
                    'target_group' => $row['group'],
                    'year' => $year,
                    'estimated_count' => (int) $row['count'],
                    'data_source' => $row['source'] ?? null,
                ]);
            }
        }

        $patients = SimPatient::query()->pluck('id', 'rm_number');
        $targets = [];
        foreach ($this->rows($payload, 'program_targets') as $row) {
            $targets[$row['key']] = SimProgramTarget::query()->create([
                'target_number' => $this->numbers->puskesmasNumber($workspace, 'SAS'),
                'target_group' => $row['group'],
                'name' => $row['name'],
                'sex' => $row['sex'],
                'birth_date' => isset($row['birth_months_ago']) ? $today->subMonthsNoOverflow((int) $row['birth_months_ago'])->subDays((int) ($row['birth_day_offset'] ?? 0))->toDateString() : null,
                'guardian_name' => $row['guardian'] ?? null,
                'address' => $row['address'] ?? null,
                'sim_region_id' => $regions[$row['region']],
                'sim_network_unit_id' => isset($row['network']) ? $networks[$row['network']] : null,
                'sim_patient_id' => isset($row['patient']) ? ($patients[$row['patient']] ?? null) : null,
                'registered_on' => $today->subMonthsNoOverflow((int) ($row['registered_months_ago'] ?? 6))->startOfMonth()->toDateString(),
                'is_active' => true,
            ])->id;
        }

        $programs = [];
        foreach ($this->rows($payload, 'programs') as $row) {
            $program = SimProgram::query()->create([
                'code' => $row['code'],
                'name' => $row['name'],
                'cluster' => $row['cluster'] ?? null,
                'priority_problem' => $row['priority_problem'],
                'target_group' => $row['target_group'],
                'region_ids' => array_values(array_map(fn (string $code) => $regions[$code], (array) ($row['regions'] ?? []))),
                'activity_kinds' => array_values((array) $row['activity_kinds']),
                'pic_employee_id' => isset($row['pic']) ? ($employees[$row['pic']] ?? null) : null,
                'is_active' => true,
            ]);
            $programs[$row['code']] = $program->id;

            foreach ((array) ($row['indicators'] ?? []) as $indicator) {
                SimProgramIndicator::query()->create([
                    'sim_program_id' => $program->id,
                    'code' => $indicator['code'],
                    'name' => $indicator['name'],
                    'definition' => $indicator['definition'] ?? null,
                    'numerator_definition' => $indicator['numerator'],
                    'denominator_definition' => $indicator['denominator'],
                    'denominator_source' => $indicator['denominator_source'] ?? 'registered',
                    'target_group' => $indicator['target_group'] ?? $row['target_group'],
                    'counted_kinds' => array_values((array) $indicator['counted_kinds']),
                    'target_percent' => $indicator['target_percent'],
                    'frequency' => $indicator['frequency'] ?? 'monthly',
                    'verification_source' => $indicator['verification_source'] ?? null,
                    'pic_employee_id' => isset($indicator['pic']) ? ($employees[$indicator['pic']] ?? null) : $program->pic_employee_id,
                    'is_active' => true,
                ]);
            }
        }

        $planLines = $this->copyPlans($workspace, $payload, $today, $programs, $regions, $networks, $employees->all());
        $this->copyActivities($workspace, $payload, $programs, $regions, $networks, $units, $employees->all(), $targets, $planLines);
    }

    /**
     * RUK lalu RPK (RPK menunjuk RUK asal lewat 'source'), semuanya sudah disetujui di paket.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, int>  $programs
     * @param  array<string, int>  $regions
     * @param  array<string, int>  $networks
     * @param  array<string, int>  $employees
     * @return array<string, int> kunci baris paket => id baris rencana
     */
    private function copyPlans(SimWorkspace $workspace, array $payload, CarbonImmutable $today, array $programs, array $regions, array $networks, array $employees): array
    {
        $plans = [];
        $lines = [];
        $planYear = self::planYear($today);
        $planEnd = CarbonImmutable::create($planYear, 12, 31);

        foreach ($this->rows($payload, 'activity_plans') as $row) {
            $type = ActivityPlanType::from((string) $row['type']);
            $status = ActivityPlanStatus::from((string) ($row['status'] ?? 'approved'));
            $decidedAt = CarbonImmutable::create($planYear, 1, 1)->addDays((int) ($row['approved_day_of_year'] ?? 10))->setTime(10, 0)->min(CarbonImmutable::now()->subMinute());

            $plan = SimActivityPlan::query()->create([
                'plan_number' => $this->numbers->puskesmasNumber($workspace, $type->prefix()),
                'type' => $type,
                'sim_program_id' => $programs[$row['program']],
                'year' => $planYear,
                'source_plan_id' => isset($row['source']) ? $plans[$row['source']] : null,
                'status' => $status,
                'notes' => $row['notes'] ?? null,
                'submitted_at' => $status === ActivityPlanStatus::Draft ? null : $decidedAt->subDay(),
                'decided_at' => in_array($status, [ActivityPlanStatus::Approved, ActivityPlanStatus::Returned], true) ? $decidedAt : null,
                'decider_sim_role' => in_array($status, [ActivityPlanStatus::Approved, ActivityPlanStatus::Returned], true) ? 'puskesmas_head' : null,
                'decision_note' => $row['decision_note'] ?? null,
            ]);
            $plans[$row['key']] = $plan->id;

            $position = 0;
            foreach ((array) $row['lines'] as $line) {
                $date = isset($line['date']) ? self::date((array) $line['date'], $today) : null;
                if ($date !== null && $date->gt($planEnd)) {
                    if ($planYear !== $today->year) {
                        continue;
                    }
                    $date = $planEnd;
                }

                $lines[$line['key']] = SimActivityPlanLine::query()->create([
                    'sim_activity_plan_id' => $plan->id,
                    'ruk_line_id' => isset($line['ruk']) ? $lines[$line['ruk']] : null,
                    'position' => ++$position,
                    'activity_kind' => $line['kind'],
                    'name' => $line['name'],
                    'objective' => $line['objective'] ?? null,
                    'target_value' => $line['target_value'] ?? null,
                    'target_unit' => $line['target_unit'] ?? null,
                    'sim_region_id' => isset($line['region']) ? $regions[$line['region']] : null,
                    'sim_network_unit_id' => isset($line['network']) ? $networks[$line['network']] : null,
                    'location' => $line['location'] ?? null,
                    'planned_months' => isset($line['months']) ? array_values(array_map('intval', (array) $line['months'])) : null,
                    'planned_on' => $date?->toDateString(),
                    'executor_employee_id' => isset($line['executor']) ? ($employees[$line['executor']] ?? null) : null,
                    'cost_estimate' => $line['cost'] ?? null,
                    'notes' => $line['notes'] ?? null,
                ])->id;
            }
        }

        return $lines;
    }

    /**
     * Kegiatan yang sudah dilaksanakan + peserta. Peserta ditulis sebagai kunci sasaran (dilayani) atau
     * rincian {target, served, note, referred, destination, follow_up, visit: {rm, unit}}.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, int>  $programs
     * @param  array<string, int>  $regions
     * @param  array<string, int>  $networks
     * @param  array<string, int>  $units
     * @param  array<string, int>  $employees
     * @param  array<string, int>  $targets
     * @param  array<string, int>  $planLines
     */
    private function copyActivities(SimWorkspace $workspace, array $payload, array $programs, array $regions, array $networks, array $units, array $employees, array $targets, array $planLines): void
    {
        $today = CarbonImmutable::now()->startOfDay();

        foreach ($this->rows($payload, 'program_activities') as $row) {
            $heldOn = self::date((array) $row['date'], $today);
            $activity = SimProgramActivity::query()->create([
                'activity_number' => $this->numbers->puskesmasNumber($workspace, 'KGT'),
                'sim_program_id' => $programs[$row['program']],
                'sim_activity_plan_line_id' => isset($row['plan_line']) ? $planLines[$row['plan_line']] : null,
                'activity_kind' => $row['kind'],
                'setting' => $row['setting'],
                'held_on' => $heldOn->toDateString(),
                'sim_region_id' => isset($row['region']) ? $regions[$row['region']] : null,
                'sim_network_unit_id' => isset($row['network']) ? $networks[$row['network']] : null,
                'sim_service_unit_id' => isset($row['unit']) ? ($units[$row['unit']] ?? null) : null,
                'executor_employee_id' => isset($row['executor']) ? ($employees[$row['executor']] ?? null) : null,
                'result_summary' => $row['result'] ?? null,
                'follow_up' => $row['follow_up'] ?? null,
                'recorder_sim_role' => 'puskesmas_officer',
            ]);

            foreach ((array) ($row['participants'] ?? []) as $participant) {
                $spec = is_array($participant) ? $participant : ['target' => $participant];

                SimActivityParticipant::query()->create([
                    'sim_program_activity_id' => $activity->id,
                    'sim_program_target_id' => isset($spec['target']) ? $targets[$spec['target']] : null,
                    'participant_name' => $spec['name'] ?? null,
                    'served' => $spec['served'] ?? true,
                    'result_note' => $spec['note'] ?? null,
                    'referred' => $spec['referred'] ?? false,
                    'referral_destination' => $spec['destination'] ?? null,
                    'follow_up' => $spec['follow_up'] ?? null,
                    'sim_visit_id' => isset($spec['visit']) ? $this->visitId((array) $spec['visit'], $units, $heldOn) : null,
                ]);
            }
        }
    }

    /**
     * Kunjungan poli pasien pada tanggal kegiatan (peserta kegiatan dalam gedung yang berasal dari poli).
     *
     * @param  array<string, mixed>  $spec
     * @param  array<string, int>  $units
     */
    private function visitId(array $spec, array $units, CarbonImmutable $heldOn): ?int
    {
        $id = SimVisit::query()
            ->whereHas('patient', fn ($q) => $q->where('rm_number', (string) $spec['rm']))
            ->where('sim_service_unit_id', $units[(string) $spec['unit']] ?? 0)
            ->whereDate('registered_at', $heldOn->toDateString())
            ->value('id');

        return $id === null ? null : (int) $id;
    }

    /** Tahun rencana paket: tahun bulan kalender sebelum data dimuat. */
    public static function planYear(CarbonImmutable $today): int
    {
        return $today->startOfMonth()->subMonthNoOverflow()->year;
    }

    /**
     * Tanggal relatif paket: {months_ago, day} (hari ke-n bulan kalender itu, dibatasi akhir bulan),
     * {days_from_now} atau {days_ago}.
     *
     * @param  array<string, mixed>  $spec
     */
    public static function date(array $spec, CarbonImmutable $today): CarbonImmutable
    {
        if (isset($spec['months_ago'])) {
            $month = $today->startOfMonth()->subMonthsNoOverflow((int) $spec['months_ago']);

            return $month->setDay(min((int) ($spec['day'] ?? 1), $month->daysInMonth));
        }

        if (isset($spec['days_from_now'])) {
            return $today->addDays((int) $spec['days_from_now']);
        }

        return $today->subDays((int) ($spec['days_ago'] ?? 0));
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
