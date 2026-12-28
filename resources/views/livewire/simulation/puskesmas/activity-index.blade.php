<div>
    <x-ui.page-header title="Pencatatan Kegiatan & Sasaran" description="Register kegiatan dalam dan luar gedung beserta pesertanya, dan register sasaran per orang dengan pengenal SAS- agar jumlah orang yang dilayani bisa dibedakan dari jumlah kunjungan.">
        <x-slot:actions>
            @if ($tab === 'kegiatan')
                <flux:button icon="printer" :href="route('sim.puskesmas.activities.print', [$workspace, 'bulan' => $month, 'program' => $program])" target="_blank">Cetak register kegiatan</flux:button>
                @if ($canRecord)
                    <flux:button variant="primary" icon="plus" wire:click="openActivityForm">Catat kegiatan</flux:button>
                @endif
            @else
                <flux:button icon="printer" :href="route('sim.puskesmas.targets.print', [$workspace, 'kelompok' => $group, 'desa' => $region, 'posyandu' => $network, 'status' => $status])" target="_blank">Cetak register sasaran</flux:button>
                @if ($canRegister)
                    <flux:button variant="primary" icon="user-plus" wire:click="openTargetForm">Data sasaran baru</flux:button>
                @endif
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-4 inline-flex flex-wrap rounded-xl border border-line bg-white p-1" role="tablist" aria-label="Bagian register">
        @foreach ($tabs as $key => $label)
            <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $tab === $key, 'text-ink-2 hover:bg-primary-50' => $tab !== $key])>
                {{ $label }}
            </button>
        @endforeach
    </div>

    @if ($tab === 'kegiatan')
        <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.stat label="Kegiatan" :value="$activities->count()" icon="calendar-days" :hint="$monthStart->translatedFormat('F Y')" />
            <x-ui.stat label="Kunjungan dilayani" :value="$totals['visits']" icon="arrow-path" tone="sky" hint="Jumlah kehadiran yang dilayani" />
            <x-ui.stat label="Orang dilayani" :value="$totals['people']" icon="user" tone="teal" hint="Pengenal sasaran berbeda" />
            <x-ui.stat label="Peserta tanpa pengenal" :value="$totals['unidentified']" icon="question-mark-circle" tone="warning" hint="Tidak ikut dihitung cakupan" />
        </div>

        <div class="mb-4 flex flex-wrap items-end gap-3">
            <div class="w-44"><flux:input type="month" wire:model.live="month" label="Bulan" /></div>
            <div class="w-72">
                <flux:select wire:model.live="program" label="Program">
                    <flux:select.option value="">Semua program</flux:select.option>
                    @foreach ($programs as $option)
                        <flux:select.option value="{{ $option->id }}">{{ $option->code }} – {{ $option->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
        </div>

        <x-ui.card padding="p-0" class="overflow-hidden">
            <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
            @if ($activities->isEmpty())
                <x-ui.empty-state title="Belum ada kegiatan pada bulan ini" description="Kegiatan Posyandu, penyuluhan, dan kunjungan yang dicatat ke program akan tampil di sini." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5">Kegiatan</th>
                                <th class="px-4 py-2.5">Program &amp; jenis</th>
                                <th class="px-4 py-2.5">Tempat</th>
                                <th class="px-4 py-2.5">Pelaksana</th>
                                <th class="px-4 py-2.5">Rencana (RPK)</th>
                                <th class="px-4 py-2.5 text-right">Kunjungan</th>
                                <th class="px-4 py-2.5 text-right">Orang</th>
                                <th class="px-5 py-2.5">Hasil &amp; tindak lanjut</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($activities as $activity)
                                @php($count = \App\Simulation\Puskesmas\ActivityRegister::counts($activity))
                                <tr wire:key="activity-{{ $activity->id }}" class="align-top hover:bg-surface/60">
                                    <td class="whitespace-nowrap px-5 py-3"><a href="{{ route('sim.puskesmas.activity', [$workspace, $activity->id]) }}" wire:navigate class="font-mono text-xs font-semibold text-primary hover:text-primary-700">{{ $activity->activity_number }}</a><div class="text-xs text-muted">{{ $activity->held_on->translatedFormat('d M Y') }}</div></td>
                                    <td class="px-4 py-3"><div class="text-ink">{{ $activity->program->activityKindName($activity->activity_kind) }}</div><div class="text-xs text-muted">{{ $activity->program->code }} · {{ $activity->setting->label() }}</div></td>
                                    <td class="px-4 py-3 text-ink-2">{{ $activity->networkUnit?->name ?? $activity->serviceUnit?->name ?? '–' }}@if ($activity->region)<div class="text-xs text-muted">{{ $activity->region->name }}</div>@endif</td>
                                    <td class="px-4 py-3 text-ink-2">{{ $activity->executor?->name ?? '–' }}</td>
                                    <td class="px-4 py-3">
                                        @if ($activity->planLine)
                                            <div class="font-mono text-xs text-ink-2">{{ $activity->planLine->plan->plan_number }}</div><div class="text-xs text-muted">jadwal {{ $activity->planLine->planned_on?->translatedFormat('d M') ?? '–' }}</div>
                                        @else
                                            <x-ui.chip tone="gray">di luar rencana</x-ui.chip>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right font-semibold tabular-nums text-ink">{{ $count['visits'] }}</td>
                                    <td class="px-4 py-3 text-right font-semibold tabular-nums text-ink">{{ $count['people'] }}@if ($count['unidentified'] > 0)<div class="text-xs font-normal text-warning-text">+{{ $count['unidentified'] }} tanpa pengenal</div>@endif</td>
                                    <td class="max-w-72 px-5 py-3 text-xs text-ink-2">{{ $activity->result_summary ?? '–' }}@if ($activity->follow_up)<div class="mt-1 text-muted">Tindak lanjut: {{ $activity->follow_up }}</div>@endif @if ($count['referred'] > 0)<div class="mt-1 text-warning-text">{{ $count['referred'] }} peserta dirujuk</div>@endif</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="border-t-2 border-line bg-surface/60 font-semibold">
                            <tr>
                                <td class="px-5 py-3 text-ink" colspan="5">Jumlah bulan {{ $monthStart->translatedFormat('F Y') }}</td>
                                <td class="px-4 py-3 text-right tabular-nums text-ink">{{ $totals['visits'] }}</td>
                                <td class="px-4 py-3 text-right tabular-nums text-ink">{{ $totals['people'] }}</td>
                                <td class="px-5 py-3 text-xs font-normal text-muted">Orang = pengenal sasaran berbeda dalam sebulan; satu orang yang dilayani dua kali tetap dihitung satu.</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </x-ui.card>
    @else
        <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.stat :label="'Sasaran '.mb_strtolower($settings->targetGroupName($group)).' aktif'" :value="$stats['active']" icon="users" tone="teal"
                :hint="$regions->map(fn ($r) => $r->name.' '.($stats['byRegion'][$r->id] ?? 0))->implode(' · ')" />
            <x-ui.stat label="Calon sasaran ganda" :value="$duplicateGroups->sum(fn ($g) => $g->count() - 1)" icon="document-duplicate" :tone="$duplicateGroups->isEmpty() ? 'success' : 'danger'" hint="Nama, tanggal lahir, dan desa sama" />
            <x-ui.stat label="Tertaut ke pasien" :value="$stats['linked']" icon="link" tone="sky" hint="Bisa dicatat dari kunjungan poli" />
            <x-ui.stat label="Nonaktif" :value="$stats['inactive']" icon="user-minus" hint="Pindah, ganda, atau keluar sasaran" />
        </div>

        @if ($duplicateGroups->isNotEmpty())
            <div class="mb-4 rounded-2xl border border-danger/30 bg-danger-bg px-5 py-4">
                <div class="flex items-center gap-2 font-bold text-danger-text"><flux:icon.exclamation-triangle variant="mini" /> Kemungkinan sasaran ganda</div>
                <p class="mt-1 text-sm text-danger-text">Orang yang sama terdata lebih dari sekali membuat penyebut cakupan terlalu besar. Periksa, lalu nonaktifkan data yang ganda dengan alasan.</p>
                <ul class="mt-3 space-y-2">
                    @foreach ($duplicateGroups as $twins)
                        <li class="flex flex-wrap items-center gap-2 text-sm" wire:key="dup-{{ $twins->first()->id }}">
                            @foreach ($twins as $twin)
                                <span class="rounded-lg bg-white px-2 py-1"><span class="font-mono text-xs font-semibold">{{ $twin->target_number }}</span> {{ $twin->name }} · {{ $twin->networkUnit?->name ?? $twin->region->name }} · didata {{ $twin->registered_on->translatedFormat('d M Y') }}</span>
                            @endforeach
                            @if ($canTidy)
                                <flux:button size="xs" variant="danger" icon="user-minus" wire:click="openDeactivate({{ $twins->last()->id }}, {{ $twins->first()->id }})">Nonaktifkan {{ $twins->last()->target_number }} sebagai ganda</flux:button>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="mb-4 flex flex-wrap items-end gap-3">
            <div class="w-44">
                <flux:select wire:model.live="group" label="Kelompok sasaran">
                    @foreach ($settings->targetGroups as $code => $option)
                        <flux:select.option value="{{ $code }}">{{ $option['name'] }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <div class="w-40">
                <flux:select wire:model.live="region" label="Desa">
                    <flux:select.option value="">Semua desa</flux:select.option>
                    @foreach ($regions as $option)
                        <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <div class="w-52">
                <flux:select wire:model.live="network" label="Posyandu / jejaring">
                    <flux:select.option value="">Semua jejaring</flux:select.option>
                    @foreach ($networks as $option)
                        <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <div class="w-36">
                <flux:select wire:model.live="status" label="Status">
                    @foreach ($statuses as $key => $label)
                        <flux:select.option value="{{ $key }}">{{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <div class="w-60"><flux:input wire:model.live.debounce.400ms="search" icon="magnifying-glass" label="Cari" placeholder="Nama, SAS-, orang tua" /></div>
        </div>

        <x-ui.card padding="p-0" class="overflow-hidden">
            <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
            @if ($targets->isEmpty())
                <x-ui.empty-state title="Sasaran tidak ditemukan" description="Coba saringan lain, atau data sasaran baru." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5">Pengenal &amp; nama</th>
                                <th class="px-4 py-2.5">Lahir &amp; umur</th>
                                <th class="px-4 py-2.5">Orang tua/wali</th>
                                <th class="px-4 py-2.5">Domisili &amp; jejaring</th>
                                <th class="px-4 py-2.5">Pasien</th>
                                <th class="px-4 py-2.5">Status</th>
                                @if ($canRegister || $canTidy)<th class="px-5 py-2.5"><span class="sr-only">Aksi</span></th>@endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($targets as $target)
                                <tr wire:key="target-{{ $target->id }}" @class(['hover:bg-surface/60', 'opacity-60' => ! $target->is_active])>
                                    <td class="px-5 py-3"><div class="font-mono text-xs font-semibold text-muted">{{ $target->target_number }}</div><div class="font-semibold text-ink">{{ $target->name }}</div><div class="text-xs text-muted">{{ $target->sex->label() }}</div></td>
                                    <td class="whitespace-nowrap px-4 py-3 text-ink-2">{{ $target->birth_date?->translatedFormat('d M Y') ?? '–' }}<div class="text-xs text-muted">{{ $target->ageLabel() }}</div></td>
                                    <td class="px-4 py-3 text-ink-2">{{ $target->guardian_name ?? '–' }}</td>
                                    <td class="px-4 py-3"><div class="text-ink">{{ $target->region->name }}</div><div class="text-xs text-muted">{{ $target->networkUnit?->name ?? 'tanpa jejaring' }}</div></td>
                                    <td class="px-4 py-3 font-mono text-xs text-ink-2">{{ $target->patient?->rm_number ?? '–' }}</td>
                                    <td class="px-4 py-3">
                                        <x-ui.chip :tone="$target->is_active ? 'success' : 'gray'" dot>{{ $target->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.chip>
                                        @unless ($target->is_active)
                                            <div class="mt-1 max-w-52 text-xs text-muted">{{ $target->inactive_reason }}{{ $target->duplicateOf ? ' · ganda dari '.$target->duplicateOf->target_number : '' }}</div>
                                        @endunless
                                    </td>
                                    @if ($canRegister || $canTidy)
                                        <td class="whitespace-nowrap px-5 py-3 text-right">
                                            @if ($target->is_active)
                                                @if ($canRegister)<flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="openTargetForm({{ $target->id }})">Ubah</flux:button>@endif
                                                @if ($canTidy)<flux:button size="sm" variant="ghost" icon="user-minus" wire:click="openDeactivate({{ $target->id }})">Nonaktifkan</flux:button>@endif
                                            @elseif ($canTidy)
                                                <flux:button size="sm" variant="ghost" icon="arrow-uturn-left" wire:click="openReactivate({{ $target->id }})">Aktifkan kembali</flux:button>
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($targets->hasPages())
                    <div class="border-t border-line px-5 py-3">{{ $targets->links() }}</div>
                @endif
            @endif
        </x-ui.card>
        <p class="mt-3 text-xs text-muted">Sasaran yang nonaktif tidak dihitung di pembilang maupun penyebut cakupan. Menonaktifkan sasaran sebagai ganda memindahkan riwayat pelayanannya ke sasaran asli.</p>
    @endif

    @include('livewire.simulation.puskesmas.partials.target-forms')
    @include('livewire.simulation.puskesmas.partials.activity-form')
</div>
