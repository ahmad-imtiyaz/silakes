<div>
    <x-ui.page-header title="Perencanaan Kegiatan" description="Rencana Usulan Kegiatan (RUK) disusun Penanggung Jawab Program dan disetujui Kepala Puskesmas sebelum menjadi Rencana Pelaksanaan Kegiatan (RPK). Baris RPK yang disetujui tampil di kalender kegiatan.">
        <x-slot:actions>
            @if ($tab === 'kalender')
                <flux:button icon="printer" :href="route('sim.puskesmas.calendar.print', [$workspace, 'bulan' => $month, 'program' => $program])" target="_blank">Cetak kalender</flux:button>
            @elseif ($canManage)
                <flux:button variant="primary" icon="document-plus" wire:click="openCreate">Susun RUK baru</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-4 inline-flex flex-wrap rounded-xl border border-line bg-white p-1" role="tablist" aria-label="Bagian perencanaan">
        @foreach ($tabs as $key => $label)
            <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $tab === $key, 'text-ink-2 hover:bg-primary-50' => $tab !== $key])>
                {{ $label }}
            </button>
        @endforeach
    </div>

    <div class="mb-4 flex flex-wrap items-end gap-3">
        @if ($tab === 'rencana')
            <div class="w-36">
                <flux:select wire:model.live="year" label="Tahun">
                    @foreach ($years as $option)
                        <flux:select.option value="{{ $option }}">{{ $option }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
        @else
            <div class="w-44"><flux:input type="month" wire:model.live="month" label="Bulan" /></div>
        @endif
        <div class="w-72">
            <flux:select wire:model.live="program" label="Program">
                <flux:select.option value="">Semua program</flux:select.option>
                @foreach ($programs as $option)
                    <flux:select.option value="{{ $option->id }}">{{ $option->code }} – {{ $option->name }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
    </div>

    @if ($tab === 'rencana')
        <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.stat label="RUK" :value="$stats['ruk']" icon="document-text" :hint="'Tahun '.$yearValue" />
            <x-ui.stat label="RPK" :value="$stats['rpk']" icon="calendar-days" tone="teal" hint="Disusun dari RUK yang disetujui" />
            <x-ui.stat label="Menunggu persetujuan" :value="$stats['submitted']" icon="clock" :tone="$stats['submitted'] > 0 ? 'warning' : 'success'" hint="Diputuskan Kepala Puskesmas" />
            <x-ui.stat label="Disetujui" :value="$stats['approved']" icon="check-badge" tone="sky" hint="RUK dan RPK" />
        </div>

        <x-ui.card padding="p-0" class="overflow-hidden">
            <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
            @if ($rows->isEmpty())
                <x-ui.empty-state title="Belum ada program" description="Susun profil program lebih dulu di menu Profil Program & Indikator." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5">Program</th>
                                <th class="px-4 py-2.5">RUK {{ $yearValue }}</th>
                                <th class="px-4 py-2.5">RPK {{ $yearValue }}</th>
                                <th class="px-5 py-2.5 text-right">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($rows as $row)
                                <tr wire:key="plan-row-{{ $row['program']->id }}" class="align-top hover:bg-surface/60">
                                    <td class="px-5 py-3"><div class="font-semibold text-ink">{{ $row['program']->name }}</div><div class="text-xs text-muted">{{ $row['program']->code }} · {{ $row['program']->cluster }}</div></td>
                                    @foreach (['ruk', 'rpk'] as $kind)
                                        @php($plan = $row[$kind])
                                        <td class="px-4 py-3">
                                            @if ($plan)
                                                <a href="{{ route('sim.puskesmas.plan', [$workspace, $plan->id]) }}" wire:navigate class="font-mono text-xs font-semibold text-primary hover:text-primary-700">{{ $plan->plan_number }}</a>
                                                <x-ui.chip :tone="$plan->status->color()" class="ml-1">{{ $plan->status->label() }}</x-ui.chip>
                                                <div class="mt-1 text-xs text-muted">{{ $plan->lines_count }} baris kegiatan · {{ rupiah((float) $plan->lines_sum_cost_estimate) }}</div>
                                            @else
                                                <span class="text-xs text-muted">Belum disusun</span>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td class="px-5 py-3 text-right">
                                        @if ($canManage && $row['ruk']?->status === \App\Enums\ActivityPlanStatus::Approved && $row['rpk'] === null)
                                            <flux:button size="sm" variant="primary" icon="arrow-right-circle" wire:click="buildRpk({{ $row['ruk']->id }})" wire:confirm="Susun RPK dari {{ $row['ruk']->plan_number }}? Setiap baris RUK menjadi satu baris RPK per bulan yang tersisa.">Susun RPK dari RUK</flux:button>
                                        @elseif ($row['ruk'] === null && $canManage)
                                            <flux:button size="sm" icon="document-plus" wire:click="openCreate({{ $row['program']->id }})">Susun RUK</flux:button>
                                        @elseif ($row['rpk'])
                                            <flux:button size="sm" variant="ghost" icon="calendar-days" wire:click="$set('tab', 'kalender')">Kalender</flux:button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>
        <p class="mt-3 text-xs text-muted">Alur: RUK (draf) → diajukan → disetujui Kepala Puskesmas → <em>Susun RPK dari RUK</em> → tanggal pelaksanaan diisi → RPK diajukan → disetujui → baris RPK bisa dicatat pelaksanaannya di Pencatatan Kegiatan.</p>
    @else
        <div class="mb-6 grid gap-4 sm:grid-cols-3">
            <x-ui.stat label="Terlaksana" :value="$counts['done'] ?? 0" icon="check-circle" tone="teal" :hint="$monthStart->translatedFormat('F Y')" />
            <x-ui.stat label="Belum jatuh tempo" :value="$counts['upcoming'] ?? 0" icon="calendar" tone="sky" hint="Tanggal rencana belum lewat" />
            <x-ui.stat label="Terlewat" :value="$counts['missed'] ?? 0" icon="exclamation-triangle" :tone="($counts['missed'] ?? 0) > 0 ? 'danger' : 'success'" hint="Lewat tanggal tanpa catatan kegiatan (V-5)" />
        </div>

        <x-ui.card padding="p-0" class="overflow-hidden">
            <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
            @if ($entries === [])
                <x-ui.empty-state title="Tidak ada kegiatan terjadwal" description="Kalender diisi baris RPK yang sudah disetujui Kepala Puskesmas pada bulan ini." />
            @else
                <ul class="divide-y divide-line">
                    @foreach (collect($entries)->groupBy(fn ($e) => $e['line']->planned_on->toDateString()) as $date => $items)
                        <li class="flex gap-4 px-5 py-3" wire:key="cal-{{ $date }}">
                            @php($day = \Carbon\CarbonImmutable::parse($date))
                            <div class="w-16 shrink-0 text-center">
                                <div class="font-display text-2xl font-extrabold text-primary-800">{{ $day->format('d') }}</div>
                                <div class="text-xs text-muted">{{ $day->translatedFormat('D, M') }}</div>
                            </div>
                            <div class="min-w-0 flex-1 space-y-2">
                                @foreach ($items as $entry)
                                    <div class="flex flex-wrap items-start justify-between gap-2 rounded-xl border border-line px-3 py-2" wire:key="cal-line-{{ $entry['line']->id }}">
                                        <div>
                                            <div class="font-semibold text-ink">{{ $entry['line']->name }}</div>
                                            <div class="text-xs text-muted">{{ $entry['line']->plan->program->code }} · {{ $entry['line']->networkUnit?->name ?? $entry['line']->location ?? '–' }}{{ $entry['line']->region ? ', '.$entry['line']->region->name : '' }} · pelaksana {{ $entry['line']->executor?->name ?? '–' }} · target {{ angka($entry['line']->target_value) }} {{ $entry['line']->target_unit }}</div>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <x-ui.chip :tone="\App\Simulation\Puskesmas\ActivityCalendar::color($entry['status'])">{{ \App\Simulation\Puskesmas\ActivityCalendar::label($entry['status']) }}</x-ui.chip>
                                            @if ($entry['activity'])
                                                <a href="{{ route('sim.puskesmas.activity', [$workspace, $entry['activity']->id]) }}" wire:navigate class="font-mono text-xs font-semibold text-primary hover:text-primary-700">{{ $entry['activity']->activity_number }}</a>
                                            @endif
                                            <a href="{{ route('sim.puskesmas.plan', [$workspace, $entry['line']->sim_activity_plan_id]) }}" wire:navigate class="font-mono text-xs text-muted hover:text-primary">{{ $entry['line']->plan->plan_number }}</a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>
    @endif

    @if ($canManage)
        <flux:modal name="plan-create" class="w-full max-w-lg">
            <form wire:submit="create" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Susun RUK baru</h2>
                    <p class="text-sm text-muted">Satu RUK per program per tahun. Baris kegiatan ditambahkan setelah RUK dibuat.</p>
                </div>
                <flux:select wire:model="newProgram" label="Program">
                    @foreach ($programs->where('is_active', true) as $option)
                        <flux:select.option value="{{ $option->id }}">{{ $option->code }} – {{ $option->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model="newYear" label="Tahun rencana">
                    @foreach (range((int) now()->year - 1, (int) now()->year + 1) as $option)
                        <flux:select.option value="{{ $option }}">{{ $option }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:textarea wire:model="newNotes" label="Catatan (opsional)" rows="3" placeholder="mis. dasar penyusunan: capaian tahun lalu, masalah prioritas" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Buat RUK</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
