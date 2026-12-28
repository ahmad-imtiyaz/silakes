<x-sim.print :title="$doc->title" :facility="$facility" wide footer="Laporan latihan dari data fiktif ruang simulasi, bukan laporan resmi fasilitas mana pun.">
    <h1 class="font-display text-2xl font-extrabold text-primary-900">{{ $doc->title }}</h1>
    <dl class="mb-6 mt-2 grid grid-cols-2 gap-x-6 gap-y-1 text-sm sm:grid-cols-3">
        <div><dt class="inline text-muted">Jenis:</dt> <dd class="inline">{{ $doc->type->label() }}</dd></div>
        <div><dt class="inline text-muted">Periode:</dt> <dd class="inline">{{ $doc->labels['period'] }}</dd></div>
        @if ($doc->type === \App\Enums\ReportType::ProgramCoverage)
            <div class="col-span-2 sm:col-span-3"><dt class="inline text-muted">Program &amp; indikator:</dt> <dd class="inline">{{ $doc->labels['program'] }}</dd></div>
            <div><dt class="inline text-muted">Desa/kelurahan:</dt> <dd class="inline">{{ $doc->labels['region'] }}</dd></div>
            <div class="col-span-2"><dt class="inline text-muted">Sumber data:</dt> <dd class="inline">Register sasaran dan peserta kegiatan program (U-06)</dd></div>
        @else
            @if ($doc->type->usesUnitAndPayerFilters())
                <div><dt class="inline text-muted">Unit:</dt> <dd class="inline">{{ $doc->labels['unit'] }}</dd></div>
                <div><dt class="inline text-muted">Penjamin:</dt> <dd class="inline">{{ $doc->labels['payer'] }}</dd></div>
            @endif
            <div class="col-span-2 sm:col-span-3"><dt class="inline text-muted">Sumber data:</dt> <dd class="inline">{{ $doc->labels['source'] }}</dd></div>
        @endif
        <div class="col-span-2"><dt class="inline text-muted">Status:</dt> <dd class="inline">{{ $doc->status }}</dd></div>
        @if ($doc->generatedBy)<div><dt class="inline text-muted">Disusun:</dt> <dd class="inline">{{ $doc->generatedBy }}</dd></div>@endif
    </dl>

    <h2 class="mb-3 text-base font-bold">{{ $doc->table->title }}</h2>
    <x-sim.report-table :table="$doc->table" print />

    @if ($doc->checks !== [])
        <h3 class="mb-2 mt-6 text-sm font-bold">Pemeriksaan kelengkapan angka dan penyebut (V-1–V-5)</h3>
        <x-sim.program-checks :checks="$doc->checks" print />
    @endif

    @if ($doc->notes)
        <div class="mt-6 rounded-lg border border-line p-4">
            <h3 class="text-sm font-bold">{{ $doc->type === \App\Enums\ReportType::ProgramCoverage ? 'Catatan laporan' : 'Catatan analisis' }}</h3>
            <p class="mt-1 whitespace-pre-line text-sm">{{ $doc->notes }}</p>
        </div>
    @endif

    @if ($doc->type === \App\Enums\ReportType::ProgramCoverage)
        <div class="mt-10 grid grid-cols-2 gap-8 text-center text-sm">
            <div>Mengetahui,<br>Kepala Puskesmas<div class="mt-16 border-t border-line pt-1 text-muted">(nama &amp; paraf, fiktif)</div></div>
            <div>Disusun oleh,<br>Pengelola Data<div class="mt-16 border-t border-line pt-1">{{ $doc->generatedBy ?? '(nama & paraf, fiktif)' }}</div></div>
        </div>
    @endif
</x-sim.print>
