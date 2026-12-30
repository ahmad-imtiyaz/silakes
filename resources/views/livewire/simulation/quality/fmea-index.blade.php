<div>
    <x-ui.page-header title="FMEA" description="Menganalisis mode kegagalan sebuah proses sebelum perubahan diterapkan: keparahan (S) × kemungkinan (O) × deteksi (D) = RPN. Prioritas bila RPN ≥ {{ $threshold }} atau S ≥ {{ $severityThreshold }}; prioritas wajib punya tindakan mitigasi.">
        <x-slot:actions>
            @if ($canManage)
                <flux:button icon="plus" wire:click="openSheet">Lembar baru</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @if ($fmeaCase)
        <x-ui.card class="mb-6 border-warning/40 bg-warning-bg/40">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2"><h2 class="text-sm font-extrabold text-primary-900">Kasus latihan FMEA</h2><x-ui.chip tone="warning">{{ $fmeaCase['process'] }}</x-ui.chip></div>
                    <p class="mt-1 text-sm text-ink-2">{{ $fmeaCase['scope'] }}</p>
                    <ol class="mt-2 list-decimal space-y-0.5 pl-5 text-sm text-ink-2">
                        @foreach ($fmeaCase['steps'] as $step)
                            <li>{{ $step }}</li>
                        @endforeach
                    </ol>
                    <p class="mt-2 text-xs text-muted">Perubahan direncanakan berlaku {{ $fmeaCase['change_in_days'] }} hari lagi. Mode kegagalan dan skor disusun sendiri.</p>
                </div>
                @if ($canManage)
                    <flux:button variant="primary" icon="sparkles" wire:click="openSheet(true)">Susun dari kasus latihan</flux:button>
                @endif
            </div>
        </x-ui.card>
    @endif

    <div class="grid gap-4 lg:grid-cols-2">
        @forelse ($sheets as $sheet)
            @php($priority = $sheet->modes->filter(fn ($m) => \App\Simulation\Quality\FmeaPriority::requiresAction($m->severity, $m->rpn))->count())
            <a href="{{ route('sim.quality.fmea', [$workspace, $sheet->id]) }}" wire:navigate wire:key="fmea-{{ $sheet->id }}" class="block">
                <x-ui.card hover>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-mono text-sm font-bold text-primary-800">{{ $sheet->fmea_number }}</span>
                        <x-ui.chip :tone="$sheet->status->color()" dot>{{ $sheet->status->label() }}</x-ui.chip>
                    </div>
                    <div class="mt-1 font-semibold text-ink">{{ $sheet->process }}</div>
                    <div class="text-xs text-muted">{{ count($sheet->steps ?? []) }} langkah · {{ $sheet->modes->count() }} mode kegagalan · {{ $priority }} prioritas · RPN tertinggi {{ $sheet->modes->max('rpn') ?? '–' }}{{ $sheet->change_effective_on ? ' · berlaku '.$sheet->change_effective_on->translatedFormat('d M Y') : '' }}</div>
                </x-ui.card>
            </a>
        @empty
            <x-ui.card class="lg:col-span-2"><x-ui.empty-state title="Belum ada lembar FMEA" description="{{ $canManage ? 'Susun dari kasus latihan atau buat lembar baru.' : 'Tim Mutu belum menyusun FMEA.' }}" /></x-ui.card>
        @endforelse
    </div>

    @if ($canManage)
        @include('livewire.simulation.quality._fmea-sheet-modal')
    @endif
</div>
