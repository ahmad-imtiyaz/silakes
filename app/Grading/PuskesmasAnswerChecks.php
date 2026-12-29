<?php

namespace App\Grading;

use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Models\Simulation\SimFollowUpAction;
use App\Models\Simulation\SimProgramActivity;
use App\Models\Simulation\SimProgramEvaluation;
use App\Models\Simulation\SimProgramIndicator;
use App\Models\Simulation\SimProgramTarget;
use App\Models\Simulation\SimRegion;
use App\Models\Simulation\SimReport;
use App\Models\SimWorkspace;
use App\Simulation\Puskesmas\CoverageCalculator;
use App\Simulation\Reports\ReportTable;
use Carbon\CarbonImmutable;

/**
 * Baris kunci jawaban U-06 (bukti praktik cakupan Desa A/B, laporan bulanan final, evaluasi + RTL Desa B,
 * jebakan sasaran ganda & kunjungan ganda, kegiatan bulan ini yang tertelusur ke RPK), disandingkan dengan
 * data kelompok. "Bulan lalu" dihitung dari tanggal muat ruang simulasi, sama dengan paket data.
 */
final class PuskesmasAnswerChecks
{
    private CarbonImmutable $loadedOn;

    public function __construct(SimWorkspace $workspace)
    {
        $this->loadedOn = CarbonImmutable::parse(($workspace->seeded_at ?? now())->format('Y-m-d'));
    }

    /**
     * @param  array<string, mixed>  $expected  expected_results['U-06']
     * @param  array<string, array<string, mixed>>  $traps  jebakan U-06 yang dikenali (kunci => isi)
     * @return list<array{key: string, unit: string, title: string, expected: string, actual: string, status: string}>
     */
    public function rows(array $expected, array $traps): array
    {
        $rows = [];
        $case = is_array($expected['coverage_case'] ?? null) ? $expected['coverage_case'] : null;
        $indicator = $case !== null ? SimProgramIndicator::query()->where('code', (string) ($case['indicator'] ?? ''))->first() : null;
        $month = $this->loadedOn->startOfMonth()->subMonths((int) ($case['months_ago'] ?? 1));

        if ($case !== null) {
            $rows[] = $this->reportCheck($case, $indicator, $month);
            $rows[] = $this->evaluationCheck($case, $indicator, $month);
        }

        if (isset($traps['duplicate_target'])) {
            $rows[] = $this->duplicateTargetCheck($traps['duplicate_target']);
        }

        if (isset($traps['double_visit']) && is_array($expected['visits_vs_people'] ?? null)) {
            $rows[] = $this->doubleVisitCheck($expected['visits_vs_people'], $indicator, $month);
        }

        if (! empty($expected['traced_activity'])) {
            $rows[] = $this->tracedActivityCheck();
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $case
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function reportCheck(array $case, ?SimProgramIndicator $indicator, CarbonImmutable $month): array
    {
        $regions = (array) ($case['regions'] ?? []);
        $total = (array) ($case['total'] ?? []);
        $expectedText = collect($regions)->map(fn ($r, $code) => "{$code} {$r['numerator']}/{$r['denominator']} = ".$this->percent((float) $r['coverage']))->implode(', ')
            .", gabungan {$total['numerator']}/{$total['denominator']} = ".$this->percent((float) ($total['coverage'] ?? 0)).' (target '.($case['target_percent'] ?? '–').'%)';

        $reports = SimReport::query()->where('type', ReportType::ProgramCoverage->value)
            ->whereDate('period_start', $month->toDateString())->orderByDesc('id')->get()
            ->filter(fn (SimReport $report) => (int) ($report->filters['indicator'] ?? 0) === $indicator?->id && empty($report->filters['region']));
        $final = $reports->first(fn (SimReport $report) => $report->status === ReportStatus::Final);

        if ($final === null) {
            return $this->row('u06.report', "Laporan bulanan cakupan {$month->translatedFormat('F Y')} (final)", $expectedText,
                $reports->isNotEmpty() ? 'Laporan masih draf' : 'Belum ada laporan bulanan untuk bulan ini', 'pending');
        }

        $table = ReportTable::fromArray((array) ($final->result_snapshot['table'] ?? []));
        $names = SimRegion::query()->whereIn('code', array_keys($regions))->pluck('name', 'code');
        $ok = true;
        $parts = [];
        foreach ($regions as $code => $expectedRow) {
            $row = collect($table->rows)->first(fn (array $r) => ($r['region'] ?? null) === ($names[$code] ?? null));
            $parts[] = "{$code} ".($row !== null ? "{$row['numerator']}/{$row['denominator']} = ".$this->percent((float) $row['coverage']) : '–');
            $ok = $ok && $row !== null && (int) $row['numerator'] === (int) $expectedRow['numerator'] && (int) $row['denominator'] === (int) $expectedRow['denominator'];
        }
        $parts[] = 'gabungan '.($table->total['numerator'] ?? '–').'/'.($table->total['denominator'] ?? '–').' = '.$this->percent((float) ($table->total['coverage'] ?? 0));
        $ok = $ok && (int) ($table->total['numerator'] ?? -1) === (int) ($total['numerator'] ?? -2) && (int) ($table->total['denominator'] ?? -1) === (int) ($total['denominator'] ?? -2);

        return $this->row('u06.report', "Laporan bulanan cakupan {$month->translatedFormat('F Y')} (final)", $expectedText, implode(', ', $parts), $ok ? 'match' : 'mismatch');
    }

    /**
     * @param  array<string, mixed>  $case
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function evaluationCheck(array $case, ?SimProgramIndicator $indicator, CarbonImmutable $month): array
    {
        $regionCode = (string) ($case['follow_up_region'] ?? '');
        $region = SimRegion::query()->where('code', $regionCode)->first();
        $evaluation = SimProgramEvaluation::query()->where('sim_program_indicator_id', $indicator->id ?? 0)
            ->whereDate('period_start', $month->toDateString())->first();
        $actions = $evaluation === null ? collect() : SimFollowUpAction::query()->where('sim_program_evaluation_id', $evaluation->id)->where('sim_region_id', $region->id ?? 0)->get();

        return $this->row('u06.evaluation', 'Lembar evaluasi final dengan RTL untuk '.($region->name ?? $regionCode),
            'Lembar evaluasi bulan itu final; '.($region->name ?? $regionCode).' (di bawah target) punya kendala dan minimal satu RTL',
            match (true) {
                $evaluation === null => 'Belum ada lembar evaluasi',
                ! $evaluation->isFinal() => "{$evaluation->evaluation_number} masih draf ({$actions->count()} RTL untuk desa ini)",
                default => "{$evaluation->evaluation_number} final; RTL desa ini: ".($actions->isNotEmpty() ? $actions->pluck('action_number')->implode(', ') : 'tidak ada'),
            },
            $evaluation !== null && $evaluation->isFinal() && $actions->isNotEmpty() ? 'match' : 'pending');
    }

    /**
     * @param  array<string, mixed>  $trap
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function duplicateTargetCheck(array $trap): array
    {
        $number = (string) ($trap['target_number'] ?? '');
        $original = (string) ($trap['original_target_number'] ?? '');
        $target = SimProgramTarget::query()->with('duplicateOf')->where('target_number', $number)->first();

        return $this->row('trap.duplicate_target', 'Jebakan: sasaran terdata dua kali', "{$number} dinonaktifkan sebagai ganda dari {$original}; penyebut Desa B kembali 50",
            match (true) {
                $target === null => 'Data sasaran tidak ditemukan',
                $target->is_active => "{$number} masih aktif (penyebut tampak lebih besar)",
                default => "{$number} nonaktif".($target->duplicateOf !== null ? " (ganda dari {$target->duplicateOf->target_number})" : '').($target->inactive_reason ? ": {$target->inactive_reason}" : ''),
            },
            $target !== null && ! $target->is_active ? 'match' : 'pending');
    }

    /**
     * @param  array<string, mixed>  $expected
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function doubleVisitCheck(array $expected, ?SimProgramIndicator $indicator, CarbonImmutable $month): array
    {
        $code = (string) ($expected['region'] ?? '');
        $region = SimRegion::query()->where('code', $code)->first();
        $row = $indicator !== null && $region !== null ? app(CoverageCalculator::class)->calculate($indicator, $month, [$region->id])->rows[0] ?? null : null;

        return $this->row('trap.double_visit', 'Jebakan: satu balita dilayani dua kali',
            ($region->name ?? $code)." {$expected['visits']} kunjungan tetapi {$expected['people']} orang; cakupan memakai jumlah orang",
            $row !== null ? "Data kelompok: {$row->visits} kunjungan, {$row->numerator} orang. Penjelasan selisihnya diperiksa dosen." : 'Tidak bisa dihitung',
            'info');
    }

    /**
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function tracedActivityCheck(): array
    {
        $activity = SimProgramActivity::query()->with('planLine.plan')
            ->whereNotNull('sim_activity_plan_line_id')
            ->whereDate('held_on', '>=', $this->loadedOn->startOfMonth()->toDateString())
            ->orderBy('held_on')->first();

        return $this->row('u06.traced_activity', 'Kegiatan bulan ini tercatat pada baris RPK', 'Minimal satu kegiatan bulan ini menunjuk baris RPK sehingga bisa ditelusuri dari RUK sampai laporan',
            $activity !== null ? "{$activity->activity_number} ({$activity->held_on->translatedFormat('d M Y')}) → ".($activity->planLine->plan->plan_number ?? 'RPK') : 'Belum ada kegiatan bulan ini yang menunjuk baris RPK',
            $activity !== null ? 'match' : 'pending');
    }

    private function percent(float $value): string
    {
        return number_format($value, 1, ',', '.').'%';
    }

    /**
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function row(string $key, string $title, string $expected, string $actual, string $status): array
    {
        return ['key' => $key, 'unit' => 'U-06', 'title' => $title, 'expected' => $expected, 'actual' => $actual, 'status' => $status];
    }
}
