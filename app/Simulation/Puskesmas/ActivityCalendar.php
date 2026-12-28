<?php

namespace App\Simulation\Puskesmas;

use App\Enums\ActivityPlanStatus;
use App\Enums\ActivityPlanType;
use App\Models\Simulation\SimActivityPlanLine;
use App\Models\Simulation\SimProgramActivity;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Kalender kegiatan (dokumen Bu Arum U-06: "RUK, RPK, dan kalender kegiatan"): baris RPK yang disetujui
 * dalam satu bulan beserta status realisasinya:
 * - terlaksana: ada kegiatan yang menunjuk baris itu;
 * - belum: tanggalnya belum lewat;
 * - terlewat: tanggalnya sudah lewat tanpa kegiatan (sama dengan pemeriksaan V-5 "jejaring belum melapor").
 */
final class ActivityCalendar
{
    public const DONE = 'done';

    public const UPCOMING = 'upcoming';

    public const MISSED = 'missed';

    /**
     * @param  list<int>|null  $regionIds  batasi ke desa tertentu
     * @return list<array{line: SimActivityPlanLine, activity: ?SimProgramActivity, status: string}>
     */
    public static function month(CarbonInterface $month, ?int $programId = null, ?array $regionIds = null): array
    {
        $start = CarbonImmutable::instance($month)->startOfMonth();
        $today = CarbonImmutable::today();

        $lines = SimActivityPlanLine::query()
            ->with(['plan.program', 'region', 'networkUnit', 'executor', 'rukLine'])
            ->whereHas('plan', fn ($q) => $q->where('type', ActivityPlanType::Rpk->value)->where('status', ActivityPlanStatus::Approved->value)
                ->when($programId !== null, fn ($q) => $q->where('sim_program_id', $programId)))
            ->whereDate('planned_on', '>=', $start->toDateString())
            ->whereDate('planned_on', '<=', $start->endOfMonth()->toDateString())
            ->when($regionIds !== null, fn ($q) => $q->whereIn('sim_region_id', $regionIds))
            ->orderBy('planned_on')->orderBy('position')
            ->get();

        $activities = SimProgramActivity::query()->whereIn('sim_activity_plan_line_id', $lines->modelKeys())->get()->keyBy('sim_activity_plan_line_id');

        return array_values($lines->map(function (SimActivityPlanLine $line) use ($activities, $today): array {
            $activity = $activities->get($line->id);

            return [
                'line' => $line,
                'activity' => $activity,
                'status' => match (true) {
                    $activity !== null => self::DONE,
                    $line->planned_on !== null && $line->planned_on->lt($today) => self::MISSED,
                    default => self::UPCOMING,
                },
            ];
        })->all());
    }

    public static function label(string $status): string
    {
        return match ($status) {
            self::DONE => 'Terlaksana',
            self::MISSED => 'Terlewat',
            default => 'Belum',
        };
    }

    public static function color(string $status): string
    {
        return match ($status) {
            self::DONE => 'success',
            self::MISSED => 'danger',
            default => 'gray',
        };
    }
}
