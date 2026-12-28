<?php

namespace App\Simulation\Puskesmas;

use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Models\Simulation\SimProgramActivity;
use App\Models\Simulation\SimProgramEvaluation;
use App\Models\Simulation\SimReport;
use Illuminate\Database\Eloquent\Model;

/**
 * Panel "Telusuri" di detail kegiatan (uji penerimaan U-06: "Satu kegiatan dapat ditelusuri dari rencana
 * hingga laporan"): baris RUK → baris RPK (tanggal) → kegiatan KGT- → laporan bulanan final yang memuat
 * bulan & program itu → lembar evaluasi bulan itu.
 */
final class ActivityTrace
{
    /**
     * @return list<array{key: string, title: string, number: ?string, detail: string, status: ?string, found: bool, model: ?Model}>
     */
    public static function for(SimProgramActivity $activity): array
    {
        $activity->loadMissing(['program.indicators', 'planLine.plan', 'planLine.rukLine.plan', 'region', 'networkUnit', 'serviceUnit']);
        $rpkLine = $activity->planLine;
        $rukLine = $rpkLine?->rukLine;
        $indicatorIds = $activity->program->indicators->modelKeys();
        $held = $activity->held_on;

        $reports = SimReport::query()
            ->where('type', ReportType::ProgramCoverage->value)
            ->where('status', ReportStatus::Final->value)
            ->whereDate('period_start', '<=', $held->toDateString())
            ->whereDate('period_end', '>=', $held->toDateString())
            ->orderBy('id')
            ->get()
            ->filter(fn (SimReport $report) => in_array((int) ($report->filters['indicator'] ?? 0), $indicatorIds, true)
                && (empty($report->filters['region']) || (int) $report->filters['region'] === $activity->sim_region_id))
            ->values();

        $evaluation = SimProgramEvaluation::query()
            ->whereIn('sim_program_indicator_id', $indicatorIds)
            ->whereDate('period_start', $held->startOfMonth()->toDateString())
            ->orderByDesc('id')
            ->first();

        $months = $rukLine->planned_months ?? [];

        return [
            [
                'key' => 'ruk',
                'title' => 'Rencana Usulan Kegiatan (RUK)',
                'number' => $rukLine?->plan->plan_number,
                'detail' => $rukLine !== null
                    ? "{$rukLine->name} · bulan ".implode(', ', array_map(fn (int $m) => now()->setDate(2000, $m, 1)->translatedFormat('M'), $months))
                    : ($rpkLine !== null ? 'Baris RPK ini tambahan di luar RUK' : 'Kegiatan di luar rencana'),
                'status' => $rukLine?->plan->status->label(),
                'found' => $rukLine !== null,
                'model' => $rukLine?->plan,
            ],
            [
                'key' => 'rpk',
                'title' => 'Rencana Pelaksanaan Kegiatan (RPK)',
                'number' => $rpkLine?->plan->plan_number,
                'detail' => $rpkLine !== null ? "{$rpkLine->name} · jadwal ".($rpkLine->planned_on?->translatedFormat('d M Y') ?? '–') : 'Kegiatan di luar rencana (tidak menunjuk baris RPK)',
                'status' => $rpkLine?->plan->status->label(),
                'found' => $rpkLine !== null,
                'model' => $rpkLine?->plan,
            ],
            [
                'key' => 'activity',
                'title' => 'Kegiatan',
                'number' => $activity->activity_number,
                'detail' => $activity->program->activityKindName($activity->activity_kind).' · '.$held->translatedFormat('d M Y').' · '
                    .($activity->networkUnit->name ?? $activity->serviceUnit->name ?? $activity->region->name ?? '–'),
                'status' => $activity->setting->label(),
                'found' => true,
                'model' => $activity,
            ],
            [
                'key' => 'report',
                'title' => 'Laporan bulanan final',
                'number' => $reports->isNotEmpty() ? $reports->pluck('title')->implode('; ') : null,
                'detail' => $reports->isNotEmpty()
                    ? 'Difinalkan '.$reports->first()->finalized_at?->translatedFormat('d M Y H:i').($reports->count() > 1 ? ' (+'.($reports->count() - 1).' laporan lain)' : '')
                    : 'Belum ada laporan bulanan final untuk bulan & program ini',
                'status' => $reports->isNotEmpty() ? 'Final' : null,
                'found' => $reports->isNotEmpty(),
                'model' => $reports->first(),
            ],
            [
                'key' => 'evaluation',
                'title' => 'Lembar evaluasi',
                'number' => $evaluation?->evaluation_number,
                'detail' => $evaluation !== null ? "{$evaluation->periodLabel()} · {$evaluation->followUps()->count()} RTL" : 'Belum ada lembar evaluasi untuk bulan ini',
                'status' => $evaluation?->status->label(),
                'found' => $evaluation !== null,
                'model' => $evaluation,
            ],
        ];
    }
}
