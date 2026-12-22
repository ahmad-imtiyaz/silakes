<div wire:poll.15s>
    <x-ui.page-header title="Antrean & poli" description="Panggil pasien sesuai nomor antrean, lalu mulai pelayanan. Daftar diperbarui otomatis." />

    {{-- Pilihan unit --}}
    <div class="mb-6 flex gap-2 overflow-x-auto pb-1" role="tablist" aria-label="Unit pelayanan">
        @foreach ($this->units as $u)
            <button type="button" role="tab" aria-selected="{{ $u->id === $unitId ? 'true' : 'false' }}" wire:click="selectUnit({{ $u->id }})"
                @class(['flex min-h-10 shrink-0 items-center gap-2 rounded-xl border px-4 text-sm font-semibold transition', 'border-primary bg-primary text-white shadow-card' => $u->id === $unitId, 'border-line bg-white text-ink-2 hover:border-primary-200 hover:text-primary-700' => $u->id !== $unitId])>
                @if ($u->type === \App\Enums\ServiceUnitType::Emergency) <flux:icon.bolt variant="mini" /> @endif
                {{ $u->name }}
                <span @class(['rounded-full px-2 text-xs', 'bg-white/20' => $u->id === $unitId, 'bg-primary-50 text-primary-700' => $u->id !== $unitId])>{{ $u->active_count }}</span>
            </button>
        @endforeach
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-ui.card padding="p-0" class="overflow-hidden">
            <div class="flex items-center justify-between border-b border-line px-5 py-4">
                <h2 class="font-bold text-ink">Menunggu</h2>
                <x-ui.chip tone="warning">{{ $waiting->count() }} pasien</x-ui.chip>
            </div>
            @if ($waiting->isEmpty())
                <x-ui.empty-state image="kosong-antrean" title="Antrean kosong" description="Pasien yang didaftarkan ke {{ $this->unit?->name }} akan muncul di sini." />
            @else
                <ul class="divide-y divide-line">
                    @foreach ($waiting as $visit)
                        @php($ticket = $visit->queueTickets->first())
                        <li class="flex flex-wrap items-center gap-4 px-5 py-3" wire:key="w-{{ $visit->id }}">
                            <div @class(['grid size-12 shrink-0 place-items-center rounded-xl font-display text-xl font-extrabold', 'bg-warning text-white animate-pulse motion-reduce:animate-none' => $ticket?->status === $queueStatus::Called, 'bg-zinc-100 text-muted line-through' => $ticket?->status === $queueStatus::Skipped, 'bg-primary-50 text-primary-700' => ! in_array($ticket?->status, [$queueStatus::Called, $queueStatus::Skipped], true)])>
                                {{ $ticket?->number ?? '–' }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <x-sim.patient :patient="$visit->patient" />
                                <div class="mt-1 text-xs text-muted">{{ $visit->visit_number }} · {{ $visit->payer->name }} · daftar {{ $visit->registered_at->format('H:i') }}</div>
                            </div>
                            @if ($canServe)
                                <div class="flex gap-1.5">
                                    @if ($ticket && $ticket->status !== $queueStatus::Called)
                                        <flux:button size="sm" variant="outline" icon="megaphone" wire:click="callTicket({{ $ticket->id }})">Panggil</flux:button>
                                    @elseif ($ticket)
                                        <flux:button size="sm" variant="ghost" wire:click="skipTicket({{ $ticket->id }})">Lewati</flux:button>
                                    @endif
                                    <flux:button size="sm" variant="primary" icon="play" wire:click="startService({{ $visit->id }})">Layani</flux:button>
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>

        <x-ui.card padding="p-0" class="overflow-hidden">
            <div class="flex items-center justify-between border-b border-line px-5 py-4">
                <h2 class="font-bold text-ink">Sedang dilayani</h2>
                <x-ui.chip tone="info">{{ $inService->count() }} pasien</x-ui.chip>
            </div>
            @if ($inService->isEmpty())
                <x-ui.empty-state title="Belum ada yang dilayani" description="Klik “Layani” pada pasien di antrean untuk memulai pelayanan." />
            @else
                <ul class="divide-y divide-line">
                    @foreach ($inService as $visit)
                        <li wire:key="s-{{ $visit->id }}">
                            <a href="{{ route('sim.visit', [$workspace, $visit->id]) }}" wire:navigate class="flex items-center gap-4 px-5 py-3 hover:bg-surface">
                                <x-sim.patient :patient="$visit->patient" class="flex-1" />
                                <div class="text-right text-xs text-muted">
                                    <div class="font-mono font-semibold text-ink-2">{{ $visit->visit_number }}</div>
                                    mulai {{ $visit->started_at?->format('H:i') }}
                                </div>
                                <flux:icon.chevron-right variant="mini" class="text-muted" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>
    </div>
</div>
