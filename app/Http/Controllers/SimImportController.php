<?php

namespace App\Http\Controllers;

use App\Enums\ImportTemplate;
use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Livewire\Simulation\Reports\Dashboard;
use App\Models\Simulation\SimImport;
use App\Models\SimWorkspace;
use App\Simulation\CurrentWorkspace;
use App\Simulation\Imports\ImportErrorExport;
use App\Simulation\Imports\ImportFileWriter;
use App\Simulation\Imports\PracticeFiles;
use App\Simulation\SimGate;
use App\Simulation\WorkspaceEntry;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Unduhan U-03 impor: templat kosong, berkas latihan, dan daftar kesalahan per baris.
 * Semua berkas memuat label simulasi (AGENT.md §2.2).
 */
class SimImportController
{
    public function template(Request $request, SimWorkspace $workspace, string $format): BinaryFileResponse
    {
        $this->enter($request, $workspace);

        $template = ImportTemplate::tryFrom((string) $request->query('templat')) ?? ImportTemplate::Visits;
        $definition = $template->definition();
        $references = $format === 'xlsx' ? $definition->referenceLists($definition->lookups()) : [];

        return $this->send(ImportFileWriter::toFile($format, $definition, [], $references), "templat-impor-{$template->value}.{$format}");
    }

    /** Alamat URL berbahasa Indonesia → kunci berkas latihan. */
    public const PRACTICE_SLUGS = ['dasar' => PracticeFiles::BASIC, 'lengkap' => PracticeFiles::COMPLETE];

    public function practice(Request $request, SimWorkspace $workspace, string $slug, string $format): BinaryFileResponse
    {
        $this->enter($request, $workspace);
        $file = self::PRACTICE_SLUGS[$slug] ?? '';
        abort_unless(PracticeFiles::exists($file) && PracticeFiles::available($workspace), 404);

        [$start] = PracticeFiles::period($workspace);
        $definition = ImportTemplate::Visits->definition();

        return $this->send(ImportFileWriter::toFile($format, $definition, PracticeFiles::rows($file, $start)), PracticeFiles::fileName($file, $start).".{$format}");
    }

    public function errors(Request $request, SimWorkspace $workspace, int $import): BinaryFileResponse
    {
        $this->enter($request, $workspace);
        abort_unless(
            app(CurrentWorkspace::class)->isSupervisor() || app(SimGate::class)->canView(SimAbility::ViewSourceData),
            403,
            'Daftar kesalahan memuat data tingkat pasien, hanya untuk Operator Data dan Analis.',
        );

        $model = SimImport::query()->findOrFail($import);

        return $this->send(ImportErrorExport::toFile($model), 'daftar-kesalahan-'.mb_strtolower($model->import_number).'.xlsx');
    }

    private function send(string $path, string $name): BinaryFileResponse
    {
        return response()->download($path, $name)->deleteFileAfterSend();
    }

    private function enter(Request $request, SimWorkspace $workspace): void
    {
        $user = $request->user();
        abort_if($user === null, 403);

        app(WorkspaceEntry::class)->enter($user, $workspace, SimRole::tryFrom((string) $request->session()->get(InteractsWithSimulation::roleSessionKey($workspace))));
        abort_unless(Dashboard::canOpen() || app(SimGate::class)->canView(SimAbility::ImportData), 403, 'Halaman ini untuk Operator Data, Analis, dan Pimpinan.');
    }
}
