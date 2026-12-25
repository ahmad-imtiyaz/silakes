<div class="mx-auto max-w-xl">
    <x-ui.card padding="p-0" class="overflow-hidden">
        @if ($photoUrl)
            <img src="{{ $photoUrl }}" alt="Foto {{ $item->name }}" class="aspect-[16/9] w-full object-cover" width="576" height="324">
        @else
            <div class="grid aspect-[16/9] w-full place-items-center bg-gradient-to-br from-primary-50 to-surface">
                <x-ui.image name="kosong-alat" alt="" class="h-32 w-48 object-contain" width="192" height="128" />
            </div>
        @endif
        <div class="p-6">
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-md bg-primary-50 px-2 py-0.5 font-mono text-sm font-bold text-primary-700">{{ $item->code }}</span>
                <x-ui.chip :tone="$item->condition->color()" dot>{{ $item->condition->label() }}</x-ui.chip>
            </div>
            <h1 class="mt-2 text-2xl font-extrabold text-primary-900">{{ $item->name }}</h1>
            @if ($item->specification)<p class="mt-1 text-sm text-ink-2">{{ $item->specification }}</p>@endif

            <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                <div><dt class="text-xs text-muted">Unit praktik</dt><dd class="text-ink">{{ $item->unit ? $item->unit->code.' '.$item->unit->name : '–' }}</dd></div>
                <div><dt class="text-xs text-muted">Lokasi</dt><dd class="text-ink">{{ $item->room?->name ?? 'Belum ditentukan' }}</dd></div>
                <div><dt class="text-xs text-muted">Jumlah</dt><dd class="text-ink">{{ $item->quantity }} unit</dd></div>
                <div><dt class="text-xs text-muted">Penanggung jawab</dt><dd class="text-ink">{{ $item->pic?->name ?? 'Laboran' }}</dd></div>
            </dl>

            @if ($openDamages > 0)
                <p class="mt-4 rounded-xl bg-warning-bg px-3 py-2 text-sm text-warning-text">Sudah ada {{ $openDamages }} laporan kerusakan untuk alat ini yang sedang diproses. Laporkan lagi hanya bila kerusakannya berbeda.</p>
            @endif

            <div class="mt-5 flex flex-wrap gap-2">
                @if ($canReport)
                    <flux:button variant="primary" icon="exclamation-triangle" wire:click="openDamageForm({{ $item->id }})">Laporkan kerusakan</flux:button>
                @endif
                @if ($loanRoute)
                    <flux:button variant="outline" icon="hand-raised" :href="$loanRoute" wire:navigate>Pinjam alat ini</flux:button>
                @endif
                @if ($manageRoute)
                    <flux:button variant="outline" icon="arrow-top-right-on-square" :href="$manageRoute" wire:navigate>Buka di inventaris</flux:button>
                @endif
            </div>
        </div>
    </x-ui.card>
    <p class="mt-3 text-center text-xs text-muted">Alat ini hanya untuk simulasi pendidikan di Lab Administrasi Kesehatan (Panduan Bab 8.4).</p>

    @include('livewire.lab._damage-form')
</div>
