{{-- Isi laporan kegiatan lab; dipakai layar dan versi cetak (ActivityReport). --}}
@php
    $r = $report;
    $pct = fn (int $part, int $total) => $total > 0 ? round($part / $total * 100).'%' : '–';
    $sessions = $r->get('sessions');
@endphp
<div class="space-y-6">
    <section>
        <h3 class="mb-2 font-bold text-primary-800">1. Praktikum</h3>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            @foreach ([['Sesi dijadwalkan', $sessions['planned']], ['Sesi terlaksana', $sessions['held']], ['Kehadiran mahasiswa', $sessions['attendance']], ['Keterlaksanaan', $pct($sessions['held'], $sessions['planned'])]] as [$label, $value])
                <div class="rounded-xl border border-line p-3"><div class="text-xs text-muted">{{ $label }}</div><div class="font-display text-xl font-extrabold text-ink">{{ $value }}</div></div>
            @endforeach
        </div>
        @if ($sessions['by_course'] !== [])
            <table class="mt-3 w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted"><tr><th class="py-2">Mata kuliah</th><th class="py-2 text-right">Sesi</th><th class="py-2 text-right">Kehadiran</th></tr></thead>
                <tbody class="divide-y divide-line">
                    @foreach ($sessions['by_course'] as $row)
                        <tr><td class="py-1.5 text-ink">{{ $row['course'] }}</td><td class="py-1.5 text-right">{{ $row['sessions'] }}</td><td class="py-1.5 text-right">{{ $row['students'] }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

    <section>
        <h3 class="mb-2 font-bold text-primary-800">2. Pemakaian ruang</h3>
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs uppercase tracking-wide text-muted"><tr><th class="py-2">Ruang</th><th class="py-2 text-right">Sesi praktikum</th><th class="py-2 text-right">Pemesanan disetujui</th><th class="py-2 text-right">Total jam</th></tr></thead>
            <tbody class="divide-y divide-line">
                @foreach ($r->get('rooms') as $room)
                    <tr><td class="py-1.5 text-ink">{{ $room['name'] }}</td><td class="py-1.5 text-right">{{ $room['sessions'] }}</td><td class="py-1.5 text-right">{{ $room['bookings'] }}</td><td class="py-1.5 text-right">{{ number_format($room['hours'], 1, ',', '.') }}</td></tr>
                @endforeach
            </tbody>
        </table>
        <p class="mt-2 text-sm text-ink-2">
            @php($purposes = collect($r->get('bookings.by_purpose'))->filter(fn ($p) => $p['count'] > 0)->map(fn ($p) => $p['label'].' '.$p['count'])->implode(', '))
            Pemesanan di luar praktikum: {{ $r->get('bookings.approved') }} disetujui{{ $purposes !== '' ? ' ('.$purposes.')' : '' }}, {{ $r->get('bookings.pending') }} menunggu, {{ $r->get('bookings.rejected') }} ditolak.
        </p>
    </section>

    <section class="grid gap-6 sm:grid-cols-2">
        <div>
            <h3 class="mb-2 font-bold text-primary-800">3. Checklist & logbook</h3>
            <dl class="grid grid-cols-[minmax(0,1fr)_auto] gap-x-4 gap-y-1 text-sm">
                <dt class="text-ink-2">Sesi dengan checklist kesiapan</dt><dd class="text-right font-semibold">{{ $r->get('checklists.readiness') }} / {{ $sessions['planned'] }}</dd>
                <dt class="text-ink-2">Sesi dengan checklist penutupan</dt><dd class="text-right font-semibold">{{ $r->get('checklists.closing') }} / {{ $sessions['planned'] }}</dd>
                <dt class="text-ink-2">Pemeriksaan K3 ruang</dt><dd class="text-right font-semibold">{{ $r->get('checklists.k3') }}</dd>
                <dt class="text-ink-2">Isian logbook (diparaf)</dt><dd class="text-right font-semibold">{{ $r->get('logbook.entries') }} ({{ $r->get('logbook.signed') }})</dd>
                <dt class="text-ink-2">Peserta tercatat di logbook</dt><dd class="text-right font-semibold">{{ $r->get('logbook.participants') }}</dd>
            </dl>
        </div>
        <div>
            <h3 class="mb-2 font-bold text-primary-800">4. Peminjaman alat</h3>
            <dl class="grid grid-cols-[minmax(0,1fr)_auto] gap-x-4 gap-y-1 text-sm">
                <dt class="text-ink-2">Permintaan masuk</dt><dd class="text-right font-semibold">{{ $r->get('loans.requested') }}</dd>
                <dt class="text-ink-2">Ditolak</dt><dd class="text-right font-semibold">{{ $r->get('loans.rejected') }}</dd>
                <dt class="text-ink-2">Dikembalikan</dt><dd class="text-right font-semibold">{{ $r->get('loans.returned') }}</dd>
                <dt class="text-ink-2">… terlambat</dt><dd class="text-right font-semibold">{{ $r->get('loans.late') }}</dd>
                <dt class="text-ink-2">… dalam keadaan rusak</dt><dd class="text-right font-semibold">{{ $r->get('loans.damaged') }}</dd>
                <dt class="text-ink-2">Masih terlambat saat ini</dt><dd class="text-right font-semibold">{{ $r->get('loans.overdue_now') }}</dd>
            </dl>
        </div>
    </section>

    <section class="grid gap-6 sm:grid-cols-2">
        <div>
            <h3 class="mb-2 font-bold text-primary-800">5. Kerusakan alat</h3>
            <dl class="grid grid-cols-[minmax(0,1fr)_auto] gap-x-4 gap-y-1 text-sm">
                <dt class="text-ink-2">Laporan masuk</dt><dd class="text-right font-semibold">{{ $r->get('damage.reported') }}</dd>
                <dt class="text-ink-2">Selesai ditangani</dt><dd class="text-right font-semibold">{{ $r->get('damage.resolved') }}</dd>
                <dt class="text-ink-2">Belum selesai saat ini</dt><dd class="text-right font-semibold">{{ $r->get('damage.open_now') }}</dd>
            </dl>
        </div>
        <div>
            <h3 class="mb-2 font-bold text-primary-800">6. Pemeliharaan</h3>
            <dl class="grid grid-cols-[minmax(0,1fr)_auto] gap-x-4 gap-y-1 text-sm">
                <dt class="text-ink-2">Pemeliharaan berkala terlaksana</dt><dd class="text-right font-semibold">{{ $r->get('maintenance.routine') }}</dd>
                <dt class="text-ink-2">Perbaikan</dt><dd class="text-right font-semibold">{{ $r->get('maintenance.repair') }}</dd>
                <dt class="text-ink-2">Biaya tercatat</dt><dd class="text-right font-semibold">Rp{{ number_format($r->get('maintenance.cost'), 0, ',', '.') }}</dd>
                <dt class="text-ink-2">Rencana lewat jatuh tempo saat ini</dt><dd class="text-right font-semibold">{{ $r->get('maintenance.overdue_now') }}</dd>
            </dl>
        </div>
    </section>
</div>
