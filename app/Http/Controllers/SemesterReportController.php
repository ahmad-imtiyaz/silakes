<?php

namespace App\Http\Controllers;

use App\Grading\SemesterReport;
use App\Grading\SemesterReportExporter;
use App\Models\AcademicTerm;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Unduhan dan versi cetak laporan semester untuk Prodi/Fakultas (rancangan 17 bagian D): Kepala Lab.
 */
class SemesterReportController extends Controller
{
    public function export(Request $request): Response
    {
        Gate::authorize('view-semester-report');
        $term = self::term($request);

        activity('app')->event('semester_report_exported')->causedBy(auth()->user())->performedOn($term)
            ->log('Laporan semester '.$term->name.' diunduh');

        return SemesterReportExporter::xlsx(SemesterReport::for($term));
    }

    public function print(Request $request): View
    {
        Gate::authorize('view-semester-report');

        return view('grading.print-semester-report', ['report' => SemesterReport::for(self::term($request))]);
    }

    /**
     * Semester dari parameter `?semester=`; bawaan semester aktif, lalu semester terbaru.
     */
    public static function term(Request $request): AcademicTerm
    {
        $id = $request->query('semester');

        return ($id !== null ? AcademicTerm::query()->find($id) : null)
            ?? AcademicTerm::query()->active()->first()
            ?? AcademicTerm::query()->latest('starts_on')->firstOrFail();
    }
}
