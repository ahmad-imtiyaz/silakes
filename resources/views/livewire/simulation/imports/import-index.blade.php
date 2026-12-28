<div>
    <x-ui.page-header title="Impor & Validasi" description="Masukkan data dari berkas Excel atau CSV ke area pemeriksaan awal. Setiap baris diperiksa; baris yang gagal dipisahkan untuk dikoreksi, lalu Analis memfinalisasi impornya.">
        <x-slot:actions>
            <flux:button icon="book-open" :href="route('sim.imports.dictionary', $workspace)" wire:navigate>Kamus Data</flux:button>
            @if ($canImport)
                <flux:button variant="primary" icon="arrow-up-tray" wire:click="openUpload">Impor berkas</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <x-sim.import-downloads :workspace="$workspace" class="mb-6" />

    <div class="mb-5 inline-flex rounded-xl border border-line bg-white p-1" role="tablist">
        @foreach (['semua' => 'Semua', 'review' => 'Pemeriksaan awal', 'final' => 'Final'] as $key => $label)
            <button type="button" role="tab" aria-selected="{{ $status === $key ? 'true' : 'false' }}" wire:click="$set('status', '{{ $key }}')"
                @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $status === $key, 'text-ink-2 hover:bg-primary-50' => $status !== $key])>
                {{ $label }} <span class="ml-1 text-xs opacity-80">{{ $tabCounts[$key] }}</span>
            </button>
        @endforeach
    </div>

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
        @if ($imports->isEmpty())
            <x-ui.empty-state title="Belum ada data yang diimpor"
                :description="$canImport
                    ? 'Unduh templat atau berkas latihan di atas, lalu klik “Impor berkas”. Hasil pemeriksaan setiap baris akan tampil di sini.'
                    : 'Impor dilakukan oleh peran Operator Data. Setelah ada impor, jumlah baris yang diterima dan gagal tampil di sini.'">
                @if ($canImport)
                    <flux:button variant="primary" icon="arrow-up-tray" wire:click="openUpload">Impor berkas</flux:button>
                @endif
            </x-ui.empty-state>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-5 py-2.5">No. impor</th>
                            <th class="px-5 py-2.5">Templat &amp; berkas</th>
                            <th class="px-5 py-2.5">Periode</th>
                            <th class="px-5 py-2.5">Hasil pemeriksaan</th>
                            <th class="px-5 py-2.5">Status</th>
                            <th class="px-5 py-2.5">Diunggah</th>
                            <th class="px-5 py-2.5"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($imports as $import)
                            @php($c = $rowCounts->get($import->id, collect()))
                            <tr wire:key="imp-{{ $import->id }}">
                                <td class="px-5 py-3 font-mono font-semibold text-primary-800">{{ $import->import_number }}</td>
                                <td class="px-5 py-3">
                                    <div class="font-semibold text-ink">{{ $import->template->label() }}</div>
                                    <div class="max-w-64 truncate text-xs text-muted" title="{{ $import->original_filename }}">{{ $import->original_filename }}</div>
                                </td>
                                <td class="px-5 py-3 whitespace-nowrap text-ink-2">{{ $import->periodLabel() }}</td>
                                <td class="px-5 py-3">
                                    <div class="text-xs text-muted">{{ number_format($c->sum(), 0, ',', '.') }} baris</div>
                                    <div class="mt-1 flex flex-wrap gap-1">
                                        @foreach ($rowStatuses as $rowStatus)
                                            @if (($c[$rowStatus->value] ?? 0) > 0)
                                                <x-ui.chip :tone="$rowStatus->color()">{{ $c[$rowStatus->value] }} {{ mb_strtolower($rowStatus->label()) }}</x-ui.chip>
                                            @endif
                                        @endforeach
                                    </div>
                                </td>
                                <td class="px-5 py-3"><x-ui.chip :tone="$import->status->color()" dot>{{ $import->status->label() }}</x-ui.chip></td>
                                <td class="px-5 py-3 text-xs text-muted">{{ $import->created_at->translatedFormat('d M Y H:i') }}<br>{{ $import->uploader?->name ?? '–' }}</td>
                                <td class="px-5 py-3 text-right"><flux:button size="sm" variant="ghost" icon-trailing="chevron-right" :href="route('sim.imports.show', [$workspace, $import->id])" wire:navigate>Buka</flux:button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-line px-5 py-3">{{ $imports->links() }}</div>
        @endif
    </x-ui.card>

    @if ($canImport)
        <flux:modal name="upload" class="w-full max-w-lg">
            <form wire:submit="submitUpload" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Impor berkas</h2>
                    <p class="text-sm text-muted">Berkas .xlsx atau .csv, maks. 2 MB dan {{ number_format(\App\Simulation\Imports\ImportFileReader::MAX_ROWS, 0, ',', '.') }} baris. Hanya lembar pertama yang dibaca.</p>
                </div>
                <flux:select wire:model="template" label="Templat">
                    @foreach ($templates as $option)
                        <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input type="month" wire:model="period" label="Periode laporan" description="Satu bulan. Waktu daftar setiap baris harus berada di bulan ini." />
                <div>
                    <flux:input type="file" wire:model="file" label="Berkas" accept=".xlsx,.csv" />
                    <div wire:loading wire:target="file" class="mt-1 text-xs text-muted">Mengunggah berkas…</div>
                </div>
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary" icon="arrow-up-tray" wire:loading.attr="disabled" wire:target="file,submitUpload">
                        <span wire:loading.remove wire:target="submitUpload">Impor &amp; periksa</span>
                        <span wire:loading wire:target="submitUpload">Memeriksa baris…</span>
                    </flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
