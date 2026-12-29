{{-- Surat keputusan mutasi pegawai (U-05A pengembangan: mutasi). --}}
@php($employee = $transfer->employee)
<x-sim.print :title="'SK Mutasi '.$transfer->transfer_number" :facility="$facility" footer="Surat keputusan mutasi latihan; pegawai fiktif.">
    <div class="mb-6 text-center">
        <h1 class="font-display text-2xl font-extrabold text-primary-900">Surat Keputusan Mutasi Pegawai</h1>
        <div class="font-mono text-sm text-muted">Nomor {{ $transfer->transfer_number }} · {{ $transfer->kind->label() }}</div>
    </div>

    <p class="mb-4 text-sm">Pimpinan {{ $facility?->name ?? 'fasilitas simulasi' }} menetapkan mutasi pegawai berikut, berlaku mulai <strong>{{ $transfer->effective_on->translatedFormat('d M Y') }}</strong>.</p>

    <dl class="mb-6 grid grid-cols-2 gap-4 rounded-xl bg-surface p-4 text-sm">
        <div><dt class="text-xs text-muted">Nama · nomor pegawai</dt><dd class="font-semibold">{{ $employee->name }} · {{ $employee->employee_number }}</dd></div>
        <div><dt class="text-xs text-muted">Profesi</dt><dd class="font-semibold">{{ $employee->profession }}</dd></div>
    </dl>

    <table class="mb-6 w-full table-fixed text-left text-sm">
        <thead class="border-b border-ink text-xs text-muted"><tr><th class="w-36 py-1"></th><th class="py-1">Semula</th><th class="py-1">Menjadi</th></tr></thead>
        <tbody class="divide-y divide-line">
            <tr><td class="py-1.5 text-muted">Unit kerja</td><td class="py-1.5">{{ $transfer->fromUnit?->name ?? '–' }}</td><td class="py-1.5 font-semibold">{{ $transfer->toUnit?->name ?? '–' }}</td></tr>
            <tr><td class="py-1.5 text-muted">Jabatan</td><td class="py-1.5">{{ $transfer->from_position }}</td><td class="py-1.5 font-semibold">{{ $transfer->to_position }}</td></tr>
            <tr><td class="py-1.5 text-muted">Pusat biaya</td><td class="py-1.5">{{ $transfer->fromCostCenter?->label() ?? '–' }}</td><td class="py-1.5 font-semibold">{{ $transfer->toCostCenter?->label() ?? '–' }}</td></tr>
        </tbody>
    </table>

    <section class="mb-6 text-sm">
        <h2 class="mb-1 text-sm font-extrabold text-primary-900">Alasan</h2>
        <p>{{ $transfer->reason }}</p>
        <p class="mt-2">Penugasan jadwal di unit asal sejak tanggal efektif yang dilepas: {{ $transfer->released_shifts }} penugasan (perlu pengganti).</p>
        @if ($transfer->decision_note)<p class="mt-1">Catatan penetapan: {{ $transfer->decision_note }}</p>@endif
    </section>

    <div class="grid grid-cols-2 gap-8 pt-6 text-center text-sm">
        <div><div class="text-xs text-muted">Pegawai yang bersangkutan</div><div class="mt-12 border-t border-line pt-1 font-semibold">{{ $employee->name }}</div></div>
        <div><div class="text-xs text-muted">Pimpinan ({{ $transfer->decided_at?->translatedFormat('d M Y') }})</div><div class="mt-12 border-t border-line pt-1 font-semibold">{{ $transfer->decider?->name ?? ' ' }}</div></div>
    </div>
</x-sim.print>
