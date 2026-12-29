<x-print.document title="Laporan Semester Praktikum Laboratorium" :subtitle="config('app.name').' · Semester '.$report->term->name.' · '.$report->period()" landscape>
    @include('grading._semester-report', ['report' => $report])
    <div class="mt-10 flex justify-end text-xs text-ink-2">
        <div class="w-56 border-t border-ink-2 pt-1 text-center">Kepala Laboratorium</div>
    </div>
</x-print.document>
