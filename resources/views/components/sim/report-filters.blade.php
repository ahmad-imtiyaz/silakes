{{-- Saringan U-03 dalam satu baris di atas konten: periode dulu, lalu unit dan penjamin. --}}
@props(['units', 'payers', 'preset', 'unitAndPayer' => true])

<div {{ $attributes->class('mb-6 flex flex-wrap items-end gap-3 rounded-2xl border border-line bg-white p-4') }}>
    <div class="w-44">
        <flux:select wire:model.live="preset" label="Periode">
            @foreach (\App\Livewire\Simulation\Reports\Dashboard::PRESETS as $value => $label)
                <flux:select.option :value="$value">{{ $label }}</flux:select.option>
            @endforeach
        </flux:select>
    </div>
    @if ($preset === 'kustom')
        <div class="w-40"><flux:input type="date" wire:model.live="from" label="Dari tanggal" /></div>
        <div class="w-40"><flux:input type="date" wire:model.live="to" label="Sampai tanggal" /></div>
    @endif
    @if ($unitAndPayer)
        <div class="w-52">
            <flux:select wire:model.live="unit" label="Unit">
                <flux:select.option value="">Semua poli & IGD</flux:select.option>
                @foreach ($units as $u)
                    <flux:select.option :value="$u->id">{{ $u->name }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
        <div class="w-56">
            <flux:select wire:model.live="payer" label="Penjamin">
                <flux:select.option value="">Semua penjamin</flux:select.option>
                @foreach ($payers as $p)
                    <flux:select.option :value="$p->id">{{ $p->name }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
    @endif
    <div wire:loading.delay class="pb-2 text-sm text-muted">Menghitung ulang…</div>
    {{ $slot }}
</div>
