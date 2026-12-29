<?php

namespace App\Http\Controllers;

use App\Enums\EmploymentEndingStatus;
use App\Enums\SimRole;
use App\Enums\TransferStatus;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimCredential;
use App\Models\Simulation\SimEmployeeTransfer;
use App\Models\Simulation\SimEmploymentEnding;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimPerformanceReview;
use App\Models\SimWorkspace;
use App\Simulation\Hr\HrAccess;
use App\Simulation\WorkspaceEntry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Cetakan U-05A pengembangan bagian kedua (rancangan 19 "Tambahan di luar teks"): SPK + rincian kewenangan,
 * lembar penilaian kinerja, SK mutasi, SK akhir masa kerja, dan surat keterangan kerja. Semua berlabel simulasi.
 */
class SimHrLifecycleController extends Controller
{
    private const DENIED = 'Cetakan ini untuk Bagian SDM, Kepala Unit, Pimpinan, dan Pegawai (U-05A).';

    public function spk(Request $request, SimWorkspace $workspace, int $credential): View
    {
        $this->enter($request, $workspace);

        $model = SimCredential::query()->with(['employee.serviceUnit', 'privileges', 'recommender:id,name', 'decider:id,name'])->findOrFail($credential);
        abort_unless($model->hasSpk(), 404, 'SPK belum ditetapkan.');

        return view('simulation.print.hr-spk', ['credential' => $model, 'facility' => $this->facility()]);
    }

    public function performance(Request $request, SimWorkspace $workspace, int $review): View
    {
        $this->enter($request, $workspace);

        return view('simulation.print.hr-performance', [
            'review' => SimPerformanceReview::query()->with(['employee.serviceUnit', 'jobDescription', 'goals', 'preparer:id,name', 'responder:id,name', 'finalizer:id,name'])->findOrFail($review),
            'facility' => $this->facility(),
        ]);
    }

    public function transfer(Request $request, SimWorkspace $workspace, int $transfer): View
    {
        $this->enter($request, $workspace);

        $model = SimEmployeeTransfer::query()->with(['employee', 'fromUnit', 'toUnit', 'fromCostCenter', 'toCostCenter', 'decider:id,name'])->findOrFail($transfer);
        abort_unless(in_array($model->status, [TransferStatus::Established, TransferStatus::Applied], true), 404, 'Mutasi belum ditetapkan.');

        return view('simulation.print.hr-transfer', ['transfer' => $model, 'facility' => $this->facility()]);
    }

    public function ending(Request $request, SimWorkspace $workspace, int $ending): View
    {
        $this->enter($request, $workspace);

        $model = SimEmploymentEnding::query()->with(['employee.serviceUnit', 'decider:id,name'])->findOrFail($ending);
        abort_unless($model->isEstablished(), 404, 'Akhir masa kerja belum ditetapkan.');

        return view('simulation.print.hr-ending', ['ending' => $model, 'facility' => $this->facility()]);
    }

    public function workCertificate(Request $request, SimWorkspace $workspace, int $ending): View
    {
        $this->enter($request, $workspace);

        $model = SimEmploymentEnding::query()->with(['employee.serviceUnit', 'completer:id,name'])->findOrFail($ending);
        abort_unless($model->status === EmploymentEndingStatus::Completed && $model->certificate_number !== null, 404, 'Surat keterangan kerja belum terbit.');

        return view('simulation.print.hr-work-certificate', ['ending' => $model, 'facility' => $this->facility()]);
    }

    private function facility(): ?SimFacility
    {
        return SimFacility::query()->orderBy('id')->first();
    }

    private function enter(Request $request, SimWorkspace $workspace): void
    {
        $user = $request->user();
        abort_if($user === null, 403);

        app(WorkspaceEntry::class)->enter($user, $workspace, SimRole::tryFrom((string) $request->session()->get(InteractsWithSimulation::roleSessionKey($workspace))));
        abort_unless(HrAccess::canOpenLifecycle(), 403, self::DENIED);
    }
}
