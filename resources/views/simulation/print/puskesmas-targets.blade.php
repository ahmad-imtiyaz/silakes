{{-- Register sasaran (keluaran U-06 "Register kegiatan dan sasaran"). --}}
<x-sim.print title="Register Sasaran" :facility="$facility" wide footer="Sasaran fiktif untuk latihan; bukan data penduduk sungguhan.">
    <div class="mb-6">
        <h1 class="font-display text-2xl font-extrabold text-primary-900">Register Sasaran {{ $groupName }}</h1>
        <div class="mt-1 text-sm text-muted">{{ $region?->name ?? 'Semua desa' }} · {{ $network?->name ?? 'semua jejaring' }} · {{ mb_strtolower($statusLabel) }} · {{ $targets->count() }} orang · per {{ now()->translatedFormat('d M Y') }}</div>
    </div>
    <table class="w-full border-collapse text-left text-xs">
        <thead><tr class="border-b border-line text-muted"><th class="py-1.5 pr-2">No.</th><th class="py-1.5 pr-2">Pengenal</th><th class="py-1.5 pr-2">Nama</th><th class="py-1.5 pr-2">L/P</th><th class="py-1.5 pr-2">Tgl lahir</th><th class="py-1.5 pr-2">Umur</th><th class="py-1.5 pr-2">Orang tua/wali</th><th class="py-1.5 pr-2">Desa</th><th class="py-1.5 pr-2">Jejaring</th><th class="py-1.5 pr-2">No. RM</th><th class="py-1.5">Status</th></tr></thead>
        <tbody>
            @forelse ($targets as $target)
                <tr class="border-b border-line align-top">
                    <td class="py-1.5 pr-2">{{ $loop->iteration }}</td>
                    <td class="py-1.5 pr-2 font-mono">{{ $target->target_number }}</td>
                    <td class="py-1.5 pr-2 font-semibold">{{ $target->name }}</td>
                    <td class="py-1.5 pr-2">{{ $target->sex === \App\Enums\Sex::Male ? 'L' : 'P' }}</td>
                    <td class="whitespace-nowrap py-1.5 pr-2">{{ $target->birth_date?->translatedFormat('d M Y') ?? '–' }}</td>
                    <td class="whitespace-nowrap py-1.5 pr-2">{{ $target->ageLabel() }}</td>
                    <td class="py-1.5 pr-2">{{ $target->guardian_name ?? '–' }}</td>
                    <td class="py-1.5 pr-2">{{ $target->region->name }}</td>
                    <td class="py-1.5 pr-2">{{ $target->networkUnit?->name ?? '–' }}</td>
                    <td class="py-1.5 pr-2 font-mono">{{ $target->patient?->rm_number ?? '–' }}</td>
                    <td class="py-1.5">{{ $target->is_active ? 'Aktif' : 'Nonaktif: '.$target->inactive_reason.($target->duplicateOf ? ' (ganda dari '.$target->duplicateOf->target_number.')' : '') }}</td>
                </tr>
            @empty
                <tr><td colspan="11" class="py-3 text-muted">Tidak ada sasaran sesuai saringan.</td></tr>
            @endforelse
        </tbody>
    </table>
</x-sim.print>
