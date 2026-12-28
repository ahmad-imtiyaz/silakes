<div>
    <x-ui.page-header title="Kamus Data" description="Aturan isi berkas impor: templat, definisi kolom, kode referensi, pengenal unik, format tanggal, dan periode laporan. Pemeriksaan impor memakai aturan yang sama persis dengan kamus ini.">
        <x-slot:actions>
            <flux:button icon="arrow-up-tray" :href="route('sim.imports.index', $workspace)" wire:navigate>Impor & Validasi</flux:button>
        </x-slot:actions>
    </x-ui.page-header>

    @if (count($templates) > 1)
        <div class="mb-5 inline-flex rounded-xl border border-line bg-white p-1" role="tablist">
            @foreach ($templates as $option)
                <button type="button" role="tab" aria-selected="{{ $template === $option->value ? 'true' : 'false' }}" wire:click="$set('template', '{{ $option->value }}')"
                    @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $template === $option->value, 'text-ink-2 hover:bg-primary-50' => $template !== $option->value])>{{ $option->label() }}</button>
            @endforeach
        </div>
    @endif

    {{-- Daftar isi: enam butir kamus data menurut dokumen acuan --}}
    <nav aria-label="Isi kamus data" class="mb-6 flex flex-wrap gap-2 text-sm">
        @foreach (['templat' => 'Templat', 'kolom' => 'Definisi kolom', 'kode' => 'Kode referensi', 'pengenal' => 'Pengenal unik', 'tanggal' => 'Format tanggal', 'periode' => 'Periode laporan', 'aturan' => 'Jenis kesalahan'] as $anchor => $label)
            <a href="#{{ $anchor }}" class="inline-flex min-h-9 items-center rounded-full border border-line bg-white px-3 font-medium text-ink-2 transition hover:border-primary-200 hover:bg-primary-50 hover:text-primary-700">{{ $loop->iteration }}. {{ $label }}</a>
        @endforeach
    </nav>

    <section id="templat" class="mb-8 scroll-mt-6">
        <h2 class="mb-1 text-lg font-extrabold text-primary-900">1. Templat: {{ $definition->label() }}</h2>
        <p class="mb-3 text-sm text-muted">{{ $definition->description() }}</p>
        <x-sim.import-downloads :workspace="$workspace" />
    </section>

    <section id="kolom" class="mb-8 scroll-mt-6">
        <h2 class="mb-3 text-lg font-extrabold text-primary-900">2. Definisi kolom</h2>
        <x-ui.card padding="p-0" class="overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr><th class="px-4 py-2.5">Kolom</th><th class="px-4 py-2.5">Wajib?</th><th class="px-4 py-2.5">Arti</th><th class="px-4 py-2.5">Format</th><th class="px-4 py-2.5">Contoh</th><th class="px-4 py-2.5">Aturan pemeriksaan</th></tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($definition->columns() as $column)
                            <tr wire:key="col-{{ $column->key }}" class="align-top">
                                <td class="px-4 py-3"><div class="font-mono font-semibold text-primary-800">{{ $column->key }}</div><div class="text-xs text-muted">{{ $column->label }}</div></td>
                                <td class="px-4 py-3">@if ($column->required)<x-ui.chip tone="info">Wajib</x-ui.chip>@else<x-ui.chip>Boleh kosong</x-ui.chip>@endif</td>
                                <td class="px-4 py-3 text-ink-2">{{ $column->meaning }}</td>
                                <td class="px-4 py-3 text-ink-2">{{ $column->format }}</td>
                                <td class="px-4 py-3 font-mono text-xs whitespace-nowrap text-ink">{{ $column->example }}</td>
                                <td class="px-4 py-3 text-ink-2">{{ $column->rule }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>
        @if ($generalNotes !== [])
            <ul class="mt-3 list-disc space-y-1 pl-5 text-sm text-muted">
                @foreach ($generalNotes as $note)<li>{{ $note }}</li>@endforeach
            </ul>
        @endif
    </section>

    <section id="kode" class="mb-8 scroll-mt-6">
        <h2 class="mb-1 text-lg font-extrabold text-primary-900">3. Kode referensi</h2>
        <p class="mb-3 text-sm text-muted">Kode yang berlaku di fasilitas kelompok ini, dibaca dari Data Induk dan daftar kode latihan. Kode di luar daftar ditandai "kode salah".</p>
        <div class="grid gap-4 lg:grid-cols-3">
            @foreach ($references as $list)
                <x-ui.card padding="p-0" class="overflow-hidden" wire:key="ref-{{ $list['column'] }}">
                    <div class="border-b border-line px-4 py-3">
                        <h3 class="text-sm font-bold text-ink">{{ $list['title'] }}</h3>
                        <div class="font-mono text-xs text-muted">kolom {{ $list['column'] }} · {{ count($list['items']) }} kode</div>
                    </div>
                    @if ($list['items'] === [])
                        <p class="px-4 py-6 text-center text-sm text-muted">Belum ada kode di Data Induk.</p>
                    @else
                        <div class="max-h-72 overflow-y-auto">
                            <table class="w-full text-left text-sm">
                                <tbody class="divide-y divide-line">
                                    @foreach ($list['items'] as $code => $name)
                                        <tr><td class="px-4 py-2 font-mono font-semibold whitespace-nowrap text-primary-800">{{ $code }}</td><td class="px-4 py-2 text-ink-2">{{ $name }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </x-ui.card>
            @endforeach
        </div>
    </section>

    <div class="mb-8 grid gap-4 lg:grid-cols-3">
        <section id="pengenal" class="scroll-mt-6">
            <x-ui.card class="h-full">
                <div class="mb-2 flex items-center gap-2"><flux:icon.finger-print class="size-5 text-primary" /><h2 class="text-base font-extrabold text-primary-900">4. Pengenal unik</h2></div>
                @if ($identifier)
                    <p class="mb-2 font-mono text-sm font-semibold text-primary-800">{{ $identifier->key }}</p>
                @endif
                <p class="text-sm text-ink-2">{{ $notes['Pengenal unik'] ?? '' }}</p>
            </x-ui.card>
        </section>
        <section id="tanggal" class="scroll-mt-6">
            <x-ui.card class="h-full">
                <div class="mb-2 flex items-center gap-2"><flux:icon.calendar-days class="size-5 text-primary" /><h2 class="text-base font-extrabold text-primary-900">5. Format tanggal</h2></div>
                <p class="text-sm text-ink-2">{{ $notes['Format tanggal'] ?? '' }}</p>
            </x-ui.card>
        </section>
        <section id="periode" class="scroll-mt-6">
            <x-ui.card class="h-full">
                <div class="mb-2 flex items-center gap-2"><flux:icon.calendar class="size-5 text-primary" /><h2 class="text-base font-extrabold text-primary-900">6. Periode laporan</h2></div>
                <p class="text-sm text-ink-2">{{ $notes['Periode laporan'] ?? '' }}</p>
            </x-ui.card>
        </section>
    </div>

    <section id="aturan" class="mb-8 scroll-mt-6">
        <h2 class="mb-1 text-lg font-extrabold text-primary-900">7. Jenis kesalahan yang ditandai</h2>
        <p class="mb-3 text-sm text-muted">Setiap baris diperiksa dengan aturan di atas. Baris yang melanggar dipisahkan sebagai baris gagal beserta pesan kesalahannya.</p>
        <x-ui.card padding="p-0" class="overflow-hidden">
            <ul class="divide-y divide-line">
                @foreach ($errorKinds as $kind)
                    <li class="flex flex-wrap items-start gap-3 px-4 py-3 text-sm"><x-ui.chip tone="danger" class="min-w-36 justify-center">{{ $kind->label() }}</x-ui.chip><span class="min-w-0 flex-1 text-ink-2">{{ $kind->description() }}</span></li>
                @endforeach
            </ul>
        </x-ui.card>
    </section>

    <x-ui.card class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <div class="grid size-10 place-items-center rounded-xl bg-primary-50 text-primary"><flux:icon.chart-bar class="size-5" /></div>
            <div><h2 class="text-sm font-bold text-ink">Definisi indikator</h2><p class="text-xs text-muted">Rumus, pembilang, dan penyebut setiap indikator rekap ada di Rekap & Indikator › Kamus.</p></div>
        </div>
        <flux:button icon-trailing="chevron-right" :href="route('sim.reports.recap', [$workspace, 'jenis' => 'kamus'])" wire:navigate>Buka definisi indikator</flux:button>
    </x-ui.card>
</div>
