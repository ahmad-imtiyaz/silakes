{{-- Lembar perhitungan dan usulan tenaga (keluaran U-05A analisis beban kerja). --}}
<x-sim.print :title="'Lembar ABK '.$analysis->analysis_number" :facility="$facility" wide footer="Lembar latihan analisis beban kerja (pola ABK Kesehatan) dengan angka fiktif.">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-primary-900">Lembar Perhitungan &amp; Usulan Tenaga</h1>
            <div class="mt-1 font-mono text-sm font-semibold">{{ $analysis->analysis_number }}</div>
        </div>
        <div class="text-right text-sm">
            <div class="text-xs text-muted">Status</div>
            <div class="font-semibold">{{ $analysis->status->label() }}</div>
        </div>
    </div>

    <dl class="mb-6 grid grid-cols-3 gap-4 rounded-xl bg-surface p-4 text-sm">
        <div><dt class="text-xs text-muted">Unit</dt><dd class="font-semibold">{{ $analysis->serviceUnit->name }}</dd></div>
        <div><dt class="text-xs text-muted">Profesi</dt><dd class="font-semibold">{{ $analysis->profession }}</dd></div>
        <div><dt class="text-xs text-muted">Tahun</dt><dd class="font-semibold">{{ $analysis->year }}</dd></div>
    </dl>

    <h2 class="mb-2 text-sm font-extrabold text-primary-900">A. Asumsi waktu kerja</h2>
    <table class="mb-6 w-full border-collapse text-left text-xs">
        <tbody>
            <tr class="border-b border-line"><td class="py-1.5 pr-3">Hari kerja setahun</td><td class="py-1.5 text-right">{{ $analysis->working_days }} hari</td></tr>
            <tr class="border-b border-line"><td class="py-1.5 pr-3">Dikurangi cuti tahunan, libur nasional, pendidikan/pelatihan, ketidakhadiran lain</td><td class="py-1.5 text-right">{{ $analysis->annual_leave_days }} + {{ $analysis->holiday_days }} + {{ $analysis->training_days }} + {{ $analysis->other_absence_days }} hari</td></tr>
            <tr class="border-b border-line"><td class="py-1.5 pr-3">Hari kerja tersedia</td><td class="py-1.5 text-right font-semibold">{{ $result?->availableDays ?? '–' }} hari</td></tr>
            <tr class="border-b border-line"><td class="py-1.5 pr-3">Jam kerja efektif per hari</td><td class="py-1.5 text-right">{{ angka($analysis->effective_hours_per_day) }} jam</td></tr>
            <tr class="border-b border-line"><td class="py-1.5 pr-3 font-semibold">Waktu kerja tersedia (WKT) = hari tersedia × jam × 60</td><td class="py-1.5 text-right font-semibold">{{ $result ? angka($result->availableMinutes).' menit' : '–' }}</td></tr>
        </tbody>
    </table>

    @if ($result)
        <h2 class="mb-2 text-sm font-extrabold text-primary-900">B. Kegiatan pokok</h2>
        <table class="mb-6 w-full border-collapse text-left text-xs">
            <thead>
                <tr class="border-b-2 border-line text-muted">
                    <th class="py-1.5 pr-3">Kegiatan</th><th class="py-1.5 pr-3 text-right">Volume setahun</th><th class="py-1.5 pr-3 text-right">Norma waktu</th>
                    <th class="py-1.5 pr-3 text-right">Beban (menit)</th><th class="py-1.5 pr-3 text-right">SBK = WKT ÷ norma</th><th class="py-1.5 text-right">Kebutuhan = volume ÷ SBK</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($result->main as $row)
                    <tr class="border-b border-line">
                        <td class="py-1.5 pr-3">{{ $row->name }}</td>
                        <td class="py-1.5 pr-3 text-right">{{ angka($row->volume) }} {{ $row->outputUnit }}</td>
                        <td class="py-1.5 pr-3 text-right">{{ angka($row->minutesPerUnit) }} menit</td>
                        <td class="py-1.5 pr-3 text-right">{{ angka($row->minutes) }}</td>
                        <td class="py-1.5 pr-3 text-right">{{ angka($row->standardWorkload ?? 0) }}</td>
                        <td class="py-1.5 text-right font-semibold">{{ angka($row->need ?? 0, 2, false) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot><tr class="border-t-2 border-line font-semibold"><td colspan="5" class="py-2 pr-3 text-right">Jumlah kebutuhan kegiatan pokok</td><td class="py-2 text-right">{{ angka($result->mainNeed, 2, false) }}</td></tr></tfoot>
        </table>

        <h2 class="mb-2 text-sm font-extrabold text-primary-900">C. Tugas penunjang</h2>
        <table class="mb-6 w-full border-collapse text-left text-xs">
            <thead>
                <tr class="border-b-2 border-line text-muted"><th class="py-1.5 pr-3">Tugas penunjang</th><th class="py-1.5 pr-3 text-right">Frekuensi setahun</th><th class="py-1.5 pr-3 text-right">Waktu</th><th class="py-1.5 text-right">Waktu setahun (menit)</th></tr>
            </thead>
            <tbody>
                @forelse ($result->support as $row)
                    <tr class="border-b border-line">
                        <td class="py-1.5 pr-3">{{ $row->name }}</td>
                        <td class="py-1.5 pr-3 text-right">{{ angka($row->volume) }} {{ $row->outputUnit }}</td>
                        <td class="py-1.5 pr-3 text-right">{{ angka($row->minutesPerUnit) }} menit</td>
                        <td class="py-1.5 text-right">{{ angka($row->minutes) }}</td>
                    </tr>
                @empty
                    <tr class="border-b border-line"><td colspan="4" class="py-1.5 text-muted">Tidak ada tugas penunjang.</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="border-t-2 border-line"><td colspan="3" class="py-1.5 pr-3 text-right">Faktor tugas penunjang (FTP) = {{ angka($result->supportMinutes) }} ÷ {{ angka($result->availableMinutes) }}</td><td class="py-1.5 text-right font-semibold">{{ angka($result->supportFactor * 100) }}%</td></tr>
                <tr><td colspan="3" class="py-1.5 pr-3 text-right">Standar tugas penunjang (STP) = 1 ÷ (1 − FTP)</td><td class="py-1.5 text-right font-semibold">{{ angka($result->supportStandard, 4) }}</td></tr>
            </tfoot>
        </table>

        <h2 class="mb-2 text-sm font-extrabold text-primary-900">D. Kebutuhan, tenaga tersedia, dan usulan</h2>
        <table class="mb-6 w-full border-collapse text-left text-sm">
            <tbody>
                <tr class="border-b border-line"><td class="py-1.5 pr-3">Kebutuhan = {{ angka($result->mainNeed, 2, false) }} × {{ angka($result->supportStandard, 4) }}</td><td class="py-1.5 text-right font-semibold">{{ angka($result->required, 2, false) }} → {{ $result->requiredRounded }} orang</td></tr>
                <tr class="border-b border-line"><td class="py-1.5 pr-3">Tenaga tersedia (pegawai aktif {{ mb_strtolower($analysis->profession) }} di {{ $analysis->serviceUnit->name }}){{ $analysis->isDraft() ? ' saat dicetak' : ' saat finalisasi' }}</td><td class="py-1.5 text-right font-semibold">{{ $available }} orang</td></tr>
                <tr class="border-b border-line"><td class="py-1.5 pr-3">Selisih = tersedia − kebutuhan</td><td class="py-1.5 text-right font-semibold">{{ ($gap = $result->gap($available)) > 0 ? '+'.$gap : $gap }} orang ({{ $gap < 0 ? 'kurang' : ($gap > 0 ? 'lebih' : 'cukup') }})</td></tr>
                <tr class="border-b border-line"><td class="py-1.5 pr-3 font-semibold">Usulan tenaga</td><td class="py-1.5 text-right font-semibold">{{ $proposed === null ? '–' : ($proposed > 0 ? 'Tambah '.$proposed.' orang' : ($proposed < 0 ? 'Kurangi '.abs($proposed).' orang' : 'Tetap')) }}</td></tr>
            </tbody>
        </table>
        @if ($analysis->proposal_note)<p class="mb-4 text-sm">Keterangan usulan: {{ $analysis->proposal_note }}</p>@endif
    @else
        <p class="mb-6 text-sm text-danger-text">Lembar ini belum bisa dihitung. Periksa asumsi dan kegiatan.</p>
    @endif
    @if ($analysis->notes)<p class="mb-6 text-sm">Catatan: {{ $analysis->notes }}</p>@endif

    <div class="grid grid-cols-2 gap-8 pt-6 text-center text-sm">
        <div>
            <div class="text-xs text-muted">Disusun{{ $preparerRole ? ' ('.$preparerRole.')' : '' }}</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $analysis->preparer?->name ?? 'Paket data' }}</div>
        </div>
        <div>
            <div class="text-xs text-muted">Difinalisasi</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $analysis->finalized_at ? ($analysis->finalizer?->name ?? '–').' · '.$analysis->finalized_at->translatedFormat('d M Y') : ' ' }}</div>
        </div>
    </div>
</x-sim.print>
