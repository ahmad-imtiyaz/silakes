<div>
    <a href="{{ route('sim.puskesmas.evaluations', $workspace) }}" wire:navigate class="mb-2 inline-flex items-center gap-1 text-sm font-semibold text-primary hover:text-primary-700"><flux:icon.arrow-left class="size-4" /> Evaluasi & Tindak Lanjut</a>

    <x-ui.page-header :title="'Lembar Evaluasi '.$evaluation->evaluation_number" :description="$indicator->program->code.' · '.$indicator->code.' '.$indicator->name.' · '.$evaluation->periodLabel().' · target '.angka($indicator->target_percent, 1).'%'">
        <x-slot:actions>
            <x-ui.chip :tone="$evaluation->status->color()" dot>{{ $evaluation->status->label() }}</x-ui.chip>
            <flux:button icon="arrow-down-tray" :href="route('sim.puskesmas.evaluation.export', [$workspace, $evaluation->id, 'xlsx'])">Excel</flux:button>
            <flux:button icon="printer" :href="route('sim.puskesmas.evaluation.print', [$workspace, $evaluation->id])" target="_blank">Cetak lembar evaluasi &amp; RTL</flux:button>
            @if ($canManage && ! $isFinal)
                <flux:button variant="primary" icon="lock-closed" wire:click="finalize" wire:confirm="Finalkan lembar evaluasi? Angka capaian dibekukan; desa di bawah target wajib punya kendala dan RTL.">Finalkan</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @if ($isFinal)
        <div class="mb-4 flex items-start gap-3 rounded-2xl border border-success/30 bg-success-bg p-4 text-sm text-success-text">
            <flux:icon.lock-closed class="mt-0.5 size-5 shrink-0" />
            <p>Difinalkan {{ $evaluation->finalized_at?->translatedFormat('d M Y H:i') }} oleh {{ $evaluation->finalizer?->name ?? '–' }}. Angka capaian dibekukan; status RTL tetap bisa diperbarui saat pelaksanaannya berjalan.</p>
        </div>
    @else
        <div class="mb-4 flex items-start gap-3 rounded-2xl border border-warning/40 bg-warning-bg p-4 text-sm text-warning-text">
            <flux:icon.arrow-path class="mt-0.5 size-5 shrink-0" />
            <p>Draf: capaian dihitung ulang dari register sasaran dan peserta kegiatan terbaru. Desa di bawah target wajib diberi kendala dan minimal satu RTL sebelum difinalkan.</p>
        </div>
    @endif

    <form wire:submit="saveSheet" class="space-y-6">
        <x-ui.card padding="p-0" class="overflow-hidden">
            <div class="border-b border-line px-5 py-3">
                <h2 class="text-base font-bold text-ink">Capaian dibandingkan target per desa</h2>
                <p class="text-xs text-muted">Cakupan = orang sasaran berbeda yang dilayani ÷ penyebut; gabungan = Σ pembilang ÷ Σ penyebut.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr><th class="px-5 py-2.5">Desa</th><th class="px-4 py-2.5 text-right">Orang</th><th class="px-4 py-2.5 text-right">Penyebut</th><th class="px-4 py-2.5 text-right">Kunjungan</th><th class="px-4 py-2.5 text-right">Cakupan</th><th class="px-4 py-2.5">Status</th><th class="px-5 py-2.5">Kendala (hasil lokakarya mini)</th></tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($sheet['rows'] as $row)
                            @php($c = $row['coverage'])
                            <tr wire:key="eval-line-{{ $row['line']->id }}" class="align-top">
                                <td class="px-5 py-3 font-semibold text-ink">{{ $c->region?->name }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $c->numerator }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $c->denominator ?? '–' }}</td>
                                <td class="px-4 py-3 text-right tabular-nums text-muted">{{ $c->visits }}</td>
                                <td class="px-4 py-3 text-right font-semibold tabular-nums">{{ $c->coverage() === null ? '–' : angka($c->coverage(), 1).'%' }}</td>
                                <td class="px-4 py-3">
                                    @if ($c->reached() === null)
                                        <x-ui.chip tone="danger">penyebut kosong</x-ui.chip>
                                    @elseif ($c->reached())
                                        <x-ui.chip tone="success">tercapai</x-ui.chip>
                                    @else
                                        <x-ui.chip tone="warning">kurang {{ angka(abs((float) $c->gap()), 1) }} poin</x-ui.chip>
                                    @endif
                                </td>
                                <td class="min-w-72 px-5 py-3">
                                    @if ($canManage && ! $isFinal)
                                        <flux:textarea wire:model="constraints.{{ $row['line']->sim_region_id }}" rows="2" :placeholder="$c->reached() === false ? 'Wajib: mengapa capaian di bawah target?' : 'Opsional'" aria-label="Kendala {{ $c->region?->name }}" />
                                    @else
                                        <span class="text-ink-2">{{ $row['line']->constraints ?? '–' }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t-2 border-line bg-surface/60 font-semibold">
                        @php($t = $sheet['total'])
                        <tr>
                            <td class="px-5 py-3">Gabungan</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $t->numerator }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $t->denominator ?? '–' }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-muted">{{ $t->visits }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $t->coverage() === null ? '–' : angka($t->coverage(), 1).'%' }}</td>
                            <td class="px-4 py-3">@if ($t->reached() === false)<x-ui.chip tone="warning">di bawah target</x-ui.chip>@elseif ($t->reached())<x-ui.chip tone="success">tercapai</x-ui.chip>@endif</td>
                            <td class="px-5 py-3 text-xs font-normal text-muted">@if ($sheet['unidentified'] > 0){{ $sheet['unidentified'] }} kunjungan peserta tanpa pengenal tidak dihitung.@endif</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </x-ui.card>

        <x-ui.card>
            <h2 class="text-base font-bold text-ink">Lokakarya mini</h2>
            @if ($canManage && ! $isFinal)
                <div class="mt-3 grid gap-4 md:grid-cols-4">
                    <flux:input type="date" wire:model="meetingOn" label="Tanggal" :max="now()->toDateString()" />
                    <div class="md:col-span-3"><flux:textarea wire:model="meetingNotes" label="Catatan pembahasan" rows="3" placeholder="Siapa yang hadir (fiktif), apa yang dibahas, kesepakatan." /></div>
                </div>
                <div class="mt-4 flex justify-end"><flux:button type="submit" variant="primary" icon="check">Simpan lembar</flux:button></div>
            @else
                <dl class="mt-3 grid gap-3 text-sm md:grid-cols-4">
                    <div><dt class="text-xs text-muted">Tanggal</dt><dd class="text-ink">{{ $evaluation->meeting_on?->translatedFormat('d M Y') ?? '–' }}</dd></div>
                    <div class="md:col-span-3"><dt class="text-xs text-muted">Catatan</dt><dd class="whitespace-pre-line text-ink">{{ $evaluation->meeting_notes ?? '–' }}</dd></div>
                </dl>
            @endif
        </x-ui.card>
    </form>

    <x-ui.card padding="p-0" class="mt-6 overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-3">
            <div>
                <h2 class="text-base font-bold text-ink">Rencana tindak lanjut (RTL)</h2>
                <p class="text-xs text-muted">Masalah, tindakan, penanggung jawab, batas waktu, dan status.</p>
            </div>
            @if ($canManage && ! $isFinal)
                <flux:button size="sm" icon="plus" wire:click="openAction">Tambah RTL</flux:button>
            @endif
        </div>
        @php($allActions = collect($sheet['rows'])->flatMap(fn ($row) => $row['actions'])->concat($generalActions))
        @if ($allActions->isEmpty())
            <x-ui.empty-state title="Belum ada RTL" description="Susun RTL untuk desa yang capaiannya di bawah target." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr><th class="px-5 py-2.5">RTL</th><th class="px-4 py-2.5">Desa</th><th class="px-4 py-2.5">Masalah &amp; tindakan</th><th class="px-4 py-2.5">Penanggung jawab</th><th class="px-4 py-2.5">Batas waktu</th><th class="px-4 py-2.5">Status</th>@if ($canManage)<th class="px-5 py-2.5"></th>@endif</tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($allActions as $action)
                            <tr wire:key="rtl-{{ $action->id }}" class="align-top">
                                <td class="px-5 py-3 font-mono text-xs font-semibold text-ink">{{ $action->action_number }}</td>
                                <td class="px-4 py-3 text-ink-2">{{ $action->region?->name ?? 'Semua desa' }}</td>
                                <td class="max-w-md px-4 py-3"><div class="text-ink">{{ $action->action }}</div><div class="text-xs text-muted">Masalah: {{ $action->problem }}</div></td>
                                <td class="px-4 py-3 text-ink-2">{{ $action->pic?->name ?? '–' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 {{ $action->isOverdue() ? 'font-semibold text-danger-text' : 'text-ink-2' }}">{{ $action->due_on->translatedFormat('d M Y') }}</td>
                                <td class="px-4 py-3"><x-ui.chip :tone="$action->status->color()">{{ $action->status->label() }}</x-ui.chip>@if ($action->status_note)<div class="mt-1 text-xs text-muted">{{ $action->status_note }}{{ $action->done_on ? ' · '.$action->done_on->translatedFormat('d M Y') : '' }}</div>@endif</td>
                                @if ($canManage)
                                    <td class="whitespace-nowrap px-5 py-3 text-right">
                                        <flux:button size="xs" icon="arrow-path" wire:click="openStatus({{ $action->id }})">Status</flux:button>
                                        @if (! $isFinal)
                                            <flux:button size="xs" variant="ghost" icon="pencil-square" wire:click="openAction({{ $action->id }})" aria-label="Ubah {{ $action->action_number }}" />
                                            <flux:button size="xs" variant="ghost" icon="trash" wire:click="deleteAction({{ $action->id }})" wire:confirm="Hapus {{ $action->action_number }}?" aria-label="Hapus {{ $action->action_number }}" />
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        @if ($canManage && ! $isFinal)
            @php($missing = collect($sheet['rows'])->filter(fn ($row) => $row['coverage']->reached() === false && $row['actions'] === []))
            @if ($missing->isNotEmpty())
                <div class="flex flex-wrap items-center gap-2 border-t border-line bg-warning-bg/50 px-5 py-3 text-sm text-warning-text">
                    <flux:icon.exclamation-triangle variant="mini" /> Belum ada RTL untuk:
                    @foreach ($missing as $row)
                        <flux:button size="xs" icon="plus" wire:click="openAction(null, {{ $row['line']->sim_region_id }})">{{ $row['coverage']->region?->name }}</flux:button>
                    @endforeach
                </div>
            @endif
        @endif
    </x-ui.card>

    @if ($canManage)
        @if (! $isFinal)
            <flux:modal name="rtl-form" class="w-full max-w-lg">
                <form wire:submit="saveAction" class="space-y-4">
                    <div>
                        <h2 class="text-lg font-extrabold text-primary-900">{{ $actionId ? 'Ubah RTL' : 'Tambah RTL' }}</h2>
                        <p class="text-sm text-muted">Satu RTL = satu tindakan dengan penanggung jawab dan batas waktu.</p>
                    </div>
                    <flux:select wire:model="rRegion" label="Desa">
                        <flux:select.option value="">Semua desa</flux:select.option>
                        @foreach ($sheet['rows'] as $row)
                            <flux:select.option value="{{ $row['line']->sim_region_id }}">{{ $row['coverage']->region?->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:textarea wire:model="rProblem" label="Masalah" rows="2" />
                    <flux:textarea wire:model="rAction" label="Tindakan" rows="2" placeholder="mis. sweeping balita yang tidak hadir bersama kader" />
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:select wire:model="rPic" label="Penanggung jawab">
                            <flux:select.option value="">— pilih pegawai —</flux:select.option>
                            @foreach ($formEmployees as $option)
                                <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:input type="date" wire:model="rDue" label="Batas waktu" />
                    </div>
                    <div class="flex justify-end gap-2">
                        <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                        <flux:button type="submit" variant="primary">Simpan RTL</flux:button>
                    </div>
                </form>
            </flux:modal>
        @endif

        <flux:modal name="rtl-status" class="w-full max-w-md">
            <form wire:submit="saveStatus" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Perbarui status RTL</h2>
                    <p class="text-sm text-muted">Status "Selesai" wajib diberi catatan hasil.</p>
                </div>
                <flux:radio.group wire:model="sStatus" label="Status">
                    @foreach (\App\Enums\FollowUpStatus::cases() as $option)
                        <flux:radio value="{{ $option->value }}" label="{{ $option->label() }}" />
                    @endforeach
                </flux:radio.group>
                <flux:textarea wire:model="sNote" label="Catatan" rows="3" placeholder="mis. sweeping dilaksanakan, 6 balita ditimbang di rumah (fiktif)" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Simpan status</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
