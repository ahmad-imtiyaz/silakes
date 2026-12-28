<x-sim.print :title="$doc->title" :facility="$facility" wide footer="Laporan latihan dari data fiktif ruang simulasi, bukan laporan resmi fasilitas mana pun.">
    <h1 class="font-display text-2xl font-extrabold text-primary-900">{{ $doc->title }}</h1>
    <dl class="mb-6 mt-2 grid grid-cols-2 gap-x-6 gap-y-1 text-sm sm:grid-cols-3">
        <div><dt class="inline text-muted">Jenis:</dt> <dd class="inline">{{ $doc->type->label() }}</dd></div>
        <div><dt class="inline text-muted">Periode:</dt> <dd class="inline">{{ $doc->labels['period'] }}</dd></div>
        @if ($doc->type->usesUnitAndPayerFilters())
            <div><dt class="inline text-muted">Unit:</dt> <dd class="inline">{{ $doc->labels['unit'] }}</dd></div>
            <div><dt class="inline text-muted">Penjamin:</dt> <dd class="inline">{{ $doc->labels['payer'] }}</dd></div>
        @endif
        <div class="col-span-2 sm:col-span-3"><dt class="inline text-muted">Sumber data:</dt> <dd class="inline">{{ $doc->labels['source'] }}</dd></div>
        <div class="col-span-2"><dt class="inline text-muted">Status:</dt> <dd class="inline">{{ $doc->status }}</dd></div>
        @if ($doc->generatedBy)<div><dt class="inline text-muted">Disusun:</dt> <dd class="inline">{{ $doc->generatedBy }}</dd></div>@endif
    </dl>

    <h2 class="mb-3 text-base font-bold">{{ $doc->table->title }}</h2>
    <x-sim.report-table :table="$doc->table" print />

    @if ($doc->notes)
        <div class="mt-6 rounded-lg border border-line p-4">
            <h3 class="text-sm font-bold">Catatan analisis</h3>
            <p class="mt-1 whitespace-pre-line text-sm">{{ $doc->notes }}</p>
        </div>
    @endif
</x-sim.print>
