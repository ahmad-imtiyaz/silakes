{{-- Laporan SDM U-05A (rekap hadir/cuti/lembur, laporan SDM per periode). Angka = layar = ekspor. --}}
<x-sim.print :title="$table->title" :facility="$facility" wide footer="Laporan latihan fasilitas fiktif dengan pegawai fiktif, bukan laporan kepegawaian resmi.">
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

    @if ($signers)
        <div class="mt-10 grid grid-cols-2 gap-8 text-center text-xs">
            <div>
                <div class="text-muted">{{ $signers[0] }}</div>
                <div class="mt-14 font-semibold">{{ $signers[1] }}</div>
                <div class="text-muted">{{ $signers[2] }} (peran simulasi)</div>
            </div>
            <div>
                <div class="text-muted">Mengetahui</div>
                <div class="mt-14 font-semibold">(.................................)</div>
                <div class="text-muted">Pimpinan (peran simulasi)</div>
            </div>
        </div>
    @endif
</x-sim.print>
