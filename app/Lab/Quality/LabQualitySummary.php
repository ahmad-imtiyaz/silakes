<?php

namespace App\Lab\Quality;

use App\Enums\LabActionStatus;
use App\Enums\LabSurveyStatus;
use App\Enums\MeasurementOutcome;
use App\Models\AcademicTerm;
use App\Models\ControlledDocument;
use App\Models\LabActionPlan;
use App\Models\LabSurvey;

/**
 * Ringkasan mutu lab untuk kartu beranda Kepala Lab: capaian 7 indikator semester aktif, RTL, dokumen, survei.
 */
final class LabQualitySummary
{
    /**
     * @return array{term: AcademicTerm|null, achieved: int, not_achieved: int, indicators: int, open_actions: int, awaiting: int, overdue: int, no_pic: int, review_due: int, survey_open: int}
     */
    public static function get(): array
    {
        $term = AcademicTerm::query()->active()->first();
        $rows = $term ? LabIndicatorBoard::for($term)['rows'] : collect();
        $plans = LabActionPlan::query()->where('status', '!=', LabActionStatus::Done->value)->get(['id', 'status', 'pic_id', 'due_on']);
        $documents = ControlledDocument::query()->get();

        return [
            'term' => $term,
            'indicators' => $rows->count(),
            'achieved' => $rows->filter(fn (array $r) => $r['result']->outcome === MeasurementOutcome::Achieved)->count(),
            'not_achieved' => $rows->filter(fn (array $r) => $r['result']->outcome === MeasurementOutcome::NotAchieved)->count(),
            'open_actions' => $plans->where('status', LabActionStatus::Open)->count(),
            'awaiting' => $plans->where('status', LabActionStatus::AwaitingVerification)->count(),
            'overdue' => $plans->filter(fn (LabActionPlan $p) => $p->isOverdue())->count(),
            'no_pic' => $plans->filter(fn (LabActionPlan $p) => ! $p->hasPicAndTarget())->count(),
            'review_due' => $documents->filter(fn (ControlledDocument $d) => $d->is_required && ! in_array($d->stateOn()->value, ['active', 'withdrawn'], true))->count(),
            'survey_open' => LabSurvey::query()->where('status', LabSurveyStatus::Open->value)->count(),
        ];
    }
}
