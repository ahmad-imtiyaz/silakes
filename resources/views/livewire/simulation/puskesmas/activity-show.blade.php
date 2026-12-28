<div>
    <a href="{{ route('sim.puskesmas.activities', [$workspace, 'bulan' => $activity->held_on->format('Y-m')]) }}" wire:navigate class="mb-2 inline-flex items-center gap-1 text-sm font-semibold text-primary hover:text-primary-700"><flux:icon.arrow-left class="size-4" /> Register kegiatan</a>

    <x-ui.page-header :title="$activity->activity_number.' · '.$program->activityKindName($activity->activity_kind)" :description="$program->code.' '.$program->name.' · '.$activity->held_on->translatedFormat('d M Y').' · '.$activity->setting->label()">
        <x-slot:actions>
            @if ($canRecord)
                @if ($participants->isEmpty())
                    <flux:button variant="ghost" icon="trash" wire:click="deleteActivity" wire:confirm="Hapus kegiatan {{ $activity->activity_number }}?">Hapus</flux:button>
                @endif
                <flux:button icon="pencil-square" wire:click="openActivityForm({{ $activity->id }})">Ubah kegiatan</flux:button>
                <flux:button icon="user-plus" wire:click="openParticipant">Peserta tanpa pengenal</flux:button>
                <flux:button variant="primary" icon="users" wire:click="openAddParticipants">Tambah peserta dari register</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Peserta tercatat" :value="$count['participants']" icon="users" />
        <x-ui.stat label="Kunjungan dilayani" :value="$count['visits']" icon="arrow-path" tone="sky" hint="Kehadiran yang dilayani" />
        <x-ui.stat label="Orang dilayani" :value="$count['people']" icon="user" tone="teal" hint="Pengenal sasaran berbeda" />
        <x-ui.stat label="Dirujuk" :value="$count['referred']" icon="arrow-top-right-on-square" :tone="$count['referred'] > 0 ? 'warning' : 'primary'" :hint="$count['unidentified'] > 0 ? $count['unidentified'].' peserta tanpa pengenal (tidak dihitung cakupan)' : 'Semua peserta ber-pengenal'" />
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <x-ui.card padding="p-0" class="overflow-hidden">
                <div class="flex items-center justify-between gap-3 px-5 py-4">
                    <div>
                        <h2 class="text-base font-bold text-ink">Peserta</h2>
                        <p class="text-sm text-muted">Sasaran {{ mb_strtolower($groupName) }} ber-pengenal SAS- dihitung untuk cakupan; satu orang dihitung sekali per bulan walau hadir dua kali.</p>
                    </div>
                </div>
                @if ($participants->isEmpty())
                    <x-ui.empty-state title="Belum ada peserta" description="Centang sasaran yang hadir dari register, atau catat peserta tanpa pengenal bila belum terdaftar." />
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                                <tr>
                                    <th class="px-5 py-2.5">Peserta</th>
                                    <th class="px-4 py-2.5">Domisili</th>
                                    <th class="px-4 py-2.5">Dilayani</th>
                                    <th class="px-4 py-2.5">Hasil, rujukan, tindak lanjut</th>
                                    @if ($canRecord)<th class="px-5 py-2.5"></th>@endif
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($participants as $participant)
                                    <tr wire:key="participant-{{ $participant->id }}" class="align-top hover:bg-surface/60">
                                        <td class="px-5 py-3">
                                            <div class="font-semibold text-ink">{{ $participant->displayName() }}</div>
                                            @if ($participant->target)
                                                <div class="font-mono text-xs text-muted">{{ $participant->target->target_number }}{{ $participant->target->is_active ? '' : ' · nonaktif' }}</div>
                                            @else
                                                <x-ui.chip tone="warning">tanpa pengenal</x-ui.chip>
                                            @endif
                                            @if ($participant->visit)<div class="text-xs text-muted">dari kunjungan {{ $participant->visit->visit_number }}</div>@endif
                                        </td>
                                        <td class="px-4 py-3 text-ink-2">{{ $participant->target?->region?->name ?? '–' }}@if ($participant->target?->networkUnit)<div class="text-xs text-muted">{{ $participant->target->networkUnit->name }}</div>@endif</td>
                                        <td class="px-4 py-3"><x-ui.chip :tone="$participant->served ? 'success' : 'gray'">{{ $participant->served ? 'Dilayani' : 'Tidak dilayani' }}</x-ui.chip></td>
                                        <td class="max-w-72 px-4 py-3 text-xs text-ink-2">
                                            {{ $participant->result_note ?? '–' }}
                                            @if ($participant->referred)<div class="mt-1 text-warning-text">Dirujuk ke {{ $participant->referral_destination }}</div>@endif
                                            @if ($participant->follow_up)<div class="mt-1 text-muted">Tindak lanjut: {{ $participant->follow_up }}</div>@endif
                                        </td>
                                        @if ($canRecord)
                                            <td class="whitespace-nowrap px-5 py-3 text-right">
                                                <flux:button size="xs" variant="ghost" icon="pencil-square" wire:click="openParticipant({{ $participant->id }})" aria-label="Ubah peserta {{ $participant->displayName() }}" />
                                                <flux:button size="xs" variant="ghost" icon="trash" wire:click="deleteParticipant({{ $participant->id }})" wire:confirm="Hapus {{ $participant->displayName() }} dari kegiatan ini?" aria-label="Hapus peserta {{ $participant->displayName() }}" />
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-ui.card>
                <h2 class="text-base font-bold text-ink">Telusuri rencana sampai laporan</h2>
                <p class="mb-4 text-sm text-muted">RUK → RPK → kegiatan → laporan bulanan → evaluasi.</p>
                <ol class="relative space-y-4 border-l-2 border-line pl-5">
                    @foreach ($trace as $step)
                        @php
                            $href = match (true) {
                                ! $step['found'] => null,
                                in_array($step['key'], ['ruk', 'rpk'], true) => route('sim.puskesmas.plan', [$workspace, $step['model']->getKey()]),
                                $step['key'] === 'report' => route('sim.puskesmas.report', [$workspace, $step['model']->getKey()]),
                                $step['key'] === 'evaluation' => route('sim.puskesmas.evaluation', [$workspace, $step['model']->getKey()]),
                                default => null,
                            };
                        @endphp
                        <li class="relative" wire:key="trace-{{ $step['key'] }}">
                            <span @class(['absolute -left-[1.85rem] top-0.5 grid size-5 place-items-center rounded-full ring-4 ring-white', 'bg-teal text-white' => $step['found'], 'bg-line text-muted' => ! $step['found']])>
                                @if ($step['found'])<flux:icon.check variant="micro" />@else<flux:icon.minus variant="micro" />@endif
                            </span>
                            <div class="text-xs font-semibold uppercase tracking-wide text-muted">{{ $step['title'] }}</div>
                            @if ($step['number'])
                                @if ($href)
                                    <a href="{{ $href }}" wire:navigate class="font-semibold text-primary hover:text-primary-700">{{ $step['number'] }}</a>
                                @else
                                    <div class="font-semibold text-ink">{{ $step['number'] }}</div>
                                @endif
                            @endif
                            <div class="text-sm text-ink-2">{{ $step['detail'] }}</div>
                            @if ($step['status'])<x-ui.chip :tone="$step['found'] ? 'info' : 'gray'" class="mt-1">{{ $step['status'] }}</x-ui.chip>@endif
                        </li>
                    @endforeach
                </ol>
            </x-ui.card>

            <x-ui.card>
                <h2 class="text-base font-bold text-ink">Keterangan kegiatan</h2>
                <dl class="mt-3 space-y-2 text-sm">
                    <div><dt class="text-xs text-muted">Tempat</dt><dd class="text-ink">{{ $activity->networkUnit?->name ?? $activity->serviceUnit?->name ?? '–' }}{{ $activity->region ? ' · '.$activity->region->name : '' }}</dd></div>
                    <div><dt class="text-xs text-muted">Pelaksana</dt><dd class="text-ink">{{ $activity->executor?->name ?? '–' }}</dd></div>
                    <div><dt class="text-xs text-muted">Hasil</dt><dd class="whitespace-pre-line text-ink">{{ $activity->result_summary ?? '–' }}</dd></div>
                    <div><dt class="text-xs text-muted">Tindak lanjut</dt><dd class="whitespace-pre-line text-ink">{{ $activity->follow_up ?? '–' }}</dd></div>
                    <div><dt class="text-xs text-muted">Dicatat</dt><dd class="text-ink">{{ $activity->created_at->translatedFormat('d M Y H:i') }} · {{ $activity->recorder?->name ?? '–' }}</dd></div>
                </dl>
            </x-ui.card>
        </div>
    </div>

    @if ($canRecord)
        @include('livewire.simulation.puskesmas.partials.activity-form')

        <flux:modal name="participants-add" class="w-full max-w-2xl">
            <form wire:submit="addParticipants" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Tambah peserta dari register sasaran</h2>
                    <p class="text-sm text-muted">Centang sasaran yang hadir dan dilayani. Hasil, rujukan, dan tindak lanjut per orang bisa diisi setelahnya.</p>
                </div>
                <div class="flex flex-wrap items-end gap-3">
                    <div class="flex-1"><flux:input wire:model.live.debounce.300ms="pickSearch" label="Cari nama atau pengenal" icon="magnifying-glass" /></div>
                    @if ($activity->sim_region_id !== null)
                        <flux:checkbox wire:model.live="allRegions" label="Tampilkan semua desa program" />
                    @endif
                </div>
                <div class="max-h-80 overflow-y-auto rounded-xl border border-line">
                    @forelse ($candidates as $target)
                        <label class="flex min-h-10 cursor-pointer items-center gap-3 border-b border-line px-3 py-2 last:border-b-0 hover:bg-surface" wire:key="cand-{{ $target->id }}">
                            <flux:checkbox wire:model="picked" value="{{ $target->id }}" />
                            <span class="font-mono text-xs text-muted">{{ $target->target_number }}</span>
                            <span class="flex-1 text-sm text-ink">{{ $target->name }}</span>
                            <span class="text-xs text-muted">{{ $target->region?->name }}{{ $target->networkUnit ? ' · '.$target->networkUnit->name : '' }}</span>
                        </label>
                    @empty
                        <p class="px-3 py-6 text-center text-sm text-muted">Tidak ada sasaran aktif yang belum tercatat di kegiatan ini.</p>
                    @endforelse
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-sm text-muted">{{ count($picked) }} dicentang</span>
                    <div class="flex gap-2">
                        <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                        <flux:button type="submit" variant="primary">Tambahkan</flux:button>
                    </div>
                </div>
            </form>
        </flux:modal>

        <flux:modal name="participant-form" class="w-full max-w-lg">
            <form wire:submit="saveParticipant" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">{{ $participantId ? 'Ubah peserta' : 'Peserta tanpa pengenal' }}</h2>
                    <p class="text-sm text-muted">Peserta tanpa pengenal sasaran tidak ikut dihitung cakupan. Bila orangnya sudah terdaftar, pilih dari register.</p>
                </div>
                <flux:select wire:model.live="pTarget" label="Sasaran (register)">
                    <flux:select.option value="">— belum terdaftar —</flux:select.option>
                    @foreach ($formTargets as $option)
                        <flux:select.option value="{{ $option->id }}">{{ $option->target_number }} · {{ $option->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                @if ($pTarget === '')
                    <flux:input wire:model="pName" label="Nama peserta (fiktif)" />
                @endif
                <flux:checkbox wire:model="pServed" label="Dilayani" />
                <flux:textarea wire:model="pResult" label="Hasil (opsional)" rows="2" placeholder="Catatan administrasi, mis. ditimbang dan dicatat di buku KIA (fiktif)" />
                <flux:checkbox wire:model.live="pReferred" label="Dirujuk" />
                @if ($pReferred)
                    <flux:input wire:model="pDestination" label="Tujuan rujukan" placeholder="mis. Poli KIA Puskesmas" />
                @endif
                <flux:textarea wire:model="pFollowUp" label="Tindak lanjut (opsional)" rows="2" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Simpan</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
