<div>
    <a href="{{ route('sim.quality.audits', $workspace) }}" wire:navigate class="mb-3 inline-flex items-center gap-1 text-sm font-semibold text-primary-700 hover:underline"><flux:icon.arrow-left class="size-4" /> Audit Mutu Internal</a>

    <x-ui.page-header :title="$audit->audit_number.' · '.$audit->title" :description="$audit->unit->name.' · jadwal '.$audit->scheduled_on->translatedFormat('d M Y')">
        <x-slot:actions>
            <flux:button icon="printer" href="{{ route('sim.quality.audit.print', [$workspace, $audit->id]) }}" target="_blank">Cetak laporan audit</flux:button>
            @if ($canManage && $audit->status === \App\Enums\AuditStatus::Planned)
                <flux:button icon="pencil-square" wire:click="editPlan">Ubah rencana</flux:button>
            @endif
            @if ($canManage && $audit->status === \App\Enums\AuditStatus::InProgress)
                <flux:button variant="primary" icon="document-text" wire:click="openReport">Laporkan audit</flux:button>
            @endif
            @if ($canManage && $audit->status === \App\Enums\AuditStatus::Reported)
                <flux:button variant="primary" icon="lock-closed" wire:click="close" wire:confirm="Tutup audit? Syarat: setiap temuan punya tindak lanjut yang sudah ditutup efektif.">Tutup audit</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Kepatuhan" :value="$compliance['percent'] !== null ? angka($compliance['percent'], 2).'%' : '–'" icon="chart-pie" :hint="$compliance['conforming'].' sesuai dari '.($compliance['conforming'] + $compliance['nonconforming']).' butir'" />
        <x-ui.stat label="Isian daftar periksa" :value="$compliance['filled'].'/'.$compliance['expected']" icon="clipboard-document-list" tone="sky" :hint="$compliance['not_applicable'].' tidak berlaku'" />
        <x-ui.stat label="Tidak sesuai" :value="angka($compliance['nonconforming'])" icon="x-circle" :tone="$compliance['nonconforming'] > 0 ? 'danger' : 'success'" />
        <x-ui.stat label="Temuan" :value="angka($audit->findings->count())" icon="flag" tone="warning" :hint="$audit->status->label()" />
    </div>

    <x-ui.card class="mb-6">
        <div class="grid gap-4 text-sm md:grid-cols-3">
            <div class="md:col-span-2"><div class="text-xs text-muted">Ruang lingkup</div><div class="text-ink-2">{{ $audit->scope }}</div></div>
            <div><div class="text-xs text-muted">Cara memilih sampel</div><div class="text-ink-2">{{ $audit->sample_note ?: '–' }}</div></div>
        </div>
        @if ($audit->conclusion)
            <div class="mt-4 rounded-xl bg-surface p-3 text-sm"><span class="font-semibold">Kesimpulan:</span> {{ $audit->conclusion }} <span class="text-xs text-muted">({{ $audit->reported_at?->translatedFormat('d M Y H.i') }})</span></div>
        @endif
    </x-ui.card>

    <x-ui.card padding="p-0" class="mb-6 overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-5 py-4">
            <div>
                <h2 class="text-base font-extrabold text-primary-900">Daftar periksa</h2>
                <p class="text-xs text-muted">{{ $editable && $canManage ? 'Klik sel untuk mengisi: Sesuai, Tidak sesuai (wajib bukti), atau Tidak berlaku.' : 'Hasil dibekukan setelah audit dilaporkan.' }}</p>
            </div>
            <div class="flex flex-wrap gap-2 text-xs">
                <span class="inline-flex items-center gap-1"><span class="grid size-5 place-items-center rounded bg-success-bg font-bold text-success-text">✓</span> Sesuai</span>
                <span class="inline-flex items-center gap-1"><span class="grid size-5 place-items-center rounded bg-danger-bg font-bold text-danger-text">✗</span> Tidak sesuai</span>
                <span class="inline-flex items-center gap-1"><span class="grid size-5 place-items-center rounded bg-surface font-bold text-muted">TB</span> Tidak berlaku</span>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-surface text-xs text-muted">
                    <tr>
                        <th class="px-4 py-2 text-left font-semibold">Kriteria</th>
                        @foreach ($audit->samples as $sample)
                            <th class="px-2 py-2 text-center font-semibold" title="{{ $sample->label }}">S{{ $sample->position }}</th>
                        @endforeach
                        <th class="px-4 py-2 text-right font-semibold">Kepatuhan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($audit->criteria as $criterion)
                        @php($cc = $audit->compliance($criterion->id))
                        <tr wire:key="crit-{{ $criterion->id }}">
                            <td class="px-4 py-2"><span class="mr-1 text-xs text-muted">{{ $criterion->position }}.</span>{{ $criterion->criterion }}</td>
                            @foreach ($audit->samples as $sample)
                                @php($r = $results[$criterion->id.'-'.$sample->id] ?? null)
                                <td class="px-1 py-1.5 text-center">
                                    @php($cls = match ($r?->result) { \App\Enums\AuditResult::Conforming => 'bg-success-bg text-success-text', \App\Enums\AuditResult::Nonconforming => 'bg-danger-bg text-danger-text', \App\Enums\AuditResult::NotApplicable => 'bg-surface text-muted', default => 'border border-dashed border-line text-muted' })
                                    @php($mark = match ($r?->result) { \App\Enums\AuditResult::Conforming => '✓', \App\Enums\AuditResult::Nonconforming => '✗', \App\Enums\AuditResult::NotApplicable => 'TB', default => '·' })
                                    @if ($editable && $canManage)
                                        <button type="button" wire:click="openCell({{ $criterion->id }}, {{ $sample->id }})" class="{{ $cls }} mx-auto grid size-9 place-items-center rounded-lg font-bold hover:ring-2 hover:ring-primary-200" title="{{ $r?->evidence ?? $sample->label }}" aria-label="Kriteria {{ $criterion->position }}, sampel {{ $sample->position }}">{{ $mark }}</button>
                                    @else
                                        <span class="{{ $cls }} mx-auto grid size-9 place-items-center rounded-lg font-bold" title="{{ $r?->evidence ?? $sample->label }}">{{ $mark }}</span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="px-4 py-2 text-right font-semibold">{{ $cc['percent'] !== null ? angka($cc['percent'], 2).'%' : '–' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="border-t border-line px-5 py-3 text-xs text-muted">
            @foreach ($audit->samples as $sample)
                <span class="mr-4 inline-block"><strong>S{{ $sample->position }}</strong> {{ $sample->label }}</span>
            @endforeach
        </div>
        @php($nonconform = $audit->results->where('result', \App\Enums\AuditResult::Nonconforming))
        @if ($nonconform->isNotEmpty())
            <div class="border-t border-line px-5 py-3 text-xs">
                <div class="mb-1 font-semibold text-danger-text">Bukti ketidaksesuaian</div>
                <ul class="space-y-0.5 text-ink-2">
                    @foreach ($nonconform as $r)
                        <li>Kriteria {{ $audit->criteria->firstWhere('id', $r->sim_audit_criterion_id)?->position }} · S{{ $audit->samples->firstWhere('id', $r->sim_audit_sample_id)?->position }}: {{ $r->evidence }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </x-ui.card>

    <x-ui.card>
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-extrabold text-primary-900">Temuan & tindakan korektif</h2>
                <p class="text-xs text-muted">Temuan mayor/minor menunjuk butir yang tidak sesuai; observasi boleh tanpa butir. Tindakan temuan dinilai efektivitasnya oleh Auditor.</p>
            </div>
            @if ($canManage && in_array($audit->status, [\App\Enums\AuditStatus::InProgress, \App\Enums\AuditStatus::Reported], true))
                <flux:button icon="plus" wire:click="openFinding">Catat temuan</flux:button>
            @endif
        </div>
        <div class="space-y-3">
            @forelse ($audit->findings as $finding)
                <div class="rounded-xl border border-line p-4" wire:key="finding-{{ $finding->id }}">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-sm font-bold text-primary-800">{{ $finding->finding_number }}</span>
                            <x-ui.chip :tone="$finding->category->color()">{{ $finding->category->label() }}</x-ui.chip>
                            @if ($finding->sim_audit_criterion_id)<span class="text-xs text-muted">Kriteria {{ $audit->criteria->firstWhere('id', $finding->sim_audit_criterion_id)?->position }}</span>@endif
                        </div>
                        @if ($canManage && $audit->status !== \App\Enums\AuditStatus::Closed)
                            <flux:button size="sm" icon="plus" wire:click="actionForFinding({{ $finding->id }})">Buat tindakan korektif</flux:button>
                        @endif
                    </div>
                    <div class="mt-1 text-sm text-ink">{{ $finding->description }}</div>
                    @if ($finding->recommendation)<div class="text-xs text-muted">Rekomendasi: {{ $finding->recommendation }}</div>@endif
                    <div class="mt-2 border-t border-line pt-2">
                        @include('livewire.simulation.quality._action-list', ['actions' => $actionsByFinding[$finding->id] ?? collect()])
                    </div>
                </div>
            @empty
                <p class="text-sm text-muted">Belum ada temuan.</p>
            @endforelse
        </div>
    </x-ui.card>

    @if ($canManage)
        @include('livewire.simulation.quality._audit-plan-modal')

        <flux:modal name="audit-cell" class="w-full max-w-md">
            <form wire:submit="saveCell" class="space-y-4">
                <div>
                    <flux:heading size="lg">Isi daftar periksa</flux:heading>
                    <flux:text class="mt-1"><strong>Kriteria:</strong> {{ $cellCriterionText }}<br><strong>Sampel:</strong> {{ $cellSampleText }}</flux:text>
                </div>
                <flux:radio.group wire:model.live="cellResult" label="Hasil" variant="segmented">
                    @foreach ($auditResults as $res)
                        <flux:radio value="{{ $res->value }}" label="{{ $res->label() }}" />
                    @endforeach
                </flux:radio.group>
                <flux:textarea wire:model="cellEvidence" :label="$cellResult === 'nonconforming' ? 'Bukti ketidaksesuaian (wajib)' : 'Catatan (opsional)'" rows="2" />
                <div class="flex justify-between gap-2">
                    <flux:button variant="ghost" wire:click="clearCell">Kosongkan</flux:button>
                    <div class="flex gap-2">
                        <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                        <flux:button type="submit" variant="primary">Simpan</flux:button>
                    </div>
                </div>
            </form>
        </flux:modal>

        <flux:modal name="audit-finding" class="w-full max-w-lg">
            <form wire:submit="saveFinding" class="space-y-4">
                <flux:heading size="lg">Catat temuan audit</flux:heading>
                <div class="grid gap-3 sm:grid-cols-2">
                    <flux:select wire:model="finding.category" label="Kategori">
                        @foreach ($categories as $cat)
                            <flux:select.option value="{{ $cat->value }}">{{ $cat->label() }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:select wire:model="finding.criterion_id" label="Butir kriteria">
                        <flux:select.option value="">Tanpa butir (observasi)</flux:select.option>
                        @foreach ($audit->criteria as $criterion)
                            <flux:select.option value="{{ $criterion->id }}">{{ $criterion->position }}. {{ \Illuminate\Support\Str::limit($criterion->criterion, 50) }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>
                <flux:textarea wire:model="finding.description" label="Uraian temuan" rows="3" />
                <flux:textarea wire:model="finding.recommendation" label="Rekomendasi" rows="2" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Simpan temuan</flux:button>
                </div>
            </form>
        </flux:modal>

        <flux:modal name="audit-report" class="w-full max-w-md">
            <form wire:submit="report" class="space-y-4">
                <flux:heading size="lg">Laporkan audit {{ $audit->audit_number }}</flux:heading>
                <flux:text>Kepatuhan {{ $compliance['percent'] !== null ? angka($compliance['percent'], 2).'%' : '–' }}. Setelah dilaporkan, daftar periksa dibekukan; temuan masih bisa ditambah.</flux:text>
                <flux:textarea wire:model="conclusion" label="Kesimpulan audit" rows="3" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Laporkan</flux:button>
                </div>
            </form>
        </flux:modal>

        @include('livewire.simulation.quality._action-modal')
    @endif
</div>
