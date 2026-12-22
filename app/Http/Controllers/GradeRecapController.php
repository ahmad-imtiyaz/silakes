<?php

namespace App\Http\Controllers;

use App\Grading\GradeExporter;
use App\Grading\GradeRecap;
use App\Models\PracticumSession;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Unduhan dan versi cetak rekap nilai (dosen pengampu).
 */
class GradeRecapController
{
    public function export(PracticumSession $session, string $format): Response
    {
        Gate::authorize('manage', $session);
        $recap = GradeRecap::for($session);

        activity('app')->event('grades_exported')->causedBy(auth()->user())->performedOn($session)
            ->withProperties(['format' => $format])->log('Rekap nilai diunduh');

        return $format === 'csv' ? GradeExporter::csv($recap) : GradeExporter::xlsx($recap);
    }

    public function print(PracticumSession $session): View
    {
        Gate::authorize('manage', $session);

        return view('grading.print-recap', ['recap' => GradeRecap::for($session)]);
    }
}
