<?php

namespace App\Http\Controllers;

use App\Grading\ClassGradeExporter;
use App\Grading\ClassGradeRecap;
use App\Models\PracticumClass;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Unduhan dan versi cetak rekap kelas & CPMK (rancangan 17 bagian C): dosen pengampu dan Kepala Lab.
 */
class ClassGradeController extends Controller
{
    public function export(PracticumClass $practicumClass, string $format): Response
    {
        Gate::authorize('view', $practicumClass);
        $recap = ClassGradeRecap::for($practicumClass);

        activity('app')->event('class_grades_exported')->causedBy(auth()->user())->performedOn($practicumClass)
            ->withProperties(['format' => $format])->log('Rekap nilai kelas & CPMK diunduh');

        return $format === 'csv' ? ClassGradeExporter::csv($recap) : ClassGradeExporter::xlsx($recap);
    }

    public function print(PracticumClass $practicumClass): View
    {
        Gate::authorize('view', $practicumClass);

        return view('grading.print-class-recap', ['recap' => ClassGradeRecap::for($practicumClass)]);
    }
}
