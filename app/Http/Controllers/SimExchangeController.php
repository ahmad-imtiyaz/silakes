<?php

namespace App\Http\Controllers;

use App\Enums\ExchangeType;
use App\Enums\SimRole;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Livewire\Simulation\Exchange\ExchangeIndex;
use App\Models\Simulation\SimExchangeLog;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimVisit;
use App\Models\SimWorkspace;
use App\Simulation\Exchange\ExchangeLogExporter;
use App\Simulation\Exchange\ExchangeOverview;
use App\Simulation\Exchange\VisitMessageMapper;
use App\Simulation\Reports\ReportExporter;
use App\Simulation\WorkspaceEntry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cetak pemetaan satu kunjungan dan ekspor log pengiriman U-03 (keluaran dokumen Bu Arum:
 * "Contoh pemetaan dan log pengiriman"). Data tingkat pasien: hanya Operator Data, Analis, dosen.
 */
class SimExchangeController
{
    public function print(Request $request, SimWorkspace $workspace, int $visit, VisitMessageMapper $mapper): View
    {
        $this->enter($request, $workspace);

        $model = SimVisit::query()->with(['patient', 'serviceUnit', 'doctor', 'facility', 'medicalRecord.codes.referenceCode'])->findOrFail($visit);
        $logs = SimExchangeLog::query()->with('sender:id,name')
            ->where('sim_visit_id', $model->id)
            ->where('type', ExchangeType::VisitBundle->value)
            ->latest('id')
            ->get();

        return view('simulation.print.exchange', [
            'visit' => $model,
            'mapped' => $mapper->map($model),
            'logs' => $logs,
            'state' => ExchangeOverview::STATES[ExchangeOverview::stateOf($logs)],
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    public function export(Request $request, SimWorkspace $workspace, string $format): Response
    {
        $this->enter($request, $workspace);

        $filters = [
            'type' => (string) $request->query('jenis', ''),
            'status' => (string) $request->query('hasil', ''),
            'from' => (string) $request->query('dari', ''),
            'to' => (string) $request->query('sampai', ''),
        ];
        $lines = ExchangeLogExporter::lines($filters);
        $name = 'log-pertukaran-data-'.now()->format('Ymd-His');

        return $format === 'csv'
            ? ReportExporter::csvResponse($lines, "{$name}.csv")
            : ReportExporter::xlsxResponse($lines, "{$name}.xlsx", 'Log pengiriman', ExchangeLogExporter::HEADER_INDEX);
    }

    private function enter(Request $request, SimWorkspace $workspace): void
    {
        $user = $request->user();
        abort_if($user === null, 403);

        app(WorkspaceEntry::class)->enter($user, $workspace, SimRole::tryFrom((string) $request->session()->get(InteractsWithSimulation::roleSessionKey($workspace))));
        abort_unless(ExchangeIndex::canSeeDetails(), 403, 'Pemetaan dan log pengiriman memuat data tingkat pasien, hanya untuk Operator Data dan Analis.');
    }
}
