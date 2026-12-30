<?php

namespace App\Http\Controllers;

use App\Enums\LabActionSource;
use App\Enums\LabActionStatus;
use App\Lab\Quality\LabIndicatorBoard;
use App\Lab\Quality\LabSurveyResults;
use App\Models\AcademicTerm;
use App\Models\ControlledDocument;
use App\Models\LabActionPlan;
use App\Models\LabAudit;
use App\Models\LabSurvey;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Cetakan mutu lab (simpan sebagai PDF lewat peramban): indikator semester, daftar kendali dokumen,
 * RTL format Lampiran 4, audit kelayakan format Lampiran 1, rekap survei. Bukan data simulasi (tanpa label simulasi).
 */
class LabQualityPrintController extends Controller
{
    public function indicators(Request $request): View
    {
        Gate::authorize('manage-lab-quality');
        $term = AcademicTerm::query()->find((int) $request->query('semester')) ?? AcademicTerm::query()->active()->firstOrFail();

        return view('lab.quality.indicators-print', ['term' => $term, ...LabIndicatorBoard::for($term)]);
    }

    public function documents(): View
    {
        Gate::authorize('manage-lab-quality');

        return view('lab.quality.documents-print', [
            'documents' => ControlledDocument::query()->with('owner:id,name')->orderByDesc('is_required')->orderBy('code')->get(),
        ]);
    }

    public function actions(Request $request): View
    {
        Gate::authorize('manage-lab-quality');
        $status = (string) $request->query('status', 'aktif');
        $source = LabActionSource::tryFrom((string) $request->query('sumber'));

        return view('lab.quality.actions-print', [
            'plans' => LabActionPlan::query()->with('pic:id,name')
                ->when($status === 'aktif', fn ($q) => $q->where('status', '!=', LabActionStatus::Done->value))
                ->when($status === 'selesai', fn ($q) => $q->where('status', LabActionStatus::Done->value))
                ->when($source, fn ($q) => $q->where('source_type', $source->value))
                ->orderBy('number')->get(),
            'scope' => ($status === 'semua' ? 'Semua RTL' : ($status === 'selesai' ? 'RTL selesai' : 'RTL belum selesai')).($source ? ' · '.$source->label() : ''),
        ]);
    }

    public function audit(LabAudit $audit): View
    {
        Gate::authorize('manage-lab-quality');

        return view('lab.quality.audit-print', [
            'audit' => $audit->load(['items', 'term', 'finalizer:id,name']),
            'plans' => LabActionPlan::query()->with('pic:id,name')->fromSource(LabActionSource::AuditItem, $audit->items->modelKeys())->get()->keyBy('source_id'),
        ]);
    }

    public function survey(LabSurvey $survey): View
    {
        Gate::authorize('manage-lab-quality');

        return view('lab.quality.survey-print', ['survey' => $survey->load('term'), 'results' => LabSurveyResults::for($survey)]);
    }
}
