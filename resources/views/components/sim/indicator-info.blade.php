{{-- Ikon (i): definisi, rumus, satuan, sumber, dan nilai acuan indikator dari kamus U-03. --}}
@props(['key'])

@php($i = \App\Simulation\Reports\IndicatorCatalog::get($key))

<flux:tooltip toggleable position="bottom">
    <button type="button" class="inline-grid size-7 place-items-center rounded-full text-muted hover:bg-primary-50 hover:text-primary" aria-label="Definisi {{ $i['name'] }}">
        <flux:icon.information-circle class="size-4" />
    </button>
    <flux:tooltip.content class="max-w-xs text-left">
        <p class="font-semibold">{{ $i['name'] }}</p>
        <p class="mt-1">{{ $i['definition'] }}</p>
        <p class="mt-1"><span class="opacity-75">Rumus:</span> {{ $i['formula'] }}</p>
        <p class="mt-1"><span class="opacity-75">Satuan:</span> {{ $i['unit'] }} · <span class="opacity-75">Sumber:</span> {{ $i['source'] }}</p>
        @if ($i['reference'])<p class="mt-1"><span class="opacity-75">Acuan:</span> {{ $i['reference'] }}</p>@endif
    </flux:tooltip.content>
</flux:tooltip>
