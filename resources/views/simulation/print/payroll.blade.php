{{-- Daftar gaji DG- (langkah 24-5): baris per pegawai + beban per pusat biaya. Angka = layar = ekspor. --}}
<x-sim.print :title="$table->title" :facility="$facility" wide footer="Daftar gaji latihan pegawai fiktif; tidak ada gaji yang benar-benar dibayarkan.">
    <style>@page { size: A4 landscape; margin: 12mm; } .payroll-sheet table { font-size: 10px; } .payroll-sheet th, .payroll-sheet td { padding-right: 6px; }</style>
    <div class="mb-4 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-primary-900">Daftar Gaji</h1>
            <div class="mt-1 font-mono text-sm font-semibold">{{ $payroll->payroll_number }}</div>
            <p class="mt-1 max-w-2xl text-xs text-muted">{{ $table->description }}</p>
        </div>
        <div class="text-right text-sm">
            <div class="text-xs text-muted">Bulan gaji</div>
            <div class="font-semibold">{{ $payroll->period->translatedFormat('F Y') }}</div>
            <div class="mt-1 text-xs">{{ $payroll->status->label() }}</div>
        </div>
    </div>

    <dl class="mb-4 grid grid-cols-3 gap-3 rounded-xl bg-surface p-4 text-sm">
        @foreach ($table->meta as $label => $value)
            @continue(in_array($label, ['Nomor', 'Bulan gaji', 'Status'], true))
            <div><dt class="text-xs text-muted">{{ $label }}</dt><dd class="font-semibold">{{ $value }}</dd></div>
        @endforeach
    </dl>

    <div class="payroll-sheet">
        @foreach ($table->sections as $section)
            <x-finance.report-section :section="$section" print />
        @endforeach
    </div>

    <div class="mt-10 grid grid-cols-2 gap-8 text-center text-xs">
        <div>
            <div class="text-muted">Disusun</div>
            <div class="mt-14 font-semibold">{{ $payroll->preparer?->name ?? '(.................................)' }}</div>
            <div class="text-muted">{{ $roles['preparer'] ?? 'Bagian Keuangan' }} (peran simulasi)</div>
        </div>
        <div>
            <div class="text-muted">Disetujui</div>
            <div class="mt-14 font-semibold">{{ $payroll->isApproved() ? ($payroll->decider?->name ?? '–') : '(.................................)' }}</div>
            <div class="text-muted">{{ $roles['decider'] ?? 'Pemberi Persetujuan' }} (peran simulasi){{ $payroll->decided_at && $payroll->isApproved() ? ' · '.$payroll->decided_at->translatedFormat('d M Y') : '' }}</div>
        </div>
    </div>
</x-sim.print>
