<?php

namespace App\Simulation\Hr;

use App\Enums\AttendanceStatus;
use App\Enums\PerformanceRating;
use App\Models\Simulation\SimEmployee;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Nilai penilaian kinerja (rancangan 19 E, ✅ Keputusan 3, bobot buatan sendiri):
 * - S Sasaran kerja 60%: rata-rata capaian sasaran, capaian = min(realisasi ÷ target, 1) × 100;
 * - H Kehadiran 20%: penugasan hadir tanpa catatan ÷ penugasan yang sudah selesai dan bukan cuti × 100;
 * - L Pelatihan 10%: min(jam pelatihan lulus ÷ target prorata, 1) × 100 (target 20 jam/tahun × hari ÷ 365,
 *   dibulatkan ke 0,5 jam);
 * - D Dokumen izin 10%: dokumen wajib yang terverifikasi & berlaku pada akhir periode ÷ dokumen wajib × 100.
 *
 * Komponen tanpa data tidak dihitung dan bobotnya dibagi ulang proporsional (pola evaluasi pemasok).
 * Nilai = Σ skor × bobot efektif (2 desimal); predikat dari ambang paket.
 */
class PerformanceCalculator
{
    /** Keadaan presensi yang dihitung sebagai penugasan selesai (bukan cuti, bukan belum berlangsung). */
    private const COUNTED = [AttendanceStatus::OnTime, AttendanceStatus::Late, AttendanceStatus::EarlyLeave, AttendanceStatus::Incomplete, AttendanceStatus::Absent];

    public function __construct(
        private AttendanceBook $attendance,
        private TrainingHours $hours,
        private EmployeeDocuments $documents,
    ) {}

    /**
     * @param  iterable<array{target: float|int|string|null, actual: float|int|string|null}>  $goals
     * @return array{components: list<array{code: string, label: string, weight: float, score: ?float, effective_weight: ?float, detail: string, data: array<string, mixed>}>, score: ?float, rating: ?PerformanceRating}
     */
    public function calculate(SimEmployee $employee, CarbonInterface $start, CarbonInterface $end, iterable $goals, HrSettings $hr, HrDevelopmentSettings $settings, ?CarbonInterface $now = null): array
    {
        $start = CarbonImmutable::parse($start->format('Y-m-d'));
        $end = CarbonImmutable::parse($end->format('Y-m-d'));
        $now = CarbonImmutable::parse(($now ?? now())->toDateTimeString());
        $weights = $settings->performanceWeights;

        $components = [
            $this->goals($goals, $weights['S']),
            $this->attendance($employee, $start, $end, $hr, $now, $weights['H']),
            $this->training($employee, $start, $end, $settings, $weights['L']),
            $this->documentsScore($employee, $end, $hr, $weights['D']),
        ];

        $counted = array_sum(array_map(fn (array $c) => $c['score'] !== null ? $c['weight'] : 0.0, $components));
        $score = null;

        if ($counted > 0) {
            $total = 0.0;
            foreach ($components as $index => $component) {
                if ($component['score'] === null) {
                    continue;
                }

                $effective = $component['weight'] / $counted * 100;
                $components[$index]['effective_weight'] = round($effective, 2);
                $total += $component['score'] * $effective / 100;
            }
            $score = round($total, 2);
        }

        return [
            'components' => $components,
            'score' => $score,
            'rating' => $score !== null ? PerformanceRating::fromScore($score, $settings->ratingThresholds) : null,
        ];
    }

    /**
     * @param  iterable<array{target: float|int|string|null, actual: float|int|string|null}>  $goals
     * @return array{code: string, label: string, weight: float, score: ?float, effective_weight: ?float, detail: string, data: array<string, mixed>}
     */
    private function goals(iterable $goals, float $weight): array
    {
        $achievements = [];
        $count = 0;

        foreach ($goals as $goal) {
            $count++;
            $target = is_numeric($goal['target'] ?? null) ? (float) $goal['target'] : 0.0;
            $actual = is_numeric($goal['actual'] ?? null) ? (float) $goal['actual'] : null;

            if ($actual !== null && $target > 0) {
                $achievements[] = min($actual / $target, 1.0) * 100;
            }
        }

        $score = $achievements === [] ? null : round(array_sum($achievements) / count($achievements), 2);

        return $this->component('S', 'Sasaran kerja', $weight, $score,
            $score === null ? 'Realisasi sasaran belum diisi.' : 'Rata-rata capaian '.count($achievements).' sasaran (capaian = realisasi ÷ target, paling tinggi 100).',
            ['goals' => $count, 'filled' => count($achievements)]);
    }

    /**
     * @return array{code: string, label: string, weight: float, score: ?float, effective_weight: ?float, detail: string, data: array<string, mixed>}
     */
    private function attendance(SimEmployee $employee, CarbonImmutable $start, CarbonImmutable $end, HrSettings $hr, CarbonImmutable $now, float $weight): array
    {
        $counts = ['on_time' => 0, 'late' => 0, 'early_leave' => 0, 'incomplete' => 0, 'absent' => 0];

        foreach ($this->attendance->rows($start, $end, $hr, null, $employee->id, $now) as $row) {
            if ($row->shift === null || ! in_array($row->status, self::COUNTED, true) || $row->shift->window()[1]->gt($now)) {
                continue;
            }

            $counts[$row->status->value]++;
        }

        $total = array_sum($counts);
        $score = $total > 0 ? round($counts['on_time'] / $total * 100, 2) : null;

        return $this->component('H', 'Kehadiran sesuai jadwal', $weight, $score,
            $total === 0
                ? 'Tidak ada penugasan jadwal yang sudah selesai dalam periode (komponen tidak dihitung).'
                : "{$counts['on_time']} dari {$total} penugasan hadir tanpa catatan (terlambat {$counts['late']}, pulang cepat {$counts['early_leave']}, presensi tidak lengkap {$counts['incomplete']}, tidak hadir {$counts['absent']}).",
            ['total' => $total] + $counts);
    }

    /**
     * @return array{code: string, label: string, weight: float, score: ?float, effective_weight: ?float, detail: string, data: array<string, mixed>}
     */
    private function training(SimEmployee $employee, CarbonImmutable $start, CarbonImmutable $end, HrDevelopmentSettings $settings, float $weight): array
    {
        $hours = (float) ($this->hours->byEmployee($start, $end)[$employee->id] ?? 0.0);
        $target = TrainingHours::proratedTarget($settings->trainingHoursTarget, $start, $end);
        $score = $target > 0 ? round(min($hours / $target, 1.0) * 100, 2) : null;

        return $this->component('L', 'Jam pelatihan', $weight, $score,
            $score === null
                ? 'Target jam pelatihan tidak ditetapkan (komponen tidak dihitung).'
                : angka($hours, 1).' jam pelatihan lulus dari target prorata '.angka($target, 1).' jam.',
            ['hours' => $hours, 'target' => $target]);
    }

    /**
     * @return array{code: string, label: string, weight: float, score: ?float, effective_weight: ?float, detail: string, data: array<string, mixed>}
     */
    private function documentsScore(SimEmployee $employee, CarbonImmutable $end, HrSettings $hr, float $weight): array
    {
        $required = $hr->requiredDocuments($employee->profession, $employee->employment_type);
        $valid = array_values(array_filter($required, fn ($type) => $this->documents->hasValid($employee, $type, $end)));
        $score = $required === [] ? null : round(count($valid) / count($required) * 100, 2);
        $missing = array_values(array_filter($required, fn ($type) => ! in_array($type, $valid, true)));

        return $this->component('D', 'Dokumen izin', $weight, $score,
            $score === null
                ? 'Tidak ada dokumen wajib untuk profesi ini (komponen tidak dihitung).'
                : count($valid).' dari '.count($required).' dokumen wajib terverifikasi dan berlaku pada '.$end->translatedFormat('d M Y')
                    .($missing === [] ? '.' : ' (kurang: '.implode(', ', array_map(fn ($type) => $type->label(), $missing)).').'),
            ['required' => count($required), 'valid' => count($valid)]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{code: string, label: string, weight: float, score: ?float, effective_weight: ?float, detail: string, data: array<string, mixed>}
     */
    private function component(string $code, string $label, float $weight, ?float $score, string $detail, array $data): array
    {
        return ['code' => $code, 'label' => $label, 'weight' => $weight, 'score' => $score, 'effective_weight' => null, 'detail' => $detail, 'data' => $data];
    }
}
