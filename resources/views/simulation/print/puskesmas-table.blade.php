{{-- Dokumen U-06 berbentuk tabel (profil ringkas, lembar evaluasi & RTL). Angka = layar = ekspor. --}}
<x-sim.print :title="$table->title" :facility="$facility" wide footer="Dokumen latihan Puskesmas fiktif dengan sasaran fiktif, bukan laporan resmi.">
    <div class="mb-4">
        <h1 class="font-display text-2xl font-extrabold text-primary-900">{{ $table->title }}</h1>
        <p class="mt-1 text-xs text-muted">{{ $table->description }}</p>
    </div>

    <dl class="mb-4 grid grid-cols-2 gap-3 rounded-xl bg-surface p-4 text-sm sm:grid-cols-3">
        @foreach ($table->meta as $label => $value)
            <div><dt class="text-xs text-muted">{{ $label }}</dt><dd class="font-semibold">{{ $value }}</dd></div>
        @endforeach
    </dl>

    @foreach ($table->sections as $section)
        <x-finance.report-section :section="$section" print />
    @endforeach

    <div class="mt-10 grid grid-cols-2 gap-8 text-center text-xs">
        <div>
            <div class="text-muted">Disusun oleh</div>
            <div class="mt-14 font-semibold">(.................................)</div>
            <div class="text-muted">{{ $preparer }} (peran simulasi)</div>
        </div>
        <div>
            <div class="text-muted">Mengetahui</div>
            <div class="mt-14 font-semibold">(.................................)</div>
            <div class="text-muted">Kepala Puskesmas (peran simulasi)</div>
        </div>
    </div>
</x-sim.print>
