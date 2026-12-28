<?php

namespace App\Livewire\Simulation\Imports;

use App\Enums\ImportErrorKind;
use App\Enums\ImportTemplate;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\SimWorkspace;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Kamus data impor U-03. Dokumen Bu Arum: "Sediakan templat, definisi kolom, kode referensi,
 * pengenal unik, format tanggal, dan periode laporan." Isinya dibaca dari definisi templat yang
 * sama dengan pemeriksa impor, jadi kamus selalu sama dengan aturan yang dipakai.
 */
class DataDictionary extends Component
{
    use InteractsWithSimulation;

    #[Url(as: 'templat')]
    public string $template = 'visits';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(ImportIndex::canOpen(), 403, 'Halaman ini untuk Operator Data, Analis, dan Pimpinan.');

        if (ImportTemplate::tryFrom($this->template) === null) {
            $this->template = ImportTemplate::Visits->value;
        }
    }

    public function render(): View
    {
        $template = ImportTemplate::from($this->template);
        $definition = $template->definition();

        // Catatan berbentuk "Judul: isi"; tiga di antaranya butir kamus dokumen Bu Arum.
        $notes = [];
        $general = [];
        foreach ($definition->notes() as $note) {
            [$title, $body] = str_contains($note, ': ') ? explode(': ', $note, 2) : ['', $note];
            in_array($title, ['Pengenal unik', 'Format tanggal', 'Periode laporan'], true) ? $notes[$title] = ucfirst($body) : $general[] = $note;
        }

        return $this->simView('livewire.simulation.imports.data-dictionary', 'Kamus Data', [
            'definition' => $definition,
            'templates' => ImportTemplate::cases(),
            'identifier' => collect($definition->columns())->firstWhere('key', $definition->identifierKey()),
            'notes' => $notes,
            'generalNotes' => $general,
            'references' => $definition->referenceLists($definition->lookups()),
            'errorKinds' => ImportErrorKind::cases(),
        ]);
    }
}
