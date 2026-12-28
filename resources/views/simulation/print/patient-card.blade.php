<x-sim.print :title="$title" :facility="$facility" footer="Kartu latihan, tidak berlaku untuk berobat.">
    <h1 class="mb-1 font-display text-2xl font-extrabold text-primary-900">Kartu Identitas Berobat</h1>
    <p class="mb-6 text-sm text-muted">Diberikan saat pasien pertama kali terdaftar. Nomor rekam medis di kartu ini dipakai di setiap kunjungan berikutnya.</p>

    {{-- Ukuran kartu mengikuti kartu identitas standar (85,6 × 54 mm). --}}
    <div class="mx-auto overflow-hidden rounded-2xl border-2 border-primary-200 bg-white shadow-sm print:shadow-none" style="width: 85.6mm; height: 54mm;">
        <div class="flex items-center gap-2 bg-primary-900 px-3 py-1.5 text-white">
            <img src="{{ site_image($facility?->logoSlot() ?? 'logo-rs-simulasi') }}" alt="" class="size-6 rounded-full bg-white p-0.5" width="24" height="24">
            <div class="min-w-0 leading-tight">
                <div class="truncate text-[10px] font-extrabold">{{ $facility?->name ?? 'Fasilitas simulasi' }}</div>
                <div class="text-[7px] uppercase tracking-wide text-primary-200">Kartu berobat · simulasi</div>
            </div>
        </div>
        <div class="space-y-1 px-3 pt-2 text-[9px] leading-tight">
            <div class="text-[7px] uppercase tracking-wide text-muted">No. rekam medis</div>
            <div class="font-mono text-base font-extrabold tracking-wider text-primary-800">{{ $patient->rm_number }}</div>
            <div class="truncate text-[11px] font-bold text-ink">{{ $patient->name }}</div>
            <div class="flex gap-3 text-ink-2">
                <span>{{ $patient->birth_date->translatedFormat('d M Y') }}</span>
                <span>{{ $patient->sex->label() }}</span>
            </div>
            <div class="truncate text-ink-2">{{ $patient->defaultPayer?->name ?? 'Umum' }}@if ($patient->jkn_number) · <span class="font-mono">{{ $patient->jkn_number }}</span>@endif</div>
        </div>
        <div class="mt-1 bg-warning-bg px-3 py-0.5 text-center text-[6.5px] font-extrabold tracking-wide text-warning-text">DATA SIMULASI – BUKAN DATA PASIEN NYATA</div>
    </div>

    <dl class="mt-8 grid grid-cols-2 gap-4 rounded-xl bg-surface p-4 text-sm">
        <div><dt class="text-xs text-muted">NIK (fiktif)</dt><dd class="font-mono font-semibold">{{ $patient->nik ?? '–' }}</dd></div>
        <div><dt class="text-xs text-muted">Telepon</dt><dd class="font-semibold">{{ $patient->phone ?? '–' }}</dd></div>
        <div class="col-span-2"><dt class="text-xs text-muted">Alamat</dt><dd class="font-semibold">{{ $patient->address ?? '–' }}</dd></div>
        <div><dt class="text-xs text-muted">Terdaftar sejak</dt><dd class="font-semibold">{{ $patient->created_at?->translatedFormat('d M Y') ?? '–' }}</dd></div>
    </dl>
    <p class="mt-4 text-xs text-muted">Pesan untuk pasien: bawa kartu ini setiap berobat dan sebutkan nomor rekam medis di loket pendaftaran.</p>
</x-sim.print>
