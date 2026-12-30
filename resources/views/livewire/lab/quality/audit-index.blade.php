@php
    $selectClass = 'h-10 w-full rounded-lg border border-line bg-white px-3 text-sm text-ink focus:outline-hidden focus:ring-2 focus:ring-primary-200';
@endphp
<div>
    <x-ui.page-header title="Audit Kelayakan"
        description="Audit internal kelayakan laboratorium memakai instrumen Panduan Lampiran 1 (aspek A–G, 33 butir) setiap semester. Butir yang belum sesuai otomatis menjadi RTL saat audit difinalkan.">
        <x-slot:actions>
            <flux:button variant="primary" icon="plus" wire:click="openForm">Susun audit baru</flux:button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-7">
        @foreach ($aspects as $aspect)
            <div class="rounded-2xl border border-line bg-white p-3">
                <span class="font-display text-lg font-extrabold text-primary-700">{{ $aspect['key'] }}</span>
                <p class="text-sm font-semibold text-ink">{{ $aspect['title'] }}</p>
                <p class="text-xs text-muted">{{ $aspect['count'] }} butir</p>
            </div>
        @endforeach
    </div>

    @if ($audits->isEmpty())
        <x-ui.card>
            <x-ui.empty-state image="kosong-data" title="Belum ada audit kelayakan" description="Susun audit pertama semester ini. Instrumen Lampiran 1 terisi otomatis." />
        </x-ui.card>
    @else
        <div class="card overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">Nomor</th>
                        <th class="px-4 py-3">Semester</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Auditor</th>
                        <th class="px-4 py-3">Hasil</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($audits as $audit)
                        @php($tally = $audit->tally())
                        <tr wire:key="akl-{{ $audit->id }}" class="hover:bg-surface/60">
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-semibold text-primary-800">{{ $audit->number }}</td>
                            <td class="px-4 py-3 text-ink-2">{{ $audit->term?->name }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-ink-2">{{ $audit->audited_on->translatedFormat('d M Y') }}</td>
                            <td class="px-4 py-3 text-ink-2">{{ $audit->auditor_name }}</td>
                            <td class="px-4 py-3">
                                <span class="font-semibold text-ink">{{ $tally['percent'] === null ? '–' : angka($tally['percent'], 2).'% sesuai' }}</span>
                                <span class="block text-xs text-muted">{{ $tally['conforming'] }} sesuai · {{ $tally['nonconforming'] }} belum · {{ $tally['not_applicable'] }} N/A{{ $tally['unrated'] ? ' · '.$tally['unrated'].' belum dinilai' : '' }}</span>
                            </td>
                            <td class="px-4 py-3"><x-ui.chip :tone="$audit->status->color()">{{ $audit->status->label() }}</x-ui.chip></td>
                            <td class="px-4 py-3 text-right">
                                <flux:button size="sm" variant="ghost" icon="arrow-right" :href="route('admin.quality.audit', $audit)" wire:navigate>{{ $audit->isFinal() ? 'Lihat' : 'Lanjutkan' }}</flux:button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <flux:modal name="lab-audit-form" class="w-full max-w-lg">
        <form wire:submit="saveAudit" class="space-y-4">
            <flux:heading size="lg">Susun audit kelayakan</flux:heading>
            <div>
                <flux:label for="a-term">Semester</flux:label>
                <select id="a-term" wire:model="termId" class="mt-2 {{ $selectClass }}">
                    @foreach ($terms as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach
                </select>
                @error('aAcademicTermId')<p class="mt-1 text-xs text-danger-text">{{ $message }}</p>@enderror
            </div>
            <flux:input type="date" wire:model="auditedOn" label="Tanggal audit" />
            @error('aAuditedOn')<p class="-mt-3 text-xs text-danger-text">{{ $message }}</p>@enderror
            <flux:input wire:model="auditorName" label="Auditor / tim auditor" />
            @error('aAuditorName')<p class="-mt-3 text-xs text-danger-text">{{ $message }}</p>@enderror
            <flux:input wire:model="scope" label="Lingkup audit" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Susun</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
