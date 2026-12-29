{{--
    Rekap nilai kelas & CPMK (rancangan 17 bagian C): tabel per CPMK lalu mahasiswa × sesi.
    Dipakai tab "Nilai & CPMK" di halaman kelas dan versi cetak. $recap: App\Grading\ClassGradeRecap
--}}
@php($n = fn ($v) => \App\Grading\GradeRecap::number($v))
<section class="break-inside-avoid">
    <h3 class="mb-2 font-bold text-primary-800">Rata-rata nilai per CPMK</h3>
    <div class="overflow-x-auto rounded-xl border border-line print:overflow-visible">
        <table class="w-full text-left text-sm print:text-[11px]">
            <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted print:text-[10px]">
                <tr>
                    <th class="px-3 py-2.5">CPMK</th>
                    <th class="px-3 py-2.5">Deskripsi</th>
                    <th class="px-3 py-2.5 text-right">Sesi terkait</th>
                    <th class="px-3 py-2.5 text-right">Mahasiswa dinilai</th>
                    <th class="w-56 px-3 py-2.5">Rata-rata</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($recap->cpmkRows as $row)
                    <tr class="break-inside-avoid">
                        <td class="px-3 py-2 font-semibold whitespace-nowrap text-ink">{{ $row['cpmk']->code }}</td>
                        <td class="px-3 py-2 text-ink-2">{{ $row['cpmk']->description }}</td>
                        <td class="px-3 py-2 text-right tabular-nums">{{ $row['sessions'] }}</td>
                        <td class="px-3 py-2 text-right tabular-nums">{{ $row['students'] }}</td>
                        <td class="px-3 py-2">
                            @if ($row['average'] !== null)
                                <span class="flex items-center gap-2">
                                    <span class="h-2 flex-1 rounded-full bg-primary-50 print:hidden" aria-hidden="true"><span class="block h-2 rounded-full bg-primary" style="width: {{ min(100, $row['average']) }}%"></span></span>
                                    <span class="w-10 text-right font-bold tabular-nums text-primary-700">{{ $n($row['average']) }}</span>
                                </span>
                            @else
                                <span class="text-xs text-muted">{{ $row['sessions'] === 0 ? 'Belum dilatih di kelas ini' : 'Belum ada nilai' }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-3 py-4 text-center text-sm text-muted">Mata kuliah ini belum punya CPMK. Kepala Lab menambahkannya di Data Induk.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="mt-2 text-xs text-muted">Rata-rata CPMK = rata-rata nilai mahasiswa di setiap sesi yang skenarionya menautkan CPMK tersebut (nilai sesi masuk ke setiap CPMK skenarionya).</p>
</section>

<section class="mt-6">
    <h3 class="mb-2 font-bold text-primary-800">Nilai mahasiswa per sesi</h3>
    <div class="overflow-x-auto rounded-xl border border-line print:overflow-visible">
        <table class="w-full text-left text-sm print:text-[10px]">
            <thead class="bg-surface text-xs font-semibold text-muted print:text-[9px]">
                <tr class="align-bottom">
                    <th class="px-3 py-2.5 uppercase tracking-wide">No</th>
                    <th class="px-3 py-2.5 uppercase tracking-wide">NIM</th>
                    <th class="px-3 py-2.5 uppercase tracking-wide">Nama</th>
                    @foreach ($recap->sessions as $session)
                        <th class="min-w-24 px-2 py-2.5 text-center font-normal" title="{{ $session->scenario->title }}">
                            <span class="block font-semibold text-ink-2">S{{ $loop->iteration }}</span>{{ $session->starts_at->translatedFormat('d M') }}
                        </th>
                    @endforeach
                    <th class="bg-primary-50 px-3 py-2.5 text-right uppercase tracking-wide text-primary-700">Nilai praktikum</th>
                    @foreach ($recap->cpmks as $cpmk)
                        <th class="px-2 py-2.5 text-right whitespace-nowrap" title="{{ $cpmk->description }}">{{ $cpmk->code }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($recap->rows as $row)
                    <tr class="break-inside-avoid">
                        <td class="px-3 py-2 text-muted">{{ $row['no'] }}</td>
                        <td class="px-3 py-2 font-mono text-xs whitespace-nowrap">{{ $row['nim'] ?? '–' }}</td>
                        <td class="px-3 py-2 font-semibold whitespace-nowrap text-ink">{{ $row['name'] }}</td>
                        @foreach ($row['scores'] as $score)
                            <td @class(['px-2 py-2 text-center tabular-nums', 'text-muted' => $score === null])>{{ $n($score) }}</td>
                        @endforeach
                        <td class="bg-primary-50/60 px-3 py-2 text-right font-display font-extrabold tabular-nums text-primary">{{ $n($row['practicum']) }}</td>
                        @foreach ($row['cpmk'] as $average)
                            <td @class(['px-2 py-2 text-right tabular-nums', 'text-muted' => $average === null])>{{ $n($average) }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ 4 + $recap->sessions->count() + $recap->cpmks->count() }}" class="px-3 py-4 text-center text-sm text-muted">Belum ada mahasiswa di kelas ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($recap->sessions->isNotEmpty())
        <ul class="mt-2 grid gap-x-6 gap-y-0.5 text-xs text-muted sm:grid-cols-2">
            @foreach ($recap->sessions as $session)
                <li><strong class="text-ink-2">S{{ $loop->iteration }}</strong> {{ $session->starts_at->translatedFormat('d M Y') }} · {{ $session->scenario->title }}</li>
            @endforeach
        </ul>
    @endif
    <p class="mt-2 text-xs text-muted">Nilai praktikum = rata-rata nilai sesi yang sudah dinilai, tanpa bobot. "–" = belum dinilai atau tidak diikuti. Rata-rata kelas, tertinggi, dan terendah dihitung dari nilai praktikum.</p>
</section>
