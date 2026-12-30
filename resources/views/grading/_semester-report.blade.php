{{--
    Isi laporan semester (rancangan 17 bagian D); dipakai layar dan versi cetak. $report: App\Grading\SemesterReport
    Bagian A–D dari data praktikum & nilai, bagian E = laporan kegiatan lab (Panduan Bab 7.3) pada rentang semester, bagian F = mutu lab (Bab IX).
--}}
@php
    $n = fn ($v) => \App\Grading\GradeRecap::number($v);
    $pct = fn ($v) => $v === null ? '–' : \App\Grading\GradeRecap::number($v).'%';
    $s = $report->summary;
@endphp
<div class="space-y-8">
    <section class="break-inside-avoid">
        <h3 class="mb-3 font-bold text-primary-800">A. Ringkasan</h3>
        <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            @foreach ([
                ['Mata kuliah dengan kelas praktikum', $s['courses']],
                ['Kelas praktikum', $s['classes']],
                ['Mahasiswa', $s['students']],
                ['Dosen', $s['lecturers']],
                ['Skenario dipakai', $s['scenarios']],
                ['Sesi terlaksana / terencana', $s['sessions_held'].' / '.$s['sessions_planned']],
                ['Rata-rata kehadiran', $pct($s['attendance'])],
                ['Hasil kerja dinilai', $s['graded'].' / '.$s['submissions']],
            ] as [$label, $value])
                <div class="rounded-xl border border-line p-3"><dt class="text-xs text-muted">{{ $label }}</dt><dd class="font-display text-xl font-extrabold text-ink">{{ $value }}</dd></div>
            @endforeach
        </dl>
        <p class="mt-3 text-sm text-ink-2">Rata-rata nilai praktikum: <strong class="text-primary-700">{{ $n($s['average']) }}</strong></p>
    </section>

    <section class="break-inside-avoid">
        <h3 class="mb-3 font-bold text-primary-800">B. Per mata kuliah</h3>
        <div class="overflow-x-auto rounded-xl border border-line print:overflow-visible">
            <table class="w-full text-left text-sm print:text-[11px]">
                <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted print:text-[10px]">
                    <tr>
                        <th class="px-3 py-2.5">Mata kuliah</th>
                        <th class="px-3 py-2.5">Kelas · dosen</th>
                        <th class="px-3 py-2.5 text-right">Mhs</th>
                        <th class="px-3 py-2.5 text-right">Sesi</th>
                        <th class="px-3 py-2.5 text-right">Hadir</th>
                        <th class="px-3 py-2.5 text-right">Dinilai</th>
                        <th class="px-3 py-2.5 text-right">Rata-rata</th>
                        <th class="px-3 py-2.5 text-right">Rentang</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($report->courses as $row)
                        <tr class="break-inside-avoid align-top">
                            <td class="px-3 py-2"><span class="font-semibold text-ink">{{ $row['course']->code }}</span> <span class="text-ink-2">{{ $row['course']->name }}</span></td>
                            <td class="px-3 py-2 text-ink-2">Kelas {{ implode(', ', $row['classes']) }}<div class="text-xs text-muted">{{ implode(', ', $row['lecturers']) }}</div></td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ $row['students'] }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ $row['sessions_held'] }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ $pct($row['attendance']) }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ $row['graded'] }}/{{ $row['submissions'] }}</td>
                            <td class="px-3 py-2 text-right font-bold tabular-nums text-primary-700">{{ $n($row['average']) }}</td>
                            <td class="px-3 py-2 text-right whitespace-nowrap tabular-nums text-ink-2">{{ $row['min'] === null ? '–' : $n($row['min']).'–'.$n($row['max']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-3 py-4 text-center text-sm text-muted">Belum ada kelas praktikum di semester ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="mt-2 text-xs text-muted">Sesi terlaksana = berstatus Ditutup atau Dinilai. Hadir = Σ presensi ÷ Σ (mahasiswa kelas × sesi terlaksana). Rata-rata dan rentang = nilai praktikum mahasiswa (rata-rata sesi yang dinilai, tanpa bobot).</p>
    </section>

    <section>
        <h3 class="mb-3 font-bold text-primary-800">C. Capaian per CPMK</h3>
        @forelse ($report->cpmks as $group)
            <div class="mb-4 break-inside-avoid">
                <h4 class="mb-1.5 text-sm font-semibold text-ink">{{ $group['course']->code }} · {{ $group['course']->name }}</h4>
                <div class="overflow-x-auto rounded-xl border border-line print:overflow-visible">
                    <table class="w-full text-left text-sm print:text-[11px]">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted print:text-[10px]">
                            <tr>
                                <th class="px-3 py-2">CPMK</th>
                                <th class="px-3 py-2">Deskripsi</th>
                                <th class="px-3 py-2 text-right">Sesi terkait</th>
                                <th class="px-3 py-2 text-right whitespace-nowrap">Mhs dinilai</th>
                                <th class="px-3 py-2 text-right whitespace-nowrap">Rata-rata</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($group['rows'] as $row)
                                @php($note = \App\Grading\SemesterReportExporter::cpmkNote($row))
                                <tr class="break-inside-avoid">
                                    <td class="px-3 py-2 font-semibold whitespace-nowrap text-ink">{{ $row['cpmk']->code }}</td>
                                    <td class="px-3 py-2 text-ink-2">{{ $row['cpmk']->description }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ $row['sessions'] }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ $row['students'] }}</td>
                                    <td class="px-3 py-2 text-right whitespace-nowrap">
                                        @if ($note !== '')
                                            <x-ui.chip :tone="$row['sessions'] === 0 ? 'warning' : 'gray'">{{ $note }}</x-ui.chip>
                                        @else
                                            <span class="font-bold tabular-nums text-primary-700">{{ $n($row['average']) }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-3 py-3 text-center text-sm text-muted">Mata kuliah ini belum punya CPMK di Data Induk.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @empty
            <p class="rounded-xl bg-surface p-3 text-sm text-muted">Belum ada mata kuliah berpraktikum di semester ini.</p>
        @endforelse
        <p class="text-xs text-muted">Rata-rata CPMK = rata-rata nilai mahasiswa di setiap sesi terlaksana yang skenarionya menautkan CPMK itu. "Belum dilatih" = CPMK belum ditautkan ke skenario sesi mana pun di semester ini.</p>
    </section>

    <section class="break-inside-avoid">
        <h3 class="mb-3 font-bold text-primary-800">D. Unit praktik yang dipakai</h3>
        <div class="overflow-x-auto rounded-xl border border-line print:overflow-visible">
            <table class="w-full text-left text-sm print:text-[11px]">
                <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted print:text-[10px]">
                    <tr><th class="px-3 py-2.5">Unit</th><th class="px-3 py-2.5 text-right">Sesi terlaksana</th><th class="px-3 py-2.5 text-right">Kehadiran mahasiswa</th></tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($report->units as $row)
                        <tr @class(['text-muted' => $row['sessions'] === 0])>
                            <td class="px-3 py-2"><span class="font-semibold">{{ $row['unit']->code }}</span> {{ $row['unit']->name }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ $row['sessions'] }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ $row['attendance'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="mt-2 text-xs text-muted">Sesi lintas unit dihitung di setiap unitnya.</p>
    </section>

    <section>
        <h3 class="mb-1 font-bold text-primary-800">E. Kegiatan laboratorium</h3>
        <p class="mb-3 text-xs text-muted">Laporan kegiatan lab (Panduan Bab 7.3) pada rentang tanggal semester, {{ $report->lab->label() }}. Bagian ini memakai hitungan laporan kegiatan lab: sesi yang sedang berjalan ikut dihitung terlaksana, sedangkan bagian A–D hanya menghitung sesi yang sudah ditutup atau dinilai.</p>
        @include('lab._activity-report', ['report' => $report->lab])
    </section>

    @if ($report->quality !== [])
        @php($q = $report->quality)
        <section>
            <h3 class="mb-1 font-bold text-primary-800">F. Mutu laboratorium</h3>
            <p class="mb-3 text-xs text-muted">Indikator monitoring Panduan Bab 9.1, audit kelayakan (Lampiran 1), rencana tindak lanjut (Lampiran 4), dan survei kepuasan semester ini. {{ $q['snapshot'] ? 'Capaian indikator ditetapkan '.$q['snapshot']->set_at->translatedFormat('d M Y').'.' : 'Capaian indikator belum ditetapkan; angka dihitung langsung dari data.' }}</p>
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-xs">
                    <thead><tr class="bg-surface">@foreach (['No.', 'Indikator', 'Target', 'Capaian', 'Status'] as $h)<th class="border border-line px-2 py-1.5 font-semibold text-ink">{{ $h }}</th>@endforeach</tr></thead>
                    <tbody>
                        @foreach ($q['rows'] as $row)
                            <tr>
                                <td class="border border-line px-2 py-1 text-center">{{ $row['indicator']->position }}</td>
                                <td class="border border-line px-2 py-1">{{ $row['indicator']->name }}</td>
                                <td class="border border-line px-2 py-1">{{ $row['indicator']->target_text }}</td>
                                <td class="border border-line px-2 py-1 font-semibold">{{ \App\Lab\Quality\LabIndicatorBoard::format($row['indicator'], $row['result']) }}@if ($row['result']->denominator) <span class="font-normal text-muted">({{ $row['result']->numerator }}/{{ $row['result']->denominator }})</span>@endif</td>
                                <td class="border border-line px-2 py-1">{{ $row['result']->outcome->label() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-3 grid gap-3 text-xs sm:grid-cols-3">
                <div class="rounded-lg border border-line p-3">
                    <p class="font-semibold text-ink">Audit kelayakan</p>
                    @forelse ($q['audits'] as $a)
                        <p class="text-ink-2">{{ $a['number'] }} · {{ $a['audited_on'] }} · {{ $a['status'] }} · {{ $a['percent'] === null ? '–' : angka($a['percent'], 2).'% sesuai' }} · {{ $a['nonconforming'] }} butir belum</p>
                    @empty
                        <p class="text-muted">Belum ada audit.</p>
                    @endforelse
                </div>
                <div class="rounded-lg border border-line p-3">
                    <p class="font-semibold text-ink">Rencana tindak lanjut</p>
                    <p class="text-ink-2">{{ $q['actions']['total'] }} RTL · {{ $q['actions']['done'] }} selesai · {{ $q['actions']['awaiting'] }} menunggu verifikasi · {{ $q['actions']['open'] }} terbuka · {{ $q['actions']['overdue'] }} lewat target</p>
                    <p class="mt-1 font-semibold text-ink">Dokumen wajib berlaku</p>
                    <p class="text-ink-2">{{ $q['documents']['active'] }} dari {{ $q['documents']['required'] }}</p>
                </div>
                <div class="rounded-lg border border-line p-3">
                    <p class="font-semibold text-ink">Survei kepuasan</p>
                    @forelse ($q['surveys'] as $sv)
                        <p class="text-ink-2">{{ $sv['title'] }} · {{ $sv['status'] }} · {{ $sv['responses'] }} jawaban · rata-rata {{ $sv['average'] === null ? '–' : angka($sv['average'], 2).'/5' }}</p>
                    @empty
                        <p class="text-muted">Belum ada survei.</p>
                    @endforelse
                </div>
            </div>
        </section>
    @endif
</div>
