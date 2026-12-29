{{-- Lembar orientasi pegawai baru (U-05A pengembangan: orientasi). --}}
@php($employee = $orientation->employee)
<x-sim.print :title="'Lembar Orientasi '.$orientation->orientation_number" :facility="$facility" footer="Lembar orientasi latihan; pegawai fiktif.">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-primary-900">Lembar Orientasi Pegawai Baru</h1>
            <div class="mt-1 text-lg font-semibold">{{ $employee->name }}</div>
            <div class="font-mono text-sm text-muted">{{ $orientation->orientation_number }} · {{ $employee->employee_number }}</div>
        </div>
        <div class="text-right text-sm">
            <div class="text-xs text-muted">Status</div>
            <div class="font-semibold">{{ $orientation->status->label() }}</div>
        </div>
    </div>

    <dl class="mb-6 grid grid-cols-3 gap-4 rounded-xl bg-surface p-4 text-sm">
        <div><dt class="text-xs text-muted">Jabatan · unit</dt><dd class="font-semibold">{{ $employee->position }} · {{ $employee->serviceUnit?->name }}</dd></div>
        <div><dt class="text-xs text-muted">Pendamping</dt><dd class="font-semibold">{{ $orientation->mentor ? $orientation->mentor->name.' ('.$orientation->mentor->employee_number.')' : 'Belum ditunjuk' }}</dd></div>
        <div><dt class="text-xs text-muted">Periode</dt><dd class="font-semibold">{{ $orientation->starts_on->translatedFormat('d M Y') }} – {{ $orientation->planned_end_on->translatedFormat('d M Y') }}</dd></div>
    </dl>

    @foreach (\App\Enums\OrientationItemCategory::cases() as $category)
        <section class="mb-5 break-inside-avoid">
            <h2 class="mb-1 text-sm font-extrabold text-primary-900">{{ $category->label() }}</h2>
            <table class="w-full table-fixed text-left text-sm">
                <thead class="border-b border-ink text-xs text-muted"><tr><th class="w-8 py-1">No.</th><th class="py-1">Kegiatan</th><th class="w-24 py-1">Selesai</th><th class="w-28 py-1">Oleh</th><th class="w-36 py-1">Catatan</th></tr></thead>
                <tbody class="divide-y divide-line">
                    @foreach ($orientation->items->where('category', $category) as $item)
                        <tr>
                            <td class="py-1.5">{{ $item->position }}</td>
                            <td class="py-1.5">{{ $item->title }}</td>
                            <td class="whitespace-nowrap py-1.5">{{ $item->done_at?->translatedFormat('d M Y') ?? '☐' }}</td>
                            <td class="py-1.5">{{ $item->isDone() ? ($item->doer?->name ?? 'Paket data') : '' }}</td>
                            <td class="py-1.5 text-xs">{{ $item->note }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @endforeach

    <section class="mb-5">
        <h2 class="mb-1 text-sm font-extrabold text-primary-900">Evaluasi akhir</h2>
        <p class="text-sm">{{ $orientation->isInProgress() ? 'Orientasi masih berjalan'.($orientation->extension_count > 0 ? ' (diperpanjang '.$orientation->extension_count.'×)' : '').'.' : 'Layak bekerja mandiri, dinyatakan '.$orientation->completed_at?->translatedFormat('d M Y').'.' }}</p>
        @if ($orientation->evaluation_note)<p class="text-sm">Catatan: {{ $orientation->evaluation_note }}</p>@endif
    </section>

    <div class="grid grid-cols-3 gap-8 pt-6 text-center text-sm">
        <div><div class="text-xs text-muted">Pegawai</div><div class="mt-12 border-t border-line pt-1 font-semibold">{{ $employee->name }}</div></div>
        <div><div class="text-xs text-muted">Pendamping</div><div class="mt-12 border-t border-line pt-1 font-semibold">{{ $orientation->mentor?->name ?? ' ' }}</div></div>
        <div><div class="text-xs text-muted">Kepala Unit</div><div class="mt-12 border-t border-line pt-1 font-semibold">{{ $orientation->completer?->name ?? ' ' }}</div></div>
    </div>
</x-sim.print>
