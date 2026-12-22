@php($session = $recap->session)
@php($class = $session->practicumClass)
@php($n = fn ($v) => \App\Grading\GradeRecap::number($v))
<x-print.document title="Rekap Nilai Praktikum" landscape>
    <dl class="mb-5 grid grid-cols-2 gap-x-8 gap-y-1 text-sm sm:grid-cols-3">
        <div><dt class="text-xs text-muted">Mata kuliah</dt><dd class="font-semibold">{{ $class->course->code }} {{ $class->course->name }}</dd></div>
        <div><dt class="text-xs text-muted">Kelas</dt><dd class="font-semibold">{{ $class->name }}</dd></div>
        <div><dt class="text-xs text-muted">Dosen</dt><dd class="font-semibold">{{ $class->lecturer->name }}</dd></div>
        <div class="col-span-2"><dt class="text-xs text-muted">Skenario</dt><dd class="font-semibold">{{ $session->scenario->title }}</dd></div>
        <div><dt class="text-xs text-muted">Tanggal sesi</dt><dd class="font-semibold">{{ $session->starts_at->translatedFormat('d M Y') }}</dd></div>
    </dl>

    @include('grading._recap-table', ['recap' => $recap])

    <div class="mt-5 grid gap-6 text-xs text-ink-2 sm:grid-cols-2">
        <div>
            <div class="font-bold text-primary-800">Kriteria</div>
            <ul class="mt-1 space-y-0.5">
                @foreach ($recap->criteria as $criterion)
                    <li>K{{ $loop->iteration }} {{ $criterion->name }} ({{ $n((float) $criterion->weight) }}%)</li>
                @endforeach
            </ul>
            <p class="mt-2 text-muted">Nilai akhir = jumlah (skor ÷ skor maksimal × bobot).</p>
        </div>
        <div>
            <div class="font-bold text-primary-800">Ringkasan</div>
            <p class="mt-1">Dinilai {{ $recap->stats['graded'] }} dari {{ $recap->stats['students'] }} mahasiswa · rata-rata {{ $n($recap->stats['average']) }} · tertinggi {{ $n($recap->stats['max']) }} · terendah {{ $n($recap->stats['min']) }}</p>
            <div class="mt-10 w-56 border-t border-ink-2 pt-1 text-center">{{ $class->lecturer->name }}<br><span class="text-muted">Dosen pengampu</span></div>
        </div>
    </div>
</x-print.document>
