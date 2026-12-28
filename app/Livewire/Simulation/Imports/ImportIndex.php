<?php

namespace App\Livewire\Simulation\Imports;

use App\Actions\Simulation\Imports\UploadImport;
use App\Enums\ImportRowStatus;
use App\Enums\ImportStatus;
use App\Enums\ImportTemplate;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Livewire\Simulation\Reports\Dashboard;
use App\Models\Simulation\SimImport;
use App\Models\Simulation\SimImportRow;
use App\Models\SimWorkspace;
use App\Simulation\Imports\ImportFileReader;
use App\Simulation\Imports\PracticeFiles;
use App\Simulation\SimGate;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/**
 * U-03 "Impor dan kamus data": daftar impor dan unggah berkas CSV/Excel ke area pemeriksaan awal
 * (dokumen Bu Arum). Operator Data mengunggah; Analis dan Pimpinan melihat daftar dan jumlahnya.
 */
class ImportIndex extends Component
{
    use InteractsWithSimulation;
    use WithFileUploads;
    use WithPagination;

    #[Url(as: 'status')]
    public string $status = 'semua';

    public string $template = 'visits';

    /** Periode laporan, satu bulan (Y-m). */
    public string $period = '';

    /** @var TemporaryUploadedFile|null */
    public $file = null;

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(self::canOpen(), 403, 'Halaman ini untuk Operator Data, Analis, dan Pimpinan.');
        $this->period = self::defaultPeriod($workspace)->format('Y-m');
    }

    /** Peran U-03 dan dosen pengampu. */
    public static function canOpen(): bool
    {
        $gate = app(SimGate::class);

        return Dashboard::canOpen() || $gate->canView(SimAbility::ImportData) || $gate->canView(SimAbility::VerifyImport);
    }

    /** Bulan berkas latihan bila tersedia, selain itu bulan lalu. */
    public static function defaultPeriod(SimWorkspace $workspace): CarbonImmutable
    {
        return PracticeFiles::available($workspace) ? PracticeFiles::period($workspace)[0] : CarbonImmutable::today()->subMonthNoOverflow()->startOfMonth();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function openUpload(): void
    {
        $this->resetValidation();
        $this->reset('file');
        Flux::modal('upload')->show();
    }

    public function submitUpload(UploadImport $action): void
    {
        $this->validate([
            'template' => ['required', Rule::enum(ImportTemplate::class)],
            'period' => ['required', 'date_format:Y-m'],
            'file' => ['required', 'file', 'extensions:xlsx,csv', 'max:'.ImportFileReader::MAX_KILOBYTES],
        ], [
            'file.required' => 'Pilih berkas yang akan diimpor.',
            'file.extensions' => 'Berkas harus berformat .xlsx atau .csv.',
            'file.max' => 'Ukuran berkas maksimal 2 MB.',
            'period.date_format' => 'Pilih bulan periode laporan.',
        ], ['template' => 'templat', 'period' => 'periode laporan', 'file' => 'berkas']);

        if (! $this->file instanceof TemporaryUploadedFile) {
            return;
        }

        $start = CarbonImmutable::createFromFormat('Y-m-d', $this->period.'-01')?->startOfMonth();
        if ($start === null) {
            return;
        }

        $import = $this->attempt(fn () => $action->handle(
            ImportTemplate::from($this->template),
            $start,
            $start->endOfMonth(),
            (string) $this->file->getRealPath(),
            mb_strtolower($this->file->getClientOriginalExtension()),
            $this->file->getClientOriginalName(),
        ));

        if ($import instanceof SimImport) {
            $counts = $import->statusCounts();
            Flux::toast("{$counts['total']} baris dibaca: {$counts['accepted']} diterima, {$counts['rejected']} gagal.", heading: "Berkas diimpor sebagai {$import->import_number}", variant: 'success');
            Flux::modal('upload')->close();
            $this->redirectRoute('sim.imports.show', [$this->workspace, $import->id], navigate: true);
        }
    }

    public function render(): View
    {
        $imports = SimImport::query()
            ->with(['uploader:id,name', 'finalizer:id,name'])
            ->when($this->status === 'review', fn ($q) => $q->where('status', ImportStatus::Review->value))
            ->when($this->status === 'final', fn ($q) => $q->where('status', ImportStatus::Final->value))
            ->latest('id')
            ->paginate(15);

        // Jumlah baris per status untuk semua impor di halaman ini (satu query).
        $counts = SimImportRow::query()
            ->whereIn('sim_import_id', $imports->pluck('id'))
            ->selectRaw('sim_import_id, status, count(*) as total')
            ->groupBy('sim_import_id', 'status')
            ->toBase() // tanpa cast enum; global scope workspace tetap diterapkan
            ->get()
            ->groupBy('sim_import_id')
            ->map(fn ($rows) => $rows->mapWithKeys(fn (object $r) => [(string) $r->status => (int) $r->total]));

        return $this->simView('livewire.simulation.imports.import-index', 'Impor & Validasi', [
            'imports' => $imports,
            'rowCounts' => $counts,
            'rowStatuses' => ImportRowStatus::cases(),
            'templates' => ImportTemplate::cases(),
            'canImport' => $this->allows(SimAbility::ImportData),
            'tabCounts' => [
                'semua' => SimImport::query()->count(),
                'review' => SimImport::query()->where('status', ImportStatus::Review->value)->count(),
                'final' => SimImport::query()->where('status', ImportStatus::Final->value)->count(),
            ],
        ]);
    }
}
