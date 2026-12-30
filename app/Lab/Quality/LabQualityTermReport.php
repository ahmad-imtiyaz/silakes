<?php

namespace App\Lab\Quality;

use App\Enums\ControlledDocumentState;
use App\Enums\LabActionStatus;
use App\Models\AcademicTerm;
use App\Models\ControlledDocument;
use App\Models\LabActionPlan;
use App\Models\LabAudit;
use App\Models\LabIndicator;
use App\Models\LabIndicatorSnapshot;
use App\Models\LabSurvey;
use Illuminate\Support\Collection;

/**
 * Bagian F laporan semester (deck hal. 15, Panduan Bab 9.2 butir 5: laporan mutu disampaikan tiap semester):
 * indikator Bab 9.1, audit kelayakan, RTL, survei kepuasan, dan dokumen wajib pada satu semester.
 */
final class LabQualityTermReport
{
    /**
     * @return array{rows: Collection<int, array{indicator: LabIndicator, result: LabIndicatorResult}>, snapshot: LabIndicatorSnapshot|null, audits: list<array{number: string, audited_on: string, status: string, percent: float|null, nonconforming: int}>, actions: array{total: int, done: int, awaiting: int, open: int, overdue: int}, surveys: list<array{title: string, status: string, responses: int, average: float|null}>, documents: array{active: int, required: int}}
     */
    public static function for(AcademicTerm $term): array
    {
        $board = LabIndicatorBoard::for($term);
        $plans = LabActionPlan::query()->where('academic_term_id', $term->id)->get(['id', 'status', 'pic_id', 'due_on']);
        $required = ControlledDocument::query()->where('is_required', true)->get();

        return [
            'rows' => $board['rows'],
            'snapshot' => $board['snapshot'],
            'audits' => LabAudit::query()->with('items:id,lab_audit_id,aspect,status')->where('academic_term_id', $term->id)->orderBy('audited_on')->get()
                ->map(fn (LabAudit $a) => [
                    'number' => $a->number, 'audited_on' => $a->audited_on->translatedFormat('d M Y'), 'status' => $a->status->label(),
                    'percent' => $a->tally()['percent'], 'nonconforming' => $a->tally()['nonconforming'],
                ])->all(),
            'actions' => [
                'total' => $plans->count(),
                'done' => $plans->where('status', LabActionStatus::Done)->count(),
                'awaiting' => $plans->where('status', LabActionStatus::AwaitingVerification)->count(),
                'open' => $plans->where('status', LabActionStatus::Open)->count(),
                'overdue' => $plans->filter(fn (LabActionPlan $p) => $p->isOverdue())->count(),
            ],
            'surveys' => LabSurvey::query()->with('responses')->where('academic_term_id', $term->id)->orderBy('id')->get()
                ->map(function (LabSurvey $s) {
                    $results = LabSurveyResults::for($s);

                    return ['title' => $s->title, 'status' => $s->status->label(), 'responses' => $results['responses'], 'average' => $results['average']];
                })->all(),
            'documents' => [
                'active' => $required->filter(fn (ControlledDocument $d) => $d->stateOn() === ControlledDocumentState::Active)->count(),
                'required' => $required->count(),
            ],
        ];
    }
}
