{{-- Unduhan U-03 impor: templat kosong dan berkas latihan (bila paket data menyediakannya). --}}
@props(['workspace'])

@php
    $practice = \App\Simulation\Imports\PracticeFiles::available($workspace);
    $periodLabel = $practice ? \App\Simulation\Imports\ImportCheckContext::labelFor(...\App\Simulation\Imports\PracticeFiles::period($workspace)) : null;
    $slugs = array_flip(\App\Http\Controllers\SimImportController::PRACTICE_SLUGS);
@endphp

<div {{ $attributes->class('grid gap-4 md:grid-cols-2') }}>
    <div class="rounded-2xl border border-line bg-white p-4">
        <div class="flex items-start gap-3">
            <div class="grid size-10 shrink-0 place-items-center rounded-xl bg-primary-50 text-primary"><flux:icon.document-arrow-down class="size-5" /></div>
            <div class="min-w-0">
                <h3 class="text-sm font-bold text-ink">Templat kosong</h3>
                <p class="mt-0.5 text-xs text-muted">Judul kolom di baris 2, isi data mulai baris 3. Berkas Excel punya lembar "Kamus Data" berisi arti kolom, contoh isi, dan kode referensi.</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <flux:button size="sm" icon="arrow-down-tray" :href="route('sim.imports.template', [$workspace, 'xlsx'])">Excel (.xlsx)</flux:button>
                    <flux:button size="sm" variant="ghost" icon="arrow-down-tray" :href="route('sim.imports.template', [$workspace, 'csv'])">CSV</flux:button>
                </div>
            </div>
        </div>
    </div>

    <div class="rounded-2xl border border-line bg-white p-4">
        <div class="flex items-start gap-3">
            <div class="grid size-10 shrink-0 place-items-center rounded-xl bg-teal-bg text-teal"><flux:icon.academic-cap class="size-5" /></div>
            <div class="min-w-0">
                <h3 class="text-sm font-bold text-ink">Berkas latihan</h3>
                @if ($practice)
                    <p class="mt-0.5 text-xs text-muted">Register kunjungan <strong class="text-ink-2">{{ $periodLabel }}</strong> yang sengaja berisi kesalahan. Impor dengan periode yang sama, lalu temukan dan koreksi barisnya.</p>
                    <div class="mt-3 space-y-2">
                        @foreach (\App\Simulation\Imports\PracticeFiles::titles() as $key => $title)
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="min-w-40 text-sm font-semibold text-ink-2">{{ $title }}</span>
                                <flux:button size="sm" icon="arrow-down-tray" :href="route('sim.imports.practice', [$workspace, $slugs[$key], 'xlsx'])">Excel</flux:button>
                                <flux:button size="sm" variant="ghost" icon="arrow-down-tray" :href="route('sim.imports.practice', [$workspace, $slugs[$key], 'csv'])">CSV</flux:button>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="mt-0.5 text-xs text-muted">Paket data sesi ini tidak menyediakan berkas latihan. Pakai templat kosong dan isi sendiri sesuai arahan dosen.</p>
                @endif
            </div>
        </div>
    </div>
</div>
