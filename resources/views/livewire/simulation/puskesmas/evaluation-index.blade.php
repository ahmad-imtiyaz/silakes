<div>
    <x-ui.page-header title="Evaluasi & Tindak Lanjut" description="Bandingkan capaian dengan target per desa, tulis kendala hasil lokakarya mini, lalu susun rencana tindak lanjut (RTL) beserta penanggung jawab, batas waktu, dan statusnya.">
        <x-slot:actions>
            @if ($canManage)
                <flux:button variant="primary" icon="document-plus" wire:click="openCreate">Susun lembar evaluasi</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-4 inline-flex flex-wrap rounded-xl border border-line bg-white p-1" role="tablist" aria-label="Bagian evaluasi">
        @foreach ($tabs as $key => $label)
            <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $tab === $key, 'text-ink-2 hover:bg-primary-50' => $tab !== $key])>
                {{ $label }}
            </button>
        @endforeach
    </div>

    @if ($tab === 'lembar')
        <x-ui.card padding="p-0" class="overflow-hidden">
            @if ($evaluations->isEmpty())
                <x-ui.empty-state title="Belum ada lembar evaluasi" description="Lembar evaluasi disusun per indikator per bulan setelah kegiatan bulan itu dicatat." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr><th class="px-5 py-2.5">Lembar</th><th class="px-4 py-2.5">Indikator</th><th class="px-4 py-2.5">Periode</th><th class="px-4 py-2.5">Lokakarya mini</th><th class="px-4 py-2.5 text-right">RTL</th><th class="px-5 py-2.5">Status</th></tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($evaluations as $evaluation)
                                <tr wire:key="evaluation-{{ $evaluation->id }}" class="hover:bg-surface/60">
                                    <td class="px-5 py-3"><a href="{{ route('sim.puskesmas.evaluation', [$workspace, $evaluation->id]) }}" wire:navigate class="font-mono text-xs font-semibold text-primary hover:text-primary-700">{{ $evaluation->evaluation_number }}</a><div class="text-xs text-muted">{{ $evaluation->preparer?->name ?? '–' }}</div></td>
                                    <td class="px-4 py-3"><div class="text-ink">{{ $evaluation->indicator->code }} {{ $evaluation->indicator->name }}</div><div class="text-xs text-muted">{{ $evaluation->indicator->program->code }} · target {{ angka($evaluation->indicator->target_percent, 1) }}%</div></td>
                                    <td class="px-4 py-3 text-ink-2">{{ $evaluation->periodLabel() }}</td>
                                    <td class="px-4 py-3 text-ink-2">{{ $evaluation->meeting_on?->translatedFormat('d M Y') ?? '–' }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums text-ink">{{ $evaluation->follow_ups_count }}</td>
                                    <td class="px-5 py-3"><x-ui.chip :tone="$evaluation->status->color()" dot>{{ $evaluation->status->label() }}</x-ui.chip></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>
    @else
        <div class="mb-4 flex flex-wrap items-end gap-3">
            <div class="w-52">
                <flux:select wire:model.live="status" label="Status RTL">
                    <flux:select.option value="">Semua status</flux:select.option>
                    @foreach ($statuses as $option)
                        <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            @if ($overdue > 0)
                <x-ui.chip tone="danger" class="mb-2">{{ $overdue }} RTL lewat batas waktu</x-ui.chip>
            @endif
        </div>
        <x-ui.card padding="p-0" class="overflow-hidden">
            @if ($actions->isEmpty())
                <x-ui.empty-state title="Belum ada RTL" description="RTL disusun di lembar evaluasi untuk desa yang capaiannya di bawah target." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr><th class="px-5 py-2.5">RTL</th><th class="px-4 py-2.5">Masalah &amp; tindakan</th><th class="px-4 py-2.5">Desa</th><th class="px-4 py-2.5">Penanggung jawab</th><th class="px-4 py-2.5">Batas waktu</th><th class="px-5 py-2.5">Status</th></tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($actions as $action)
                                <tr wire:key="rtl-{{ $action->id }}" class="align-top hover:bg-surface/60">
                                    <td class="px-5 py-3"><div class="font-mono text-xs font-semibold text-ink">{{ $action->action_number }}</div><a href="{{ route('sim.puskesmas.evaluation', [$workspace, $action->sim_program_evaluation_id]) }}" wire:navigate class="font-mono text-xs text-primary hover:text-primary-700">{{ $action->evaluation->evaluation_number }}</a></td>
                                    <td class="max-w-md px-4 py-3"><div class="text-ink">{{ $action->action }}</div><div class="text-xs text-muted">Masalah: {{ $action->problem }}</div></td>
                                    <td class="px-4 py-3 text-ink-2">{{ $action->region?->name ?? 'Semua desa' }}</td>
                                    <td class="px-4 py-3 text-ink-2">{{ $action->pic?->name ?? '–' }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 {{ $action->isOverdue() ? 'font-semibold text-danger-text' : 'text-ink-2' }}">{{ $action->due_on->translatedFormat('d M Y') }}@if ($action->isOverdue())<div class="text-xs font-normal">lewat batas</div>@endif</td>
                                    <td class="px-5 py-3"><x-ui.chip :tone="$action->status->color()">{{ $action->status->label() }}</x-ui.chip>@if ($action->status_note)<div class="mt-1 text-xs text-muted">{{ $action->status_note }}</div>@endif</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>
    @endif

    @if ($canManage)
        <flux:modal name="evaluation-create" class="w-full max-w-lg">
            <form wire:submit="create" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Susun lembar evaluasi</h2>
                    <p class="text-sm text-muted">Satu lembar per indikator per bulan. Capaian per desa dihitung dari register sasaran dan peserta kegiatan.</p>
                </div>
                <flux:select wire:model="newIndicator" label="Indikator">
                    @foreach ($indicators as $option)
                        <flux:select.option value="{{ $option->id }}">{{ $option->program->code }} · {{ $option->code }} {{ $option->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input type="month" wire:model="newMonth" label="Bulan yang dievaluasi" :max="now()->format('Y-m')" class="max-w-52" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Susun lembar</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
