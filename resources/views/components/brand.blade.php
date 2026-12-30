@props([
    // light = di atas latar terang (lambang asli, teks biru tua); dark = di atas latar ungu tua (lambang terang, teks putih)
    'tone' => 'light',
    // sm = navbar & sidebar (subjudul pendek), lg = login & footer (subjudul lengkap seperti logo panjang)
    'size' => 'sm',
])

@php
    $dark = $tone === 'dark';
    $lg = $size === 'lg';
    $mark = $dark ? asset('images/logo-silakes-terang.png') : site_image('logo-silakes');
@endphp

<span {{ $attributes->class(['inline-flex items-center', $lg ? 'gap-3.5' : 'gap-2.5']) }}>
    <img src="{{ $mark }}" alt="" @class(['shrink-0', $lg ? 'size-14' : 'size-11']) width="{{ $lg ? 56 : 44 }}" height="{{ $lg ? 56 : 44 }}">
    <span class="leading-none">
        <span @class([
            'block font-sans font-extrabold tracking-[0.06em]',
            $lg ? 'text-[2rem]' : 'text-xl',
            $dark ? 'text-white' : 'text-brand-navy',
        ])>{{ config('app.name') }}</span>
        @if ($lg)
            <span @class(['mt-1.5 flex items-center gap-x-2 whitespace-nowrap text-[10.5px] font-medium tracking-[0.08em] uppercase', $dark ? 'text-primary-100' : 'text-brand-navy'])>
                <span>Laboratorium Administrasi Kesehatan</span>
                <span @class(['h-3 w-px', $dark ? 'bg-primary-200/60' : 'bg-brand-navy/40']) aria-hidden="true"></span>
                <span @class(['font-semibold', $dark ? 'text-brand-coral' : 'text-brand-red'])>Universitas Ivet</span>
            </span>
        @else
            <span @class(['mt-1 block text-[11px] whitespace-nowrap', $dark ? 'text-primary-200' : 'text-muted'])>Lab Administrasi Kesehatan</span>
        @endif
    </span>
</span>
