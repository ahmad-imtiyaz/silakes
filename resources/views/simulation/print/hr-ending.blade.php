{{-- Surat keputusan akhir masa kerja (U-05A pengembangan: akhir masa kerja). --}}
@php($employee = $ending->employee)
<x-sim.print :title="'SK Akhir Masa Kerja '.$ending->ending_number" :facility="$facility" footer="Surat keputusan akhir masa kerja latihan; pegawai fiktif. Gaji dan pesangon tidak dihitung.">
    <div class="mb-6 text-center">
        <h1 class="font-display text-2xl font-extrabold text-primary-900">Surat Keputusan Akhir Masa Kerja</h1>
        <div class="font-mono text-sm text-muted">Nomor {{ $ending->ending_number }} · {{ $ending->kind->label() }}</div>
    </div>

    <p class="mb-4 text-sm">Pimpinan {{ $facility?->name ?? 'fasilitas simulasi' }} menetapkan berakhirnya hubungan kerja pegawai berikut. Hari kerja terakhir <strong>{{ $ending->last_working_day->translatedFormat('d M Y') }}</strong>; pegawai tidak aktif mulai {{ $ending->last_working_day->copy()->addDay()->translatedFormat('d M Y') }}.</p>

    <dl class="mb-6 grid grid-cols-2 gap-4 rounded-xl bg-surface p-4 text-sm">
        <div><dt class="text-xs text-muted">Nama · nomor pegawai</dt><dd class="font-semibold">{{ $employee->name }} · {{ $employee->employee_number }}</dd></div>
        <div><dt class="text-xs text-muted">Profesi · jabatan · unit</dt><dd class="font-semibold">{{ $employee->profession }} · {{ $employee->position }} · {{ $employee->serviceUnit?->name }}</dd></div>
        <div><dt class="text-xs text-muted">Tanggal pemberitahuan</dt><dd class="font-semibold">{{ $ending->notified_on->translatedFormat('d M Y') }} ({{ $ending->noticeDays() }} hari sebelum hari kerja terakhir)</dd></div>
        <div><dt class="text-xs text-muted">Mulai kerja</dt><dd class="font-semibold">{{ $employee->started_on?->translatedFormat('d M Y') ?? '–' }}</dd></div>
    </dl>

    <section class="mb-6 text-sm">
        <h2 class="mb-1 text-sm font-extrabold text-primary-900">Alasan</h2>
        <p>{{ $ending->reason }}</p>
        <p class="mt-2">Penugasan jadwal sesudah hari kerja terakhir yang dilepas: {{ $ending->released_shifts }} penugasan (perlu pengganti). Cuti dibatalkan: {{ $ending->cancelled_leaves }}.</p>
        @if ($ending->decision_note)<p class="mt-1">Catatan penetapan: {{ $ending->decision_note }}</p>@endif
    </section>

    <section class="mb-6 break-inside-avoid">
        <h2 class="mb-1 text-sm font-extrabold text-primary-900">Daftar periksa keluar</h2>
        <table class="w-full table-fixed text-left text-sm">
            <thead class="border-b border-ink text-xs text-muted"><tr><th class="py-1">Butir</th><th class="w-28 py-1">Selesai</th><th class="w-56 py-1">Catatan</th></tr></thead>
            <tbody class="divide-y divide-line">
                @foreach ((array) $ending->checklist as $item)
                    <tr>
                        <td class="py-1.5">{{ $item['title'] }}</td>
                        <td class="whitespace-nowrap py-1.5">{{ $item['done_at'] ? \Illuminate\Support\Carbon::parse($item['done_at'])->translatedFormat('d M Y') : '☐' }}</td>
                        <td class="py-1.5 text-xs">{{ $item['note'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>

    <div class="grid grid-cols-2 gap-8 pt-6 text-center text-sm">
        <div><div class="text-xs text-muted">Pegawai yang bersangkutan</div><div class="mt-12 border-t border-line pt-1 font-semibold">{{ $employee->name }}</div></div>
        <div><div class="text-xs text-muted">Pimpinan ({{ $ending->decided_at?->translatedFormat('d M Y') }})</div><div class="mt-12 border-t border-line pt-1 font-semibold">{{ $ending->decider?->name ?? ' ' }}</div></div>
    </div>
</x-sim.print>
