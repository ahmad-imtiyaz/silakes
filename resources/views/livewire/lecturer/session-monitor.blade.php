@php($status = $session->status)
<div>
    {{-- Pembaruan otomatis hanya selama sesi berjalan dan tidak dijeda. --}}
    @if ($live && ! $paused)
        <div wire:poll.10s wire:key="monitor-poller" class="hidden"></div>
    @endif

    <x-ui.page-header :title="'Pantau: '.$session->scenario->title" :back="route('lecturer.sessions.show', $session)" back-label="Kelola sesi"
        :description="$session->practicumClass->course->name.' · Kelas '.$session->practicumClass->name.' · '.($session->room?->name ?? 'Tanpa ruang').' · '.$session->starts_at->translatedFormat('l, d M Y H:i').'–'.$session->ends_at->format('H:i')">
        <x-slot:actions>
            <x-ui.chip :tone="$status->color()" dot>{{ $status->label() }}</x-ui.chip>
            @if ($live)
                <flux:button :icon="$paused ? 'play' : 'pause'" wire:click="togglePause">{{ $paused ? 'Lanjutkan pembaruan' : 'Jeda pembaruan' }}</flux:button>
            @endif
            <flux:button icon="printer" :href="route('lecturer.monitor.print', $session)" target="_blank">Daftar hadir & observasi</flux:button>
            @if (count($groups) > 0)
                <flux:button icon="clipboard-document-check" :href="route('lecturer.grading.index', ['sesi' => $session->id, 'status' => 'semua'])" wire:navigate>Penilaian</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    {{-- Pita status --}}
    @if ($live)
        <div class="mb-6 grid gap-4 lg:grid-cols-3">
            <div class="card relative overflow-hidden bg-linear-to-br from-primary-900 to-primary p-5 text-white lg:col-span-2">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div wire:ignore x-data="{
                            end: {{ $session->ends_at->getTimestampMs() }},
                            now: Date.now(),
                            init() { setInterval(() => this.now = Date.now(), 1000) },
                            get text() {
                                const diff = Math.round((this.end - this.now) / 1000);
                                const abs = Math.abs(diff), d = Math.floor(abs / 86400), h = Math.floor(abs % 86400 / 3600), m = Math.floor(abs % 3600 / 60), s = abs % 60;
                                const pad = (n) => String(n).padStart(2, '0');
                                if (d > 0) return (diff < 0 ? 'lewat ' : '') + d + ' hari ' + h + ' jam';
                                return (diff < 0 ? 'lewat ' : '') + pad(h) + ':' + pad(m) + ':' + pad(s);
                            },
                            get over() { return this.now > this.end },
                        }">
                        <div class="text-sm font-medium text-primary-200" x-text="over ? 'Melewati jam selesai' : 'Waktu tersisa'">Waktu tersisa</div>
                        <div class="mt-1 font-mono text-4xl font-extrabold tracking-wider" :class="over && 'text-warning'" x-text="text">--:--:--</div>
                    </div>
                    <div class="text-right">
                        <div class="text-sm font-medium text-primary-200">Kode presensi</div>
                        <div class="mt-1 font-mono text-3xl font-extrabold tracking-[0.25em]">{{ $session->attendance_code }}</div>
                    </div>
                </div>
                <p class="mt-3 flex items-center gap-2 text-xs text-primary-100">
                    @if ($paused)
                        <flux:icon.pause-circle variant="micro" /> Pembaruan dijeda. Angka terakhir {{ $refreshedAt->format('H:i:s') }}.
                    @else
                        <span class="relative flex size-2"><span class="absolute inline-flex size-full animate-ping rounded-full bg-success opacity-75 motion-reduce:animate-none"></span><span class="relative inline-flex size-2 rounded-full bg-success"></span></span>
                        Diperbarui otomatis tiap 10 detik · terakhir {{ $refreshedAt->format('H:i:s') }}
                    @endif
                </p>
                <flux:icon.signal class="absolute -right-4 -bottom-6 size-36 text-white/10" />
            </div>
            <x-ui.stat label="Perlu perhatian" :value="$totals['attention'].' kelompok'" icon="exclamation-triangle" :tone="$totals['attention'] > 0 ? 'warning' : 'success'"
                :hint="'Diam '.\App\Practicum\SessionMonitor::IDLE_MINUTES.'+ menit, anggota belum hadir, atau belum berperan'" />
        </div>
    @elseif ($status === \App\Enums\SessionStatus::Ready)
        <p class="mb-6 rounded-2xl bg-primary-50 p-4 text-sm text-primary-700"><strong>Sesi belum dibuka.</strong> Halaman ini memeriksa kesiapan ruang dan peran. Pembaruan otomatis aktif setelah sesi dibuka dari halaman kelola sesi.</p>
    @elseif (in_array($status, [\App\Enums\SessionStatus::Closed, \App\Enums\SessionStatus::Evaluated], true))
        <p class="mb-6 rounded-2xl bg-surface p-4 text-sm text-ink-2 ring-1 ring-line"><strong>Sesi sudah ditutup.</strong> Angka di bawah adalah rekap akhir; pembaruan otomatis tidak berjalan.</p>
    @else
        <p class="mb-6 rounded-2xl bg-surface p-4 text-sm text-ink-2 ring-1 ring-line">Sesi masih terencana. Siapkan sesi dari halaman kelola agar ruang simulasi kelompok dibuat.</p>
    @endif

    {{-- Angka utama --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Mahasiswa hadir" :value="$totals['present'].' / '.$totals['students']" icon="user-group" tone="success" />
        <x-ui.stat label="Kelompok sedang bekerja" :value="$totals['active'].' / '.$totals['groups']" icon="bolt" tone="teal" hint="Ada tindakan dalam 15 menit terakhir" />
        <x-ui.stat label="Sudah mengumpulkan" :value="$totals['submitted'].' / '.$totals['groups']" icon="inbox-arrow-down" tone="sky" />
        <x-ui.stat label="Rata-rata langkah selesai" :value="$totals['steps_percent'] === null ? '–' : angka($totals['steps_percent'], 1).'%'" icon="list-bullet" hint="Dari checklist langkah tugas skenario" />
    </div>

    @if (count($groups) === 0)
        <x-ui.card><x-ui.empty-state title="Ruang simulasi belum dibuat" description="Klik “Siapkan sesi” di halaman kelola sesi untuk membuat ruang simulasi setiap kelompok." /></x-ui.card>
    @else
        <div class="grid gap-6 xl:grid-cols-3">
            {{-- Kartu kelompok --}}
            <div class="xl:col-span-2">
                <h2 class="mb-3 text-lg font-extrabold text-primary-900">Kelompok</h2>
                <div class="grid gap-5 md:grid-cols-2">
                    @foreach ($groups as $group)
                        @php($ws = $group['workspace'])
                        @php($percent = $group['steps_total'] > 0 ? round($group['steps_done'] / $group['steps_total'] * 100) : 0)
                        <x-ui.card wire:key="group-{{ $ws->id }}" padding="p-5" :class="$group['attention'] !== [] ? 'ring-2 ring-warning/50' : ''">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <h3 class="font-bold text-ink">{{ $group['name'] }}</h3>
                                    <p class="text-xs text-muted">Ruang #{{ $ws->id }}{{ $ws->reset_count > 0 ? ' · reset '.$ws->reset_count.'×' : '' }}</p>
                                </div>
                                <x-ui.chip :tone="$group['status']->color()" dot>{{ $group['status']->label() }}</x-ui.chip>
                            </div>

                            <div class="mt-4">
                                <div class="mb-1 flex justify-between text-xs"><span class="font-semibold text-ink-2">Langkah tugas</span><span class="text-muted">{{ $group['steps_done'] }} / {{ $group['steps_total'] }}</span></div>
                                <div class="h-2 overflow-hidden rounded-full bg-primary-50" role="progressbar" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100" aria-label="Langkah selesai {{ $group['name'] }}">
                                    <div class="h-full rounded-full bg-primary transition-all duration-300" style="width: {{ $percent }}%"></div>
                                </div>
                            </div>

                            <div class="mt-3 rounded-xl bg-surface px-3 py-2 text-xs">
                                <div class="flex justify-between gap-2 text-muted"><span>{{ $group['actions'] }} tindakan tercatat</span>
                                    @if ($group['last'])<span title="{{ $group['last']->created_at->translatedFormat('d M Y H:i:s') }}">{{ $group['last']->created_at->diffForHumans() }}</span>@endif
                                </div>
                                @if ($group['last'])
                                    @php($lastRole = \App\Enums\SimRole::tryFrom((string) $group['last']->getProperty('sim_role')))
                                    <div class="mt-1 line-clamp-2 text-ink-2">{{ $group['last']->description }}</div>
                                    <div class="text-muted">{{ collect($group['members'])->first(fn ($m) => $m['user']->id === (int) $group['last']->causer_id)['user']->name ?? 'Dosen/sistem' }}{{ $lastRole ? ' · '.$lastRole->label() : '' }}</div>
                                @else
                                    <div class="mt-1 text-muted">Belum ada tindakan sejak data dimuat.</div>
                                @endif
                            </div>

                            @if ($group['attention'] !== [])
                                <ul class="mt-3 space-y-1 rounded-xl bg-warning-bg px-3 py-2 text-xs text-warning-text">
                                    @foreach ($group['attention'] as $flag)
                                        <li class="flex items-start gap-1.5"><flux:icon.exclamation-triangle variant="micro" class="mt-px shrink-0" /> {{ $flag }}</li>
                                    @endforeach
                                </ul>
                            @endif

                            <ul class="mt-3 divide-y divide-line">
                                @foreach ($group['members'] as $member)
                                    <li class="flex items-center gap-2.5 py-2" wire:key="gm-{{ $ws->id }}-{{ $member['user']->id }}">
                                        <x-ui.avatar :user="$member['user']" size="size-7" />
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center gap-1.5 text-sm font-semibold text-ink">
                                                <span class="truncate">{{ $member['user']->name }}</span>
                                                @if ($member['attendance'])
                                                    <flux:icon.check-badge variant="mini" class="shrink-0 text-success" title="Hadir {{ \App\Practicum\SessionMonitor::clock($member['attendance']->checked_in_at) }}" />
                                                @endif
                                            </div>
                                            <div class="text-[11px] text-muted">
                                                {{ $member['attendance'] ? 'Hadir '.\App\Practicum\SessionMonitor::clock($member['attendance']->checked_in_at) : 'Belum hadir' }}
                                                · {{ $member['roles'] === [] ? 'belum berperan' : collect($member['roles'])->map->label()->join(', ') }}
                                            </div>
                                        </div>
                                        <span class="shrink-0 text-xs font-semibold text-ink-2" title="Tindakan tercatat">{{ $member['actions'] }}</span>
                                    </li>
                                @endforeach
                            </ul>

                            <div class="mt-3 flex flex-wrap gap-2 border-t border-line pt-3">
                                <flux:button size="sm" variant="ghost" icon="eye" :href="route('sim.home', $ws)" target="_blank">Buka ruang</flux:button>
                                @if ($this->canObserve())
                                    <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="openObservation({{ $ws->id }})">Catat observasi</flux:button>
                                @endif
                                <flux:button size="sm" variant="ghost" icon="queue-list" wire:click="$set('feedGroup', '{{ $ws->id }}')" x-on:click="document.getElementById('aliran-aktivitas')?.scrollIntoView({ behavior: 'smooth' })">Aktivitas</flux:button>
                            </div>
                        </x-ui.card>
                    @endforeach
                </div>
            </div>

            <div class="space-y-6">
                {{-- Progres per langkah --}}
                <x-ui.card>
                    <h2 class="text-base font-extrabold text-primary-900">Progres per langkah</h2>
                    <p class="mb-3 text-xs text-muted">Sama dengan checklist langkah yang dicentang mahasiswa.</p>
                    @if ($stepSummary === [])
                        <p class="text-sm text-muted">Skenario ini belum punya langkah tugas.</p>
                    @else
                        <ol class="space-y-3">
                            @foreach ($stepSummary as $row)
                                @php($w = $row['total'] > 0 ? round($row['done'] / $row['total'] * 100) : 0)
                                <li wire:key="step-{{ $row['step']->id }}">
                                    <div class="flex items-start justify-between gap-3 text-sm">
                                        <span class="min-w-0"><span class="font-semibold text-primary-700">{{ $row['step']->position }}.</span> <span class="text-ink-2">{{ $row['step']->instruction }}</span></span>
                                        <span class="shrink-0 text-xs font-semibold text-ink">{{ $row['done'] }}/{{ $row['total'] }}</span>
                                    </div>
                                    @if ($row['step']->required_sim_role)
                                        <div class="mt-0.5 text-[11px] text-muted">Peran: {{ $row['step']->required_sim_role->label() }}</div>
                                    @endif
                                    <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-primary-50"><div class="h-full rounded-full bg-success transition-all duration-300" style="width: {{ $w }}%"></div></div>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </x-ui.card>

                {{-- Catatan observasi --}}
                <x-ui.card>
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="text-base font-extrabold text-primary-900">Catatan observasi</h2>
                            <p class="text-xs text-muted">Hanya terlihat dosen; ikut di lembar penilaian dan cetak daftar hadir.</p>
                        </div>
                        @if ($this->canObserve())
                            <flux:button size="sm" variant="primary" icon="plus" wire:click="openObservation">Catat</flux:button>
                        @endif
                    </div>
                    @if ($observations->isEmpty())
                        <p class="mt-4 text-sm text-muted">Belum ada catatan. Tulis hal yang teramati, mis. kelompok yang kesulitan atau kendala ruang.</p>
                    @else
                        <ul class="mt-3 divide-y divide-line">
                            @foreach ($observations as $obs)
                                <li class="py-2.5" wire:key="obs-{{ $obs->id }}">
                                    <div class="flex items-center justify-between gap-2 text-xs text-muted">
                                        <span>{{ $obs->created_at->format('H:i') }} · <span class="font-semibold text-primary-700">{{ $obs->workspace ? \App\Practicum\SessionMonitor::groupName($obs->workspace) : 'Seluruh kelas' }}</span></span>
                                        @if ($obs->author_id === auth()->id() && $status !== \App\Enums\SessionStatus::Evaluated)
                                            <button type="button" wire:click="deleteObservation({{ $obs->id }})" class="rounded p-1 text-muted hover:bg-danger-bg hover:text-danger-text" aria-label="Hapus catatan"><flux:icon.trash variant="micro" /></button>
                                        @endif
                                    </div>
                                    <p class="mt-0.5 text-sm whitespace-pre-line text-ink-2">{{ $obs->note }}</p>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-ui.card>
            </div>
        </div>

        {{-- Hasil kerja per kelompok --}}
        <x-ui.card padding="p-0" class="mt-6 overflow-hidden">
            <div class="px-6 pt-5 pb-3">
                <h2 class="text-base font-extrabold text-primary-900">Hasil kerja per kelompok</h2>
                <p class="text-xs text-muted">Dihitung dari jejak aktivitas sejak data terakhir dimuat; angkanya sama dengan kartu Hasil kerja di lembar penilaian.</p>
            </div>
            @if ($outputs['rows'] === [])
                <p class="px-6 pb-5 text-sm text-muted">Belum ada hasil kerja yang tercatat.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-6 py-2.5">Hasil kerja</th>
                                @foreach ($outputs['groups'] as $name)
                                    <th class="px-4 py-2.5 text-right">{{ $name }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($outputs['rows'] as $row)
                                <tr>
                                    <td class="px-6 py-2.5 text-ink-2">{{ $row['label'] }}</td>
                                    @foreach ($row['values'] as $value)
                                        <td @class(['px-4 py-2.5 text-right tabular-nums', 'font-bold text-ink' => $value > 0, 'text-muted' => $value === 0])>{{ $value }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>

        {{-- Aliran aktivitas --}}
        <x-ui.card padding="p-0" class="mt-6 overflow-hidden" id="aliran-aktivitas">
            <div class="flex flex-wrap items-end justify-between gap-3 px-6 pt-5 pb-3">
                <div>
                    <h2 class="text-base font-extrabold text-primary-900">Aliran aktivitas</h2>
                    <p class="text-xs text-muted">{{ \App\Practicum\SessionMonitor::FEED_LIMIT }} tindakan terbaru di ruang simulasi sesi ini.</p>
                </div>
                <div class="w-56">
                    <flux:select wire:model.live="feedGroup" aria-label="Saring kelompok">
                        <flux:select.option value="">Semua kelompok</flux:select.option>
                        @foreach ($groupNames as $id => $name)
                            <flux:select.option :value="(string) $id">{{ $name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>
            </div>
            @if ($feed->isEmpty())
                <p class="px-6 pb-5 text-sm text-muted">Belum ada tindakan tercatat{{ $feedGroup !== '' ? ' di kelompok ini' : '' }}.</p>
            @else
                <ul class="divide-y divide-line border-t border-line">
                    @foreach ($feed as $activity)
                        @php($role = \App\Enums\SimRole::tryFrom((string) $activity->getProperty('sim_role')))
                        @php($wsId = (int) $activity->getProperty('sim_workspace_id'))
                        <li class="flex items-start gap-3 px-6 py-2.5 text-sm" wire:key="act-{{ $activity->id }}">
                            <span class="w-20 shrink-0 pt-0.5 text-xs text-muted">{{ $activity->created_at?->isToday() ? $activity->created_at->format('H:i:s') : $activity->created_at?->translatedFormat('d M H:i') }}</span>
                            <span class="w-28 shrink-0"><x-ui.chip tone="info">{{ $groupNames[$wsId] ?? '–' }}</x-ui.chip></span>
                            <span class="min-w-0 flex-1">
                                <span class="text-ink-2">{{ $activity->description }}</span>
                                <span class="block text-xs text-muted">{{ $activity->causer?->name ?? 'Sistem' }}{{ $role ? ' · '.$role->label() : '' }}{{ $activity->getProperty('reason') ? ' · alasan: '.$activity->getProperty('reason') : '' }}</span>
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>
    @endif

    {{-- Modal catatan observasi --}}
    @if ($this->canObserve())
        <flux:modal name="observation" class="w-full max-w-lg">
            <form wire:submit="saveObservation" class="space-y-5">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Catat observasi</h2>
                    <p class="text-sm text-muted">Catatan hanya terlihat dosen dan menjadi bukti pelaksanaan praktikum. Tidak mengubah nilai rubrik.</p>
                </div>
                <flux:select wire:model="obsWorkspace" label="Untuk">
                    <flux:select.option value="">Seluruh kelas</flux:select.option>
                    @foreach ($groupNames as $id => $name)
                        <flux:select.option :value="(string) $id">{{ $name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:textarea wire:model="obsNote" label="Catatan" rows="4" :maxlength="\App\Actions\Practicum\RecordSessionObservation::MAX_LENGTH"
                    placeholder="mis. Kelompok sempat salah memilih penjamin, sudah diarahkan membaca kartu pasien." />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Simpan catatan</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
