<?php

namespace App\Livewire\Simulation\Imports;

use App\Actions\Simulation\Imports\CorrectImportRow;
use App\Actions\Simulation\Imports\DeleteImport;
use App\Actions\Simulation\Imports\ExcludeImportRow;
use App\Actions\Simulation\Imports\FinalizeImport;
use App\Actions\Simulation\Imports\RecheckImport;
use App\Actions\Simulation\Imports\RestoreImportRow;
use App\Enums\ImportErrorKind;
use App\Enums\ImportRowStatus;
use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Livewire\Simulation\Reports\Dashboard;
use App\Models\Simulation\SimImport;
use App\Models\Simulation\SimImportRow;
use App\Models\SimWorkspace;
use App\Simulation\CurrentWorkspace;
use App\Simulation\Imports\ImportColumn;
use App\Simulation\SimGate;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Pemeriksaan awal satu impor (dokumen Bu Arum, "Validasi dan koreksi data"): baris gagal dipisahkan,
 * dikoreksi dengan alasan atau dibuang, lalu Analis memfinalisasi. Isi asli setiap baris tetap disimpan.
 */
class ImportShow extends Component
{
    use InteractsWithSimulation;
    use WithPagination;

    public const TABS = ['gagal' => 'Baris gagal', 'semua' => 'Semua baris', 'diubah' => 'Dikoreksi & dibuang'];

    #[Locked]
    public int $importId;

    #[Url(as: 'tab')]
    public string $tab = '';

    /** Baris yang sedang dikoreksi atau dibuang lewat jendela kecil. */
    #[Locked]
    public ?int $rowId = null;

    /** @var array<string, string> */
    public array $values = [];

    public string $reason = '';

    public function mount(SimWorkspace $workspace, int $import): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(ImportIndex::canOpen(), 403, 'Halaman ini untuk Operator Data, Analis, dan Pimpinan.');
        $this->importId = SimImport::query()->findOrFail($import)->id;

        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = $this->import()->rows()->where('status', ImportRowStatus::Rejected->value)->exists() ? 'gagal' : 'semua';
        }
    }

    #[Computed]
    public function import(): SimImport
    {
        return SimImport::query()->with(['uploader:id,name', 'finalizer:id,name'])->findOrFail($this->importId);
    }

    /** Baris tingkat pasien hanya untuk Operator Data, Analis, dan dosen; Pimpinan cukup jumlahnya. */
    public static function canSeeRows(): bool
    {
        return app(CurrentWorkspace::class)->isSupervisor() || app(SimGate::class)->canView(SimAbility::ViewSourceData);
    }

    public function updatedTab(): void
    {
        $this->resetPage();
    }

    public function openCorrection(int $rowId): void
    {
        $row = $this->findRow($rowId);
        $this->rowId = $row->id;
        $this->values = collect($this->columns())->mapWithKeys(fn (ImportColumn $c) => [$c->key => (string) ($row->data[$c->key] ?? '')])->all();
        $this->reason = '';
        $this->resetValidation();
        Flux::modal('correct')->show();
    }

    public function saveCorrection(CorrectImportRow $action): void
    {
        $this->validate(['reason' => ['required', 'string', 'max:'.CorrectImportRow::REASON_MAX], 'values.*' => ['nullable', 'string', 'max:255']], [
            'reason.required' => 'Tulis alasan koreksi, mis. sumber data yang dipakai untuk membetulkan.',
        ], ['reason' => 'alasan']);

        $done = $this->attempt(fn () => $action->handle($this->findRow((int) $this->rowId), $this->values, $this->reason), 'Koreksi disimpan dan baris diperiksa ulang.');

        if ($done !== null) {
            Flux::modal('correct')->close();
            $this->reset('rowId', 'values', 'reason');
        }
    }

    public function openExclude(int $rowId): void
    {
        $this->rowId = $this->findRow($rowId)->id;
        $this->reason = '';
        $this->resetValidation();
        Flux::modal('exclude')->show();
    }

    public function saveExclude(ExcludeImportRow $action): void
    {
        $this->validate(['reason' => ['required', 'string', 'max:'.CorrectImportRow::REASON_MAX]], [
            'reason.required' => 'Tulis alasan baris dibuang, mis. salinan dari baris lain.',
        ], ['reason' => 'alasan']);

        $done = $this->attempt(fn () => $action->handle($this->findRow((int) $this->rowId), $this->reason), 'Baris dibuang dan tidak ikut diolah.');

        if ($done !== null) {
            Flux::modal('exclude')->close();
            $this->reset('rowId', 'reason');
        }
    }

    public function restore(int $rowId, RestoreImportRow $action): void
    {
        $this->attempt(fn () => $action->handle($this->findRow($rowId)), 'Baris dikembalikan dan diperiksa ulang.');
    }

    public function recheck(RecheckImport $action): void
    {
        $this->attempt(fn () => $action->handle($this->import()), 'Semua baris sudah diperiksa ulang.');
        unset($this->import);
    }

    public function finalize(FinalizeImport $action): void
    {
        $done = $this->attempt(fn () => $action->handle($this->import()), 'Impor difinalisasi dan terkunci.');
        Flux::modal('finalize')->close();

        if ($done !== null) {
            unset($this->import);
            $this->tab = 'semua';
        }
    }

    public function delete(DeleteImport $action): void
    {
        $number = $this->import()->import_number;
        $done = $this->attempt(function () use ($action): bool {
            $action->handle($this->import());

            return true;
        }, "Impor {$number} dihapus.");

        if ($done === true) {
            Flux::modal('delete')->close();
            $this->redirectRoute('sim.imports.index', [$this->workspace], navigate: true);
        }
    }

    /**
     * @return list<ImportColumn>
     */
    public function columns(): array
    {
        return $this->import()->template->definition()->columns();
    }

    public function render(): View
    {
        $import = $this->import();
        $canSeeRows = self::canSeeRows();
        $rows = null;
        $editing = null;
        $errorKinds = [];

        if ($canSeeRows) {
            $rows = $import->rows()
                ->with('corrector:id,name')
                ->when($this->tab === 'gagal', fn ($q) => $q->where('status', ImportRowStatus::Rejected->value))
                ->when($this->tab === 'diubah', fn ($q) => $q->whereIn('status', [ImportRowStatus::Corrected->value, ImportRowStatus::Excluded->value]))
                ->orderBy('row_number')
                ->paginate(25);

            $editing = $this->rowId !== null ? $import->rows()->find($this->rowId) : null;

            // Ringkasan jenis kesalahan awal (berapa baris per jenis), untuk daftar kesalahan.
            foreach ($import->rows()->whereNotNull('initial_errors')->pluck('initial_errors') as $errors) {
                foreach (array_unique(array_column((array) $errors, 'kind')) as $kind) {
                    $errorKinds[$kind] = ($errorKinds[$kind] ?? 0) + 1;
                }
            }
        }

        return $this->simView('livewire.simulation.imports.import-show', $import->import_number.' – '.($import->isFinal() ? 'Impor final' : 'Pemeriksaan awal'), [
            'import' => $import,
            'counts' => $import->statusCounts(),
            'uploaderRole' => SimRole::tryFrom((string) $import->uploader_sim_role),
            'columns' => $this->columns(),
            'canSeeRows' => $canSeeRows,
            'rows' => $rows,
            'editing' => $editing,
            'errorKinds' => collect(ImportErrorKind::cases())->filter(fn (ImportErrorKind $k) => isset($errorKinds[$k->value]))->mapWithKeys(fn (ImportErrorKind $k) => [$k->label() => $errorKinds[$k->value]])->all(),
            'canImport' => $this->allows(SimAbility::ImportData) && ! $import->isFinal(),
            'canVerify' => $this->allows(SimAbility::VerifyImport) && ! $import->isFinal(),
            // Setelah final, data impor diolah di Rekap & Indikator (sumber data = impor ini).
            'canRecap' => $import->isFinal() && Dashboard::canOpen(),
        ]);
    }

    private function findRow(int $rowId): SimImportRow
    {
        return SimImportRow::query()->where('sim_import_id', $this->importId)->findOrFail($rowId);
    }
}
