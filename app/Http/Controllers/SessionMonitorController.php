<?php

namespace App\Http\Controllers;

use App\Models\PracticumSession;
use App\Practicum\SessionMonitor;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

/**
 * Cetak daftar hadir & catatan observasi sesi praktikum (bukti pelaksanaan, Panduan Bab VI 6.2).
 */
class SessionMonitorController extends Controller
{
    public function print(PracticumSession $session): View
    {
        Gate::authorize('manage', $session);

        $monitor = new SessionMonitor($session->loadMissing(['scenario', 'practicumClass.course', 'practicumClass.lecturer', 'room']));

        return view('lecturer.session-attendance-print', [
            'session' => $session,
            'rows' => $monitor->attendanceRows(),
            'observations' => $monitor->observations()->sortBy('id')->values(),
        ]);
    }
}
