{{-- Tata letak dokumen cetak akademik (bukan data simulasi), mis. rekap nilai. --}}
@props(['title', 'subtitle' => null, 'landscape' => false])
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <title>{{ $title }} - {{ config('app.name') }}</title>
        @fonts
        @vite(['resources/css/app.css'])
        <style>
            @page { size: A4 {{ $landscape ? 'landscape' : 'portrait' }}; margin: 12mm; }
            @media print { .no-print { display: none !important; } body { background: #fff !important; } }
        </style>
    </head>
    <body class="bg-surface text-ink">
        <div class="no-print sticky top-0 z-10 flex items-center justify-center gap-3 border-b border-line bg-white px-4 py-3">
            <button type="button" onclick="window.print()" class="inline-flex min-h-9 items-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-white hover:bg-primary-700">Cetak / simpan PDF</button>
            <button type="button" onclick="window.close()" class="inline-flex min-h-9 items-center rounded-lg border border-line px-4 text-sm font-semibold text-ink-2 hover:bg-surface">Tutup</button>
        </div>

        <main class="mx-auto my-6 {{ $landscape ? 'max-w-6xl' : 'max-w-3xl' }} rounded-2xl border border-line bg-white p-8 print:my-0 print:max-w-none print:rounded-none print:border-0 print:p-0">
            <header class="mb-6 flex items-center justify-between gap-4 border-b border-line pb-4">
                <div class="flex items-center gap-3">
                    <img src="{{ site_image('logo-silakes') }}" alt="" class="size-11" width="44" height="44">
                    <div>
                        <div class="font-display text-lg font-extrabold text-primary-900">{{ $title }}</div>
                        <div class="text-xs text-muted">{{ $subtitle ?? config('app.name').' · Laboratorium Administrasi Kesehatan' }}</div>
                    </div>
                </div>
                <div class="text-right text-xs text-muted">Dicetak {{ now()->translatedFormat('d M Y H:i') }}</div>
            </header>

            {{ $slot }}
        </main>
    </body>
</html>
