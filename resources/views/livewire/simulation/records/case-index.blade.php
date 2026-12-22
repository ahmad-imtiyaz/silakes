<div>
    <x-ui.page-header title="Indeks kasus" description="Daftar kasus menurut kode diagnosis, kode tindakan, dan dokter dalam satu periode. Disusun dari kode RME yang sudah diisi; kode yang ditolak verifikator tidak dihitung." />

    <x-sim.report-filters :units="$this->filterUnits" :payers="$this->filterPayers" :preset="$preset" />

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex flex-wrap rounded-xl border border-line bg-white p-1" role="tablist" aria-label="Jenis indeks">
            @foreach (\App\Livewire\Simulation\Records\CaseIndex::TABS as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')" wire:key="tab-{{ $key }}"
                    @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $tab === $key, 'text-ink-2 hover:text-primary-700' => $tab !== $key])>{{ $label }}</button>
            @endforeach
        </div>
        <div class="w-full sm:w-72">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" aria-label="Cari di indeks"
                :placeholder="$tab === 'dokter' ? 'Cari nama dokter' : 'Cari kode atau deskripsi'" />
        </div>
    </div>

    <p class="mb-3 text-xs text-muted">Periode {{ $period }} · tanggal kunjungan didaftarkan. Klik baris untuk melihat daftar kasusnya.</p>

    @if ($tab !== 'dokter')
        <x-ui.card padding="p-0" class="overflow-hidden">
            @if ($groups->isEmpty())
                <x-ui.empty-state image="kosong-data" title="Belum ada kasus berkode pada periode ini"
                    description="Indeks terisi setelah Petugas Pengodean memberi kode pada RME. Coba perluas periode atau ubah saringan." class="py-8" />
            @else
                <div class="grid grid-cols-[7rem_minmax(0,1fr)_6rem_6rem_7rem] gap-3 border-b border-line bg-surface px-5 py-2.5 text-xs font-semibold uppercase tracking-wide text-muted">
                    <span>Kode</span><span>Deskripsi (latihan)</span><span class="text-right">Kasus</span><span class="text-right">Pasien</span><span class="text-right">L / P</span>
                </div>
                <div class="divide-y divide-line">
                    @foreach ($groups as $group)
                        <div x-data="{ open: false }" wire:key="code-{{ $group['code']->id }}">
                            <button type="button" x-on:click="open = ! open" :aria-expanded="open"
                                class="grid w-full grid-cols-[7rem_minmax(0,1fr)_6rem_6rem_7rem] items-center gap-3 px-5 py-3 text-left text-sm transition hover:bg-primary-50/60">
                                <span class="flex items-center gap-1.5 font-mono font-semibold text-primary-800">
                                    <flux:icon.chevron-right variant="micro" class="text-muted transition" x-bind:class="open && 'rotate-90'" />{{ $group['code']->code }}
                                </span>
                                <span class="truncate text-ink">{{ $group['code']->description }}</span>
                                <span class="text-right font-bold text-ink">{{ $group['cases']->count() }}</span>
                                <span class="text-right text-ink-2">{{ $group['patients'] }}</span>
                                <span class="text-right text-ink-2">{{ $group['male'] }} / {{ $group['female'] }}</span>
                            </button>
                            <div x-show="open" x-cloak class="border-t border-line bg-surface/50 px-5 py-3">
                                <div class="overflow-x-auto">
                                    <table class="w-full min-w-[720px] text-left text-xs">
                                        <thead class="text-muted">
                                            <tr><th class="py-1.5 font-semibold">Tanggal</th><th class="py-1.5 font-semibold">No. kunjungan</th><th class="py-1.5 font-semibold">Pasien</th><th class="py-1.5 font-semibold">Umur</th><th class="py-1.5 font-semibold">Unit</th><th class="py-1.5 font-semibold">Dokter</th><th class="py-1.5 font-semibold">Pengode</th><th class="py-1.5 font-semibold">Status kode</th></tr>
                                        </thead>
                                        <tbody class="divide-y divide-line">
                                            @foreach ($group['cases'] as $case)
                                                @php($v = $case->medicalRecord->visit)
                                                <tr wire:key="case-{{ $case->id }}">
                                                    <td class="py-1.5 text-ink-2">{{ $v->registered_at->translatedFormat('d M Y') }}</td>
                                                    <td class="py-1.5"><a href="{{ route('sim.records.show', [$workspace, $v->id]) }}" wire:navigate class="font-mono text-primary hover:underline">{{ $v->visit_number }}</a></td>
                                                    <td class="py-1.5 text-ink">{{ $v->patient->name }} <span class="font-mono text-muted">{{ $v->patient->rm_number }}</span>@if ($case->is_primary) <x-ui.chip tone="info">Utama</x-ui.chip>@endif</td>
                                                    <td class="py-1.5 text-ink-2">{{ (int) $v->patient->birth_date->diffInYears($v->registered_at) }} th · {{ $v->patient->sex->value === 'male' ? 'L' : 'P' }}</td>
                                                    <td class="py-1.5 text-ink-2">{{ $v->serviceUnit->name }}</td>
                                                    <td class="py-1.5 text-ink-2">{{ $v->doctor?->name ?? '–' }}</td>
                                                    <td class="py-1.5 text-ink-2">{{ $case->coder?->name ?? '–' }}</td>
                                                    <td class="py-1.5"><x-ui.chip :tone="$case->verification_status->color()">{{ $case->verification_status->label() }}</x-ui.chip></td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.card>
    @else
        <x-ui.card padding="p-0" class="overflow-hidden">
            @if ($doctors->isEmpty())
                <x-ui.empty-state image="kosong-data" title="Belum ada kunjungan pada periode ini" description="Coba perluas periode atau ubah saringan." class="py-8" />
            @else
                <div class="grid grid-cols-[minmax(0,1fr)_7rem_7rem_7rem] gap-3 border-b border-line bg-surface px-5 py-2.5 text-xs font-semibold uppercase tracking-wide text-muted">
                    <span>Dokter (fiktif)</span><span class="text-right">Kunjungan</span><span class="text-right">Selesai</span><span class="text-right">RME final</span>
                </div>
                <div class="divide-y divide-line">
                    @foreach ($doctors as $group)
                        <div x-data="{ open: false }" wire:key="doc-{{ $group['doctor']->id }}">
                            <button type="button" x-on:click="open = ! open" :aria-expanded="open"
                                class="grid w-full grid-cols-[minmax(0,1fr)_7rem_7rem_7rem] items-center gap-3 px-5 py-3 text-left text-sm transition hover:bg-primary-50/60">
                                <span class="flex min-w-0 items-center gap-1.5">
                                    <flux:icon.chevron-right variant="micro" class="shrink-0 text-muted transition" x-bind:class="open && 'rotate-90'" />
                                    <span class="truncate font-semibold text-ink">{{ $group['doctor']->name }}</span>
                                    <span class="truncate text-xs text-muted">{{ $group['doctor']->position ?? $group['doctor']->profession }}</span>
                                </span>
                                <span class="text-right font-bold text-ink">{{ $group['visits']->count() }}</span>
                                <span class="text-right text-ink-2">{{ $group['done'] }}</span>
                                <span class="text-right text-ink-2">{{ $group['final'] }}</span>
                            </button>
                            <div x-show="open" x-cloak class="border-t border-line bg-surface/50 px-5 py-3">
                                <div class="overflow-x-auto">
                                    <table class="w-full min-w-[640px] text-left text-xs">
                                        <thead class="text-muted">
                                            <tr><th class="py-1.5 font-semibold">Tanggal</th><th class="py-1.5 font-semibold">No. kunjungan</th><th class="py-1.5 font-semibold">Pasien</th><th class="py-1.5 font-semibold">Unit</th><th class="py-1.5 font-semibold">Diagnosis utama</th><th class="py-1.5 font-semibold">Status</th></tr>
                                        </thead>
                                        <tbody class="divide-y divide-line">
                                            @foreach ($group['visits'] as $v)
                                                @php($dx = $v->medicalRecord?->codes->first())
                                                <tr wire:key="dv-{{ $v->id }}">
                                                    <td class="py-1.5 text-ink-2">{{ $v->registered_at->translatedFormat('d M Y') }}</td>
                                                    <td class="py-1.5"><a href="{{ route('sim.records.show', [$workspace, $v->id]) }}" wire:navigate class="font-mono text-primary hover:underline">{{ $v->visit_number }}</a></td>
                                                    <td class="py-1.5 text-ink">{{ $v->patient->name }} <span class="font-mono text-muted">{{ $v->patient->rm_number }}</span></td>
                                                    <td class="py-1.5 text-ink-2">{{ $v->serviceUnit->name }}</td>
                                                    <td class="py-1.5 text-ink-2">@if ($dx)<span class="font-mono font-semibold text-primary-800">{{ $dx->referenceCode->code }}</span> {{ $dx->referenceCode->description }}@else<span class="italic text-muted">belum dikode</span>@endif</td>
                                                    <td class="py-1.5"><x-ui.chip :tone="$v->status->color()" dot>{{ $v->status->label() }}</x-ui.chip></td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.card>
    @endif
</div>
