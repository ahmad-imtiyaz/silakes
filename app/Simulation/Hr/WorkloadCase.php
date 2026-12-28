<?php

namespace App\Simulation\Hr;

use App\Models\Simulation\SimServiceUnit;
use App\Models\SimWorkspace;

/**
 * Kasus latihan analisis beban kerja dari paket data (payload `workload_case`), dengan unit yang sudah
 * dicocokkan ke data workspace. Tahunnya = tahun saat data workspace dimuat.
 */
final readonly class WorkloadCase
{
    /**
     * @param  array{working_days: int, annual_leave_days: int, holiday_days: int, training_days: int, other_absence_days: int, effective_hours_per_day: float}  $assumptions
     * @param  list<array{kind: string, name: string, volume: float, output_unit: ?string, minutes_per_unit: float}>  $activities
     */
    public function __construct(
        public ?SimServiceUnit $unit,
        public string $profession,
        public int $year,
        public array $assumptions,
        public array $activities,
        public string $note,
    ) {}

    public static function for(SimWorkspace $workspace): ?self
    {
        $case = $workspace->datasetPayload()['workload_case'] ?? null;

        if (! is_array($case)) {
            return null;
        }

        $assumptions = (array) ($case['assumptions'] ?? []);
        $activities = [];
        foreach ((array) ($case['activities'] ?? []) as $row) {
            $activities[] = [
                'kind' => (string) ($row['kind'] ?? 'main'),
                'name' => (string) ($row['name'] ?? ''),
                'volume' => (float) ($row['volume'] ?? 0),
                'output_unit' => isset($row['output_unit']) ? (string) $row['output_unit'] : null,
                'minutes_per_unit' => (float) ($row['minutes_per_unit'] ?? 0),
            ];
        }

        return new self(
            SimServiceUnit::query()->where('code', (string) ($case['unit'] ?? ''))->first(),
            (string) ($case['profession'] ?? ''),
            (int) ($workspace->seeded_at ?? now())->year,
            [
                'working_days' => (int) ($assumptions['working_days'] ?? 0),
                'annual_leave_days' => (int) ($assumptions['annual_leave_days'] ?? 0),
                'holiday_days' => (int) ($assumptions['holiday_days'] ?? 0),
                'training_days' => (int) ($assumptions['training_days'] ?? 0),
                'other_absence_days' => (int) ($assumptions['other_absence_days'] ?? 0),
                'effective_hours_per_day' => (float) ($assumptions['effective_hours_per_day'] ?? 0),
            ],
            $activities,
            (string) ($case['note'] ?? ''),
        );
    }

    /**
     * Isian formulir lembar ABK persis seperti kasus (tombol "Susun dari kasus latihan").
     *
     * @return array<string, mixed>
     */
    public function formData(): array
    {
        return [
            'sim_service_unit_id' => (string) ($this->unit->id ?? ''),
            'profession' => $this->profession,
            'year' => (string) $this->year,
            ...array_map(fn (int|float $value) => (string) $value, $this->assumptions),
            'activities' => array_map(fn (array $row) => [
                'kind' => $row['kind'],
                'name' => $row['name'],
                'volume' => (string) $row['volume'],
                'output_unit' => (string) $row['output_unit'],
                'minutes_per_unit' => (string) $row['minutes_per_unit'],
            ], $this->activities),
            'notes' => $this->note,
        ];
    }
}
