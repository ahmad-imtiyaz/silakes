{{-- Surat keterangan kerja SKK- (U-05A pengembangan: akhir masa kerja). --}}
@php($employee = $ending->employee)
<x-sim.print :title="'Surat Keterangan Kerja '.$ending->certificate_number" :facility="$facility" footer="Surat keterangan kerja latihan; pegawai fiktif, tidak berlaku sebagai dokumen resmi.">
    <div class="mb-8 text-center">
        <h1 class="font-display text-2xl font-extrabold text-primary-900">Surat Keterangan Kerja</h1>
        <div class="font-mono text-sm text-muted">Nomor {{ $ending->certificate_number }}</div>
        <div class="mt-2 inline-block rounded border-2 border-danger px-3 py-0.5 text-xs font-extrabold tracking-widest text-danger-text">SIMULASI</div>
    </div>

    <p class="mb-4 text-sm">Yang bertanda tangan di bawah ini menerangkan bahwa:</p>
    <dl class="mb-6 grid grid-cols-[12rem_1fr] gap-y-2 text-sm">
        <dt class="text-muted">Nama</dt><dd class="font-semibold">{{ $employee->name }}</dd>
        <dt class="text-muted">Nomor pegawai</dt><dd class="font-semibold">{{ $employee->employee_number }}</dd>
        <dt class="text-muted">Profesi · jabatan terakhir</dt><dd class="font-semibold">{{ $employee->profession }} · {{ $employee->position }}</dd>
        <dt class="text-muted">Unit kerja terakhir</dt><dd class="font-semibold">{{ $employee->serviceUnit?->name }}</dd>
        <dt class="text-muted">Masa kerja</dt><dd class="font-semibold">{{ $employee->started_on?->translatedFormat('d M Y') ?? '–' }} – {{ $ending->last_working_day->translatedFormat('d M Y') }}</dd>
        <dt class="text-muted">Sebab berakhir</dt><dd class="font-semibold">{{ $ending->kind->label() }}</dd>
    </dl>
    <p class="mb-10 text-sm">telah bekerja di {{ $facility?->name ?? 'fasilitas simulasi' }} dan telah menyelesaikan seluruh daftar periksa keluar ({{ $ending->ending_number }}). Surat ini dibuat untuk dipergunakan sebagaimana mestinya dalam latihan praktikum.</p>

    <div class="ml-auto w-64 text-center text-sm">
        <div class="text-xs text-muted">Bagian SDM, {{ $ending->completed_at?->translatedFormat('d M Y') }}</div>
        <div class="mt-14 border-t border-line pt-1 font-semibold">{{ $ending->completer?->name ?? ' ' }}</div>
    </div>
</x-sim.print>
