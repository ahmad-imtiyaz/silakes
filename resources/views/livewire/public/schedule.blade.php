<div>
    @include('livewire.public._page-hero', [
        'eyebrow' => 'JADWAL LAB',
        'title' => 'Jadwal pemakaian laboratorium',
        'lead' => 'Sesi praktikum dan pemakaian ruang yang sudah disetujui. Ruang yang kosong bisa diajukan dosen lewat menu Pemakaian Ruang.',
    ])

    {{-- Elemen ber-data-reveal diberi wire:ignore.self: saat minggu diganti, Livewire tidak menghapus kelas
         .is-visible yang dipasang motion.js (tanpa itu jadwal ikut menghilang). Isinya tetap diperbarui. --}}
    <section class="mx-auto max-w-6xl px-5 pt-10 pb-20">
        <div data-reveal="fade" wire:ignore.self class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <button type="button" wire:click="shiftWeek(-1)" class="grid size-10 place-items-center rounded-xl bg-white text-ink-2 ring-1 ring-line hover:bg-surface" aria-label="Minggu sebelumnya"><flux:icon.chevron-left variant="mini" /></button>
                <h2 class="min-w-56 text-center font-display text-lg font-extrabold text-primary-900">{{ $weekLabel }}</h2>
                <button type="button" wire:click="shiftWeek(1)" class="grid size-10 place-items-center rounded-xl bg-white text-ink-2 ring-1 ring-line hover:bg-surface" aria-label="Minggu berikutnya"><flux:icon.chevron-right variant="mini" /></button>
                @unless ($isThisWeek)
                    <button type="button" wire:click="thisWeek" class="h-10 rounded-xl px-3 text-sm font-semibold text-primary hover:bg-primary-50">Minggu ini</button>
                @endunless
            </div>
            <div class="flex flex-wrap items-center gap-4 text-xs text-ink-2">
                <span class="flex items-center gap-1.5"><span class="size-3 rounded bg-primary"></span> Praktikum</span>
                <span class="flex items-center gap-1.5"><span class="size-3 rounded bg-teal"></span> Pemakaian ruang lain</span>
            </div>
        </div>

        <div data-reveal wire:ignore.self class="card relative mt-6 overflow-x-auto">
            <div wire:loading.flex class="absolute inset-0 z-10 items-center justify-center bg-white/70" aria-live="polite"><span class="text-sm font-semibold text-muted">Memuat jadwal…</span></div>
            @if ($rooms->isEmpty())
                <x-ui.empty-state image="kosong-jadwal" title="Belum ada ruang lab" description="Ruang lab akan tampil setelah Kepala Lab mencatatnya di data induk." />
            @else
                <table class="w-full min-w-[960px] table-fixed text-sm">
                    <caption class="sr-only">Jadwal lab per ruang, {{ $weekLabel }}</caption>
                    <thead>
                        <tr class="bg-surface text-xs text-muted">
                            <th scope="col" class="w-44 px-4 py-3 text-left font-semibold">Ruang</th>
                            @foreach ($days as $day)
                                <th scope="col" @class(['px-2 py-3 text-center font-semibold', 'text-primary-700' => $day->isToday()])>
                                    <span class="block">{{ $day->translatedFormat('D') }}</span>
                                    <span @class(['mt-0.5 inline-grid size-7 place-items-center rounded-full font-display text-sm font-extrabold', 'bg-primary text-white' => $day->isToday(), 'text-ink' => ! $day->isToday()])>{{ $day->format('d') }}</span>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($rooms as $room)
                            <tr>
                                <th scope="row" class="px-4 py-3 text-left align-top">
                                    <span class="block font-semibold text-ink">{{ $room->name }}</span>
                                    <span class="text-xs font-normal text-muted">Kapasitas {{ $room->capacity }} orang</span>
                                </th>
                                @foreach ($days as $day)
                                    @php($events = $cells->get($room->id.'|'.$day->toDateString(), collect()))
                                    <td @class(['h-24 px-1.5 py-2 align-top', 'bg-primary-50/40' => $day->isToday()])>
                                        <div class="space-y-1.5">
                                            @foreach ($events as $event)
                                                <div @class([
                                                    'rounded-lg border-l-4 px-2 py-1.5 text-xs transition duration-200 hover:-translate-y-0.5 hover:shadow-card motion-reduce:hover:translate-y-0',
                                                    'border-primary bg-primary-50 text-primary-800' => $event['kind'] === 'session',
                                                    'border-teal bg-teal-bg text-teal-text' => $event['kind'] === 'booking',
                                                ])>
                                                    <span class="block font-bold">{{ $event['starts_at']->format('H:i') }}–{{ $event['ends_at']->format('H:i') }}</span>
                                                    <span class="line-clamp-2 leading-snug" title="{{ $event['title'] }}">{{ $event['title'] }}</span>
                                                    <span class="block truncate opacity-80">{{ $event['subtitle'] }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        @if ($rooms->isNotEmpty() && $total === 0)
            <p class="mt-4 flex items-center gap-2 text-sm text-muted"><flux:icon.information-circle variant="mini" /> Belum ada kegiatan di lab pada minggu ini. Semua ruang tersedia.</p>
        @endif
    </section>
</div>
