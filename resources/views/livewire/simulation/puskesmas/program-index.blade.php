<div>
    <x-ui.page-header title="Profil Program & Indikator" description="Program kesehatan latihan beserta masalah prioritas, klaster, sasaran, wilayah, penanggung jawab, dan kamus indikatornya (pembilang, penyebut, target, sumber verifikasi).">
        @if ($canManagePrograms)
            <x-slot:actions>
                <flux:button variant="primary" icon="plus" wire:click="openProgramForm">Susun program</flux:button>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    @if ($programs->isEmpty())
        <x-ui.card><x-ui.empty-state title="Belum ada program" description="Program dari paket data akan tampil di sini. Penanggung Jawab Program bisa menyusun program baru." /></x-ui.card>
    @else
        <div class="grid gap-6 lg:grid-cols-2">
            @foreach ($programs as $program)
                <a href="{{ route('sim.puskesmas.program', [$workspace, $program->id]) }}" wire:navigate wire:key="program-{{ $program->id }}" @class(['card card-hover block p-6', 'opacity-70' => ! $program->is_active])>
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="font-mono text-xs font-semibold text-muted">{{ $program->code }}</div>
                            <h2 class="text-lg font-extrabold text-primary-900">{{ $program->name }}</h2>
                            <div class="mt-1 text-sm text-ink-2">{{ $program->cluster ?? 'Klaster belum diisi' }}</div>
                        </div>
                        <x-ui.chip :tone="$program->is_active ? 'success' : 'gray'" dot>{{ $program->is_active ? 'Aktif' : 'Tidak aktif' }}</x-ui.chip>
                    </div>
                    <p class="mt-3 line-clamp-2 text-sm text-ink-2">{{ $program->priority_problem }}</p>
                    <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                        <div><dt class="text-xs text-muted">Sasaran</dt><dd class="font-semibold text-ink">{{ $settings->targetGroupName($program->target_group) }}</dd></div>
                        <div><dt class="text-xs text-muted">Wilayah</dt><dd class="font-semibold text-ink">{{ $program->regionIds() === [] ? 'Semua desa' : collect($program->regionIds())->map(fn ($id) => $regions[$id] ?? '?')->implode(', ') }}</dd></div>
                        <div><dt class="text-xs text-muted">Penanggung jawab</dt><dd class="font-semibold text-ink">{{ $program->pic?->name ?? '–' }}</dd></div>
                        <div><dt class="text-xs text-muted">Indikator · kegiatan tercatat</dt><dd class="font-semibold text-ink">{{ $program->indicators->count() }} · {{ $program->activities_count }}</dd></div>
                    </dl>
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach ($program->indicators as $indicator)
                            <x-ui.chip tone="info">{{ $indicator->code }} · target {{ angka($indicator->target_percent) }}%</x-ui.chip>
                        @endforeach
                    </div>
                </a>
            @endforeach
        </div>
    @endif

    @include('livewire.simulation.puskesmas.partials.program-form')
</div>
