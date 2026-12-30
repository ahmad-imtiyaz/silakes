<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <title>@yield('title') - {{ config('app.name') }}</title>
        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        @vite(['resources/css/app.css'])
    </head>
    <body class="grid min-h-svh place-items-center bg-surface px-6">
        <main class="card w-full max-w-lg p-10 text-center">
            {{-- REKA, maskot Adminkes, menemani di halaman kesalahan --}}
            <div class="relative mx-auto flex w-fit items-end gap-1">
                <img src="{{ asset('images/reka/reka-kecil.webp') }}" alt="REKA, maskot Adminkes" class="h-44 w-auto" width="156" height="176">
                <div class="reka-bubble mb-24 max-w-44 rounded-2xl border border-line bg-white px-3 py-2 text-left text-[13px] leading-snug text-ink-2 shadow-card" data-tail="left" style="--tail-y: 16px">
                    @yield('reka')
                </div>
            </div>
            <p class="mt-6 font-display text-sm font-bold tracking-widest text-primary">@yield('code')</p>
            <h1 class="mt-1 text-2xl font-extrabold text-primary-900">@yield('title')</h1>
            <p class="mt-2 text-sm text-muted">@yield('message')</p>
            <div class="mt-6 flex justify-center gap-2">
                <a href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}" class="inline-flex min-h-10 items-center rounded-xl border border-line px-4 text-sm font-semibold text-ink-2 hover:bg-surface">Kembali</a>
                <a href="{{ url('/') }}" class="inline-flex min-h-10 items-center rounded-xl bg-primary px-4 text-sm font-semibold text-white hover:bg-primary-700">Ke beranda</a>
            </div>
        </main>
    </body>
</html>
