{{-- Surat Penugasan Klinis + rincian kewenangan (U-05A pengembangan: kredensial). --}}
@php($employee = $credential->employee)
<x-sim.print :title="'SPK '.$credential->spk_number" :facility="$facility" footer="Surat penugasan klinis latihan; pegawai dan kewenangan fiktif, bukan pedoman klinis.">
    <div class="mb-6 text-center">
        <h1 class="font-display text-2xl font-extrabold text-primary-900">Surat Penugasan Klinis</h1>
        <div class="font-mono text-sm text-muted">Nomor {{ $credential->spk_number }} · berkas {{ $credential->credential_number }} ({{ $credential->kind->label() }})</div>
    </div>

    <p class="mb-4 text-sm">Pimpinan {{ $facility?->name ?? 'fasilitas simulasi' }} menugaskan tenaga kesehatan berikut untuk melaksanakan kewenangan klinis sesuai rincian di bawah, berdasarkan pemeriksaan berkas oleh Bagian SDM dan rekomendasi Kepala Unit.</p>

    <dl class="mb-6 grid grid-cols-2 gap-4 rounded-xl bg-surface p-4 text-sm">
        <div><dt class="text-xs text-muted">Nama · nomor pegawai</dt><dd class="font-semibold">{{ $employee->name }} · {{ $employee->employee_number }}</dd></div>
        <div><dt class="text-xs text-muted">Profesi · unit</dt><dd class="font-semibold">{{ $employee->profession }} · {{ $employee->serviceUnit?->name }}</dd></div>
        <div><dt class="text-xs text-muted">Berlaku mulai</dt><dd class="font-semibold">{{ $credential->valid_from->translatedFormat('d M Y') }}</dd></div>
        <div><dt class="text-xs text-muted">Berlaku sampai</dt><dd class="font-semibold">{{ $credential->effectiveUntil()?->translatedFormat('d M Y') }}@if ($credential->superseded_on) (digantikan mulai {{ $credential->superseded_on->translatedFormat('d M Y') }})@endif</dd></div>
    </dl>

    <section class="mb-6">
        <h2 class="mb-1 text-sm font-extrabold text-primary-900">Rincian kewenangan klinis</h2>
        <table class="w-full table-fixed text-left text-sm">
            <thead class="border-b border-ink text-xs text-muted"><tr><th class="w-8 py-1">No.</th><th class="py-1">Kewenangan</th><th class="w-36 py-1">Rekomendasi</th><th class="w-44 py-1">Catatan</th></tr></thead>
            <tbody class="divide-y divide-line">
                @foreach ($credential->privileges as $privilege)
                    <tr>
                        <td class="py-1.5">{{ $privilege->position }}</td>
                        <td class="py-1.5">{{ $privilege->privilege }}</td>
                        <td class="py-1.5">{{ $privilege->recommendation?->label() ?? '–' }}</td>
                        <td class="py-1.5 text-xs">{{ $privilege->note }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if ($credential->recommendation_note)<p class="mt-2 text-sm">Catatan rekomendasi: {{ $credential->recommendation_note }}</p>@endif
    </section>

    <div class="grid grid-cols-2 gap-8 pt-6 text-center text-sm">
        <div><div class="text-xs text-muted">Kepala Unit (rekomendasi)</div><div class="mt-12 border-t border-line pt-1 font-semibold">{{ $credential->recommender?->name ?? ' ' }}</div></div>
        <div><div class="text-xs text-muted">Pimpinan (penetapan{{ $credential->decided_at ? ', '.$credential->decided_at->translatedFormat('d M Y') : '' }})</div><div class="mt-12 border-t border-line pt-1 font-semibold">{{ $credential->decider?->name ?? ($credential->is_history ? 'Paket data' : ' ') }}</div></div>
    </div>
</x-sim.print>
