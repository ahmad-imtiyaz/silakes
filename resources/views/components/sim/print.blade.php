{{-- Tata letak dokumen cetak simulasi. Label simulasi wajib di atas dan bawah (AGENT.md §2.2). --}}
@props(['title', 'facility' => null, 'footer' => 'Dokumen latihan, tidak berlaku sebagai bukti pembayaran.', 'wide' => false])
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <title>{{ $title }} - {{ config('app.name') }}</title>
        @fonts
        @vite(['resources/css/app.css'])
        <style>
            @page { size: A4; margin: 14mm; }
            @media print { .no-print { display: none !important; } body { background: #fff !important; } }
        </style>
    </head>
    <body class="bg-surface text-ink">
        <div class="no-print sticky top-0 z-10 flex items-center justify-center gap-3 border-b border-line bg-white px-4 py-3">
            <button type="button" onclick="window.print()" class="inline-flex min-h-9 items-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-white hover:bg-primary-700">Cetak / simpan PDF</button>
            <button type="button" onclick="window.close()" class="inline-flex min-h-9 items-center rounded-lg border border-line px-4 text-sm font-semibold text-ink-2 hover:bg-surface">Tutup</button>
        </div>

        <main class="mx-auto my-6 {{ $wide ? 'max-w-5xl' : 'max-w-3xl' }} rounded-2xl border border-line bg-white p-8 print:my-0 print:max-w-none print:rounded-none print:border-0 print:p-0">
            <div class="mb-6 rounded-lg border-2 border-warning bg-warning-bg px-4 py-2 text-center text-xs font-extrabold tracking-wide text-warning-text">DATA SIMULASI – BUKAN DATA PASIEN NYATA</div>

            <header class="mb-6 flex items-center justify-between gap-4 border-b border-line pb-4">
                <div class="flex items-center gap-3">
                    <img src="{{ site_image($facility?->logoSlot() ?? 'logo-rs-simulasi') }}" alt="" class="size-12" width="48" height="48">
                    <div>
                        <div class="font-display text-lg font-extrabold text-primary-900">{{ $facility?->name ?? 'Fasilitas simulasi' }}</div>
                        <div class="text-xs text-muted">Fasilitas fiktif untuk praktikum · {{ config('app.name') }}</div>
                    </div>
                </div>
                <div class="text-right text-xs text-muted">Dicetak {{ now()->translatedFormat('d M Y H:i') }}</div>
            </header>

            {{ $slot }}

            <div class="mt-8 border-t border-line pt-3 text-center text-[11px] font-bold tracking-wide text-warning-text">DATA SIMULASI – BUKAN DATA PASIEN NYATA · {{ $footer }}</div>
        </main>
    </body>
</html>
