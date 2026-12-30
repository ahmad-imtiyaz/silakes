@php($slot = \App\Support\UnitCatalog::slot($unit->code))
<div>
    @include('livewire.public._page-hero', [
        'back' => [route('public.units'), 'Semua unit'],
        'eyebrow' => 'UNIT '.$unit->code,
        'title' => $unit->name,
        'lead' => $unit->focus,
    ])

    <section class="mx-auto grid max-w-6xl gap-8 px-5 pt-10 pb-20 lg:grid-cols-[1.5fr_1fr]">
        <div class="space-y-8">
            <div data-reveal="zoom" class="card overflow-hidden">
                <div class="relative aspect-[16/9] overflow-hidden bg-surface">
                    <div data-parallax-inner>
                        <x-ui.image :name="$slot" :alt="'Foto kegiatan unit '.$unit->code.' '.$unit->name" eager class="size-full object-cover" width="800" height="450" />
                    </div>
                    <div class="pointer-events-none absolute inset-x-0 bottom-0 h-20 bg-linear-to-t from-primary-900/40 to-transparent" aria-hidden="true"></div>
                    <span class="absolute bottom-4 left-4"><x-ui.chip :tone="$catalog['tone']" dot class="bg-white/95">{{ $catalog['status'] }} di {{ config('app.name') }}</x-ui.chip></span>
                </div>
                @if ($unit->description)
                    <p class="p-6 leading-relaxed text-ink-2">{{ $unit->description }}</p>
                @endif
            </div>

            @if ($gallery->isNotEmpty())
                <div>
                    <div class="flex flex-wrap items-end justify-between gap-3" data-reveal>
                        <h2 class="font-display text-xl font-extrabold text-primary-900">Kegiatan di unit ini</h2>
                        <a href="{{ route('public.gallery', ['unit' => strtolower($unit->code)]) }}" class="group inline-flex items-center gap-1 text-sm font-semibold text-primary hover:text-primary-700" wire:navigate>Lihat di galeri ({{ $galleryTotal }}) <flux:icon.arrow-right variant="micro" class="transition group-hover:translate-x-0.5" /></a>
                    </div>
                    <div x-data="silakesGallery(@js($gallery->map->toLightbox()))" class="mt-4 grid auto-rows-[130px] grid-cols-2 gap-3 sm:auto-rows-[150px] sm:grid-cols-3" data-reveal-stagger="80">
                        @foreach ($gallery as $i => $item)
                            <div data-reveal @class(['row-span-2' => $item->isVideo() || ($i === 0 && $unit->code === 'U-06')])>
                                @include('livewire.public._gallery-tile', ['item' => $item, 'index' => $i, 'class' => 'h-full'])
                            </div>
                        @endforeach
                        @include('livewire.public._gallery-lightbox')
                    </div>
                </div>
            @endif

            <div>
                <h2 data-reveal class="font-display text-xl font-extrabold text-primary-900">Yang bisa dipraktikkan</h2>
                @if ($unit->code === 'U-04')
                    <p data-reveal class="mt-2 rounded-2xl bg-warning-bg p-4 text-sm text-warning-text">
                        Simulasi mutu dan keselamatan pasien masih <strong>ditunda</strong> sambil menunggu konfirmasi mitra. Rencana isinya:
                    </p>
                @endif
                <ul class="mt-4 grid gap-3 sm:grid-cols-2" data-reveal-stagger="80">
                    @foreach ($catalog['features'] as [$feature, $ready])
                        <li data-reveal @class(['flex items-start gap-3 rounded-2xl p-4 ring-1 transition duration-200 hover:-translate-y-0.5 hover:shadow-card motion-reduce:hover:translate-y-0', 'bg-white ring-line' => $ready, 'bg-surface ring-line/60' => ! $ready])>
                            @if ($ready)
                                <span class="grid size-7 shrink-0 place-items-center rounded-full bg-success-bg text-success-text"><flux:icon.check variant="micro" /></span>
                            @else
                                <span class="grid size-7 shrink-0 place-items-center rounded-full bg-zinc-100 text-muted"><flux:icon.clock variant="micro" /></span>
                            @endif
                            <span class="text-sm">
                                <span @class(['block font-medium', 'text-ink' => $ready, 'text-ink-2' => ! $ready])>{{ $feature }}</span>
                                @unless ($ready)<span class="text-xs text-muted">Menyusul</span>@endunless
                            </span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div>
                <h2 data-reveal class="font-display text-xl font-extrabold text-primary-900">Alat yang tersedia</h2>
                @if ($items->isEmpty())
                    <div data-reveal class="card mt-4"><x-ui.empty-state image="kosong-alat" title="Belum ada alat yang tercatat" description="Daftar alat unit ini akan tampil setelah laboran mencatatnya di inventaris." /></div>
                @else
                    <div data-reveal class="card mt-4 overflow-x-auto">
                        <table class="w-full min-w-[520px] text-sm">
                            <thead class="bg-surface text-left text-xs font-semibold text-muted">
                                <tr><th class="px-4 py-3">Kode</th><th class="px-4 py-3">Nama alat</th><th class="px-4 py-3 text-right">Jumlah</th><th class="px-4 py-3">Ruang</th><th class="px-4 py-3">Kondisi</th></tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($items as $item)
                                    <tr>
                                        <td class="px-4 py-3 font-mono text-xs text-ink-2">{{ $item->code }}</td>
                                        <td class="px-4 py-3 font-medium text-ink">{{ $item->name }}</td>
                                        <td class="px-4 py-3 text-right">{{ $item->quantity }}</td>
                                        <td class="px-4 py-3 text-ink-2">{{ $item->room?->name ?? '–' }}</td>
                                        <td class="px-4 py-3"><x-ui.chip :tone="$item->condition->color()">{{ $item->condition->label() }}</x-ui.chip></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <aside class="space-y-6" data-reveal-stagger="140">
            <div data-reveal class="card p-6">
                <h2 class="flex items-center gap-2 font-bold text-ink"><flux:icon.academic-cap variant="mini" class="text-primary" /> Mata kuliah terkait</h2>
                @if ($unit->courses->isEmpty())
                    <p class="mt-3 text-sm text-muted">Belum ada mata kuliah yang dipetakan ke unit ini.</p>
                @else
                    <ul class="mt-4 space-y-3">
                        @foreach ($unit->courses as $course)
                            <li class="flex items-start gap-3">
                                <span class="mt-0.5 rounded-md bg-primary-50 px-1.5 py-0.5 font-mono text-[11px] font-bold text-primary-700">{{ $course->code }}</span>
                                <span class="text-sm text-ink">{{ $course->name }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div data-reveal class="relative overflow-hidden rounded-2xl bg-linear-to-br from-primary-800 to-primary p-6 text-white">
                <div class="pointer-events-none absolute -right-8 -bottom-10 size-36 rounded-full bg-white/10" aria-hidden="true"></div>
                <h2 class="font-bold">Mau praktik di unit ini?</h2>
                <p class="mt-2 text-sm text-primary-100">Praktikum dijadwalkan dosen pengampu. Mahasiswa masuk dengan NIM untuk melihat sesi dan skenarionya.</p>
                <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="mt-4 inline-flex h-10 items-center gap-2 rounded-xl bg-white px-4 text-sm font-bold text-primary-800 hover:bg-primary-50">{{ auth()->check() ? 'Buka dasbor' : 'Masuk' }} <flux:icon.arrow-right variant="micro" /></a>
            </div>

            <div data-reveal class="card p-6">
                <h2 class="font-bold text-ink">Unit lain</h2>
                <ul class="mt-3 space-y-1">
                    @foreach ($others as $other)
                        <li>
                            <a href="{{ route('public.unit', strtolower($other->code)) }}" class="group flex items-center gap-3 rounded-xl px-2 py-2 text-sm transition hover:bg-surface" wire:navigate>
                                <span class="font-mono text-xs font-bold text-primary-700">{{ $other->code }}</span>
                                <span class="flex-1 text-ink-2 group-hover:text-ink">{{ $other->name }}</span>
                                <flux:icon.arrow-right variant="micro" class="text-primary opacity-0 transition duration-200 group-hover:translate-x-0.5 group-hover:opacity-100" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </aside>
    </section>
</div>
