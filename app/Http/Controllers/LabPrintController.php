<?php

namespace App\Http\Controllers;

use App\Lab\ActivityReport;
use App\Lab\ReportPeriod;
use App\Models\LogbookEntry;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Versi cetak (simpan sebagai PDF lewat peramban) untuk logbook Lampiran 3 dan laporan kegiatan lab.
 */
class LabPrintController extends Controller
{
    public function logbook(Request $request): View
    {
        Gate::authorize('viewAny', LogbookEntry::class);

        $month = (string) $request->query('bulan', '');
        $start = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) === 1
            ? CarbonImmutable::createFromFormat('Y-m-d', $month.'-01')->startOfMonth()
            : CarbonImmutable::now()->startOfMonth();
        $lecturerOnly = str_starts_with((string) $request->route()?->getName(), 'lecturer.');

        return view('lab.logbook-print', [
            'start' => $start,
            'entries' => LogbookEntry::query()->with(['room:id,name', 'pic:id,name', 'signer:id,name'])
                ->whereBetween('started_at', [$start, $start->endOfMonth()])
                ->when($lecturerOnly, fn ($q) => $q->where('pic_id', $request->user()?->id))
                ->orderBy('started_at')->get(),
        ]);
    }

    public function report(Request $request): View
    {
        Gate::authorize('view-lab-report');

        [$from, $to] = ReportPeriod::resolve((string) $request->query('periode', 'bulan'), (string) $request->query('bulan', ''));

        return view('lab.activity-report-print', ['report' => ActivityReport::for($from, $to)]);
    }
}
