{{-- Lembar penilaian kinerja (U-05A pengembangan: kinerja). --}}
@php($employee = $review->employee)
<x-sim.print :title="'Penilaian Kinerja '.$review->review_number" :facility="$facility" footer="Lembar penilaian kinerja latihan; pegawai fiktif. Bobot dan predikat buatan sendiri.">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-primary-900">Lembar Penilaian Kinerja</h1>
            <div class="mt-1 text-lg font-semibold">{{ $employee->name }}</div>
            <div class="font-mono text-sm text-muted">{{ $review->review_number }} · {{ $employee->employee_number }}</div>
        </div>
        <div class="text-right text-sm">
            <div class="text-xs text-muted">Status</div>
            <div class="font-semibold">{{ $review->status->label() }}</div>
        </div>
    </div>

    <dl class="mb-6 grid grid-cols-3 gap-4 rounded-xl bg-surface p-4 text-sm">
        <div><dt class="text-xs text-muted">Jabatan · unit</dt><dd class="font-semibold">{{ $employee->position }} · {{ $employee->serviceUnit?->name }}</dd></div>
        <div><dt class="text-xs text-muted">Periode</dt><dd class="font-semibold">{{ $review->period_start->translatedFormat('d M Y') }} – {{ $review->period_end->translatedFormat('d M Y') }}</dd></div>
        <div><dt class="text-xs text-muted">Sumber sasaran</dt><dd class="font-semibold">{{ $review->jobDescription ? $review->jobDescription->job_number.' versi '.$review->jobDescription->version : '–' }}</dd></div>
    </dl>

    <section class="mb-5 break-inside-avoid">
        <h2 class="mb-1 text-sm font-extrabold text-primary-900">Sasaran kerja</h2>
        <table class="w-full table-fixed text-left text-sm">
            <thead class="border-b border-ink text-xs text-muted"><tr><th class="w-8 py-1">No.</th><th class="py-1">Sasaran</th><th class="w-20 py-1 text-right">Target</th><th class="w-20 py-1 text-right">Realisasi</th><th class="w-20 py-1 text-right">Capaian</th></tr></thead>
            <tbody class="divide-y divide-line">
                @foreach ($review->goals as $goal)
                    <tr>
                        <td class="py-1.5">{{ $goal->position }}</td>
                        <td class="py-1.5">{{ $goal->description }}{{ $goal->output_unit ? ' ('.$goal->output_unit.')' : '' }}</td>
                        <td class="py-1.5 text-right">{{ angka((float) $goal->target, 2) }}</td>
                        <td class="py-1.5 text-right">{{ $goal->actual !== null ? angka((float) $goal->actual, 2) : '–' }}</td>
                        <td class="py-1.5 text-right">{{ $goal->achievement() !== null ? angka($goal->achievement(), 2) : '–' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>

    <section class="mb-5 break-inside-avoid">
        <h2 class="mb-1 text-sm font-extrabold text-primary-900">Nilai kinerja</h2>
        @if ($review->components)
            <table class="w-full table-fixed text-left text-sm">
                <thead class="border-b border-ink text-xs text-muted"><tr><th class="w-40 py-1">Komponen</th><th class="w-16 py-1 text-right">Bobot</th><th class="w-20 py-1 text-right">Dipakai</th><th class="w-16 py-1 text-right">Nilai</th><th class="py-1 pl-3">Data sumber</th></tr></thead>
                <tbody class="divide-y divide-line">
                    @foreach ($review->components as $component)
                        <tr>
                            <td class="py-1.5">{{ $component['code'] }} {{ $component['label'] }}</td>
                            <td class="py-1.5 text-right">{{ angka((float) $component['weight']) }}%</td>
                            <td class="py-1.5 text-right">{{ $component['effective_weight'] !== null ? angka((float) $component['effective_weight'], 2).'%' : '–' }}</td>
                            <td class="py-1.5 text-right">{{ $component['score'] !== null ? angka((float) $component['score'], 2) : '–' }}</td>
                            <td class="py-1.5 pl-3 text-xs">{{ $component['detail'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="border-t border-ink font-semibold"><tr><td class="py-1.5" colspan="3">Nilai akhir · predikat</td><td class="py-1.5 text-right">{{ angka((float) $review->score, 2) }}</td><td class="py-1.5 pl-3">{{ $review->rating?->label() }}</td></tr></tfoot>
            </table>
        @else
            <p class="text-sm text-muted">Nilai dihitung dan dibekukan saat penilaian diajukan ke pegawai.</p>
        @endif
    </section>

    <section class="mb-5 grid grid-cols-2 gap-6 text-sm">
        <div>
            <h2 class="mb-1 text-sm font-extrabold text-primary-900">Rencana pengembangan</h2>
            @if ($review->developmentTopics() === [])
                <p class="text-muted">Tidak ada.</p>
            @else
                <ul class="list-disc pl-5">@foreach ($review->developmentTopics() as $topic)<li>{{ $topic }}</li>@endforeach</ul>
            @endif
        </div>
        <div>
            <h2 class="mb-1 text-sm font-extrabold text-primary-900">Tanggapan pegawai</h2>
            <p>{{ $review->employee_response?->label() ?? 'Belum ditanggapi' }}{{ $review->response_note ? ': '.$review->response_note : '' }}</p>
            @if ($review->decision_note && $review->isFinalized())<p class="mt-1">Catatan penetapan: {{ $review->decision_note }}</p>@endif
        </div>
    </section>

    <div class="grid grid-cols-3 gap-8 pt-6 text-center text-sm">
        <div><div class="text-xs text-muted">Pegawai</div><div class="mt-12 border-t border-line pt-1 font-semibold">{{ $employee->name }}</div></div>
        <div><div class="text-xs text-muted">Kepala Unit (penilai)</div><div class="mt-12 border-t border-line pt-1 font-semibold">{{ $review->preparer?->name ?? ' ' }}</div></div>
        <div><div class="text-xs text-muted">Bagian SDM (penetapan)</div><div class="mt-12 border-t border-line pt-1 font-semibold">{{ $review->finalizer?->name ?? ' ' }}</div></div>
    </div>
</x-sim.print>
