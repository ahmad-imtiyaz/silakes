{{-- Saringan U-03 dalam satu baris di atas konten: sumber data (bila diminta), periode, lalu unit dan penjamin. --}}
@props(['units', 'payers', 'preset', 'unitAndPayer' => true, 'sources' => null])

<div {{ $attributes->class('mb-6 flex flex-wrap items-end gap-3 rounded-2xl border border-line bg-white p-4') }}>
    @if ($sources !== null)
        <div class="w-72">
            <flux:select wire:model.live="dataSource" label="Sumber data">
                <flux:select.option value="">Transaksi aplikasi</flux:select.option>
                @foreach ($sources as $import)
                    <flux:select.option :value="$import->id">Impor {{ $import->import_number }} · {{ $import->periodLabel() }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
    @endif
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
