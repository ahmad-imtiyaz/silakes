<div>
    <x-ui.page-header title="Audit Mutu Internal" description="Menyusun daftar periksa, mencatat sampel, menemukan ketidaksesuaian, dan memantau tindakan korektif. Kepatuhan = butir sesuai ÷ (sesuai + tidak sesuai); butir tidak berlaku tidak dihitung.">
        <x-slot:actions>
            @if ($canManage)
                <flux:button variant="primary" icon="plus" wire:click="openPlan">Rencanakan audit</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-4 flex flex-wrap gap-2" role="tablist">
        <button type="button" wire:click="$set('status', '')" @class(['rounded-full px-3 py-1.5 text-sm font-semibold', 'bg-primary text-white' => $status === '', 'bg-white text-ink-2 ring-1 ring-line hover:bg-primary-50' => $status !== ''])>Semua</button>
        @foreach ($statuses as $s)
            <button type="button" wire:click="$set('status', '{{ $s->value }}')" @class(['rounded-full px-3 py-1.5 text-sm font-semibold', 'bg-primary text-white' => $status === $s->value, 'bg-white text-ink-2 ring-1 ring-line hover:bg-primary-50' => $status !== $s->value])>{{ $s->label() }}</button>
        @endforeach
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        @forelse ($audits as $audit)
            @php($c = $audit->compliance())
            <a href="{{ route('sim.quality.audit', [$workspace, $audit->id]) }}" wire:navigate wire:key="audit-{{ $audit->id }}" class="block">
                <x-ui.card hover>
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-sm font-bold text-primary-800">{{ $audit->audit_number }}</span>
                                <x-ui.chip :tone="$audit->status->color()" dot>{{ $audit->status->label() }}</x-ui.chip>
                            </div>
                            <div class="mt-1 font-semibold text-ink">{{ $audit->title }}</div>
                            <div class="text-xs text-muted">{{ $audit->unit->name }} · {{ $audit->scheduled_on->translatedFormat('d M Y') }} · {{ $audit->criteria->count() }} kriteria × {{ $audit->samples->count() }} sampel</div>
                        </div>
                        <div class="text-right">
                            <div class="text-2xl font-extrabold text-primary-900">{{ $c['percent'] !== null ? angka($c['percent'], 2).'%' : '–' }}</div>
                            <div class="text-xs text-muted">kepatuhan</div>
                        </div>
                    </div>
                    <div class="mt-3 h-2 overflow-hidden rounded-full bg-primary-50"><div class="h-full rounded-full bg-primary" style="width: {{ $c['expected'] > 0 ? round($c['filled'] / $c['expected'] * 100) : 0 }}%"></div></div>
                    <div class="mt-1 flex justify-between text-xs text-muted"><span>{{ $c['filled'] }}/{{ $c['expected'] }} isian</span><span>{{ $audit->findings_count }} temuan</span></div>
                </x-ui.card>
            </a>
        @empty
            <x-ui.card class="lg:col-span-2"><x-ui.empty-state title="Belum ada audit" description="{{ $canManage ? 'Mulai dengan Rencanakan audit.' : 'Auditor belum menyusun rencana audit.' }}" /></x-ui.card>
        @endforelse
    </div>

    @if ($canManage)
        @include('livewire.simulation.quality._audit-plan-modal')
    @endif
</div>
