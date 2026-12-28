<?php

namespace App\Http\Controllers;

use App\Enums\SimRole;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimNetworkUnit;
use App\Models\Simulation\SimProgram;
use App\Models\Simulation\SimRegion;
use App\Models\Simulation\SimServiceUnit;
use App\Models\SimWorkspace;
use App\Simulation\Puskesmas\ActivityRegister;
use App\Simulation\Puskesmas\PuskesmasAccess;
use App\Simulation\Puskesmas\PuskesmasSettings;
use App\Simulation\Puskesmas\TargetRegister;
use App\Simulation\Puskesmas\TargetTable;
use App\Simulation\Puskesmas\VisitRegister;
use App\Simulation\WorkspaceEntry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Dokumen cetak U-06: profil wilayah & tabel sasaran, register kunjungan & rujukan, profil program & kamus
 * indikator, register sasaran, register kegiatan. Semua memuat label DATA SIMULASI.
 */
class SimPuskesmasController
{
    public function profile(Request $request, SimWorkspace $workspace): View
    {
        $facility = $this->enter($request, $workspace);
        $year = (int) $request->query('tahun', '');
        $year = $year >= 2000 && $year <= 2100 ? $year : (int) now()->year;
        $profile = (array) $facility->profile;

        return view('simulation.print.puskesmas-profile', [
            'facility' => $facility,
            'profile' => $profile,
            'head' => SimEmployee::query()->where('employee_number', (string) ($profile['head_employee'] ?? ''))->first(),
            'regions' => SimRegion::query()->with(['networkUnits' => fn ($q) => $q->orderBy('code')])->orderBy('code')->get(),
            'serviceUnits' => SimServiceUnit::query()->orderBy('code')->get(),
            'table' => TargetTable::for($workspace, $year),
        ]);
    }

    public function services(Request $request, SimWorkspace $workspace): View
    {
        $facility = $this->enter($request, $workspace, services: true);
        [$from, $to] = VisitRegister::period((string) $request->query('mulai', ''), (string) $request->query('sampai', ''));
        $unit = (string) $request->query('poli', '');
        $examiner = (string) $request->query('petugas', '');
        $referrals = $request->query('tab') === 'rujukan';
        $visits = $referrals ? collect() : VisitRegister::visits($from, $to, $unit, $examiner, (string) $request->query('status', ''))->get();

        return view('simulation.print.puskesmas-services', [
            'facility' => $facility,
            'referralsOnly' => $referrals,
            'visits' => $visits,
            'referrals' => VisitRegister::referrals($from, $to, $unit, $examiner)->get(),
            'targets' => VisitRegister::targetsByPatient($visits),
            'recorded' => VisitRegister::recordedByVisit($visits),
            'period' => [$from, $to],
            'unit' => ctype_digit($unit) ? SimServiceUnit::query()->find((int) $unit) : null,
            'examiner' => ctype_digit($examiner) ? SimEmployee::query()->find((int) $examiner) : null,
        ]);
    }

    public function program(Request $request, SimWorkspace $workspace, int $program): View
    {
        $facility = $this->enter($request, $workspace);

        return view('simulation.print.puskesmas-program', [
            'facility' => $facility,
            'program' => SimProgram::query()->with(['pic', 'indicators.pic'])->findOrFail($program),
            'regions' => SimRegion::query()->pluck('name', 'id'),
            'settings' => PuskesmasSettings::for($workspace),
        ]);
    }

    public function targets(Request $request, SimWorkspace $workspace): View
    {
        $facility = $this->enter($request, $workspace);
        $settings = PuskesmasSettings::for($workspace);
        $group = (string) $request->query('kelompok', '');
        $group = $settings->hasTargetGroup($group) ? $group : (string) array_key_first($settings->targetGroups);
        $region = (string) $request->query('desa', '');
        $network = (string) $request->query('posyandu', '');
        $status = (string) $request->query('status', 'aktif');
        $status = array_key_exists($status, TargetRegister::STATUSES) ? $status : 'aktif';

        return view('simulation.print.puskesmas-targets', [
            'facility' => $facility,
            'targets' => TargetRegister::filtered($group, $region, $network, $status)->get(),
            'groupName' => $settings->targetGroupName($group),
            'region' => ctype_digit($region) ? SimRegion::query()->find((int) $region) : null,
            'network' => ctype_digit($network) ? SimNetworkUnit::query()->find((int) $network) : null,
            'statusLabel' => TargetRegister::STATUSES[$status],
        ]);
    }

    public function activities(Request $request, SimWorkspace $workspace): View
    {
        $facility = $this->enter($request, $workspace);
        $month = ActivityRegister::month((string) $request->query('bulan', ''));
        $program = (string) $request->query('program', '');
        $activities = ActivityRegister::activities($month, $program);

        return view('simulation.print.puskesmas-activities', [
            'facility' => $facility,
            'monthStart' => $month,
            'activities' => $activities,
            'totals' => ActivityRegister::counts($activities),
            'program' => ctype_digit($program) ? SimProgram::query()->find((int) $program) : null,
        ]);
    }

    private function enter(Request $request, SimWorkspace $workspace, bool $services = false): SimFacility
    {
        $user = $request->user();
        abort_if($user === null, 403);

        app(WorkspaceEntry::class)->enter($user, $workspace, SimRole::tryFrom((string) $request->session()->get(InteractsWithSimulation::roleSessionKey($workspace))));

        return PuskesmasAccess::ensure($services);
    }
}
