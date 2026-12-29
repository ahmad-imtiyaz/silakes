@php($class = $recap->class)
@php($n = fn ($v) => \App\Grading\GradeRecap::number($v))
<x-print.document title="Rekap Nilai Kelas & CPMK" landscape>
    <dl class="mb-5 grid grid-cols-2 gap-x-8 gap-y-1 text-sm sm:grid-cols-4">
        <div class="col-span-2"><dt class="text-xs text-muted">Mata kuliah</dt><dd class="font-semibold">{{ $class->course->code }} {{ $class->course->name }}</dd></div>
        <div><dt class="text-xs text-muted">Kelas</dt><dd class="font-semibold">{{ $class->name }}</dd></div>
        <div><dt class="text-xs text-muted">Semester</dt><dd class="font-semibold">{{ $class->academicTerm->name ?? '–' }}</dd></div>
        <div class="col-span-2"><dt class="text-xs text-muted">Dosen pengampu</dt><dd class="font-semibold">{{ $class->lecturer->name }}</dd></div>
        <div class="col-span-2"><dt class="text-xs text-muted">Ringkasan</dt><dd class="font-semibold">
            {{ $recap->stats['graded_students'] }} dari {{ $recap->stats['students'] }} mahasiswa dinilai · {{ $recap->stats['graded_sessions'] }} dari {{ $recap->stats['sessions'] }} sesi ·
            rata-rata kelas {{ $n($recap->stats['average']) }} · tertinggi {{ $n($recap->stats['max']) }} · terendah {{ $n($recap->stats['min']) }}
        </dd></div>
    </dl>

    @include('grading._class-recap', ['recap' => $recap])

    <div class="mt-10 flex justify-end text-xs text-ink-2">
        <div class="w-56 border-t border-ink-2 pt-1 text-center">{{ $class->lecturer->name }}<br><span class="text-muted">Dosen pengampu</span></div>
    </div>
</x-print.document>
