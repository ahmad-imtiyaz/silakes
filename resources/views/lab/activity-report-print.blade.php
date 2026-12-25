<x-print.document title="Laporan Kegiatan Laboratorium" :subtitle="config('app.name').' · Periode '.$report->label()">
    @include('lab._activity-report', ['report' => $report])
    <div class="mt-10 flex justify-between gap-6 text-xs text-ink-2">
        <div class="w-56 border-t border-ink-2 pt-1 text-center">Laboran</div>
        <div class="w-56 border-t border-ink-2 pt-1 text-center">Kepala Laboratorium</div>
    </div>
</x-print.document>
