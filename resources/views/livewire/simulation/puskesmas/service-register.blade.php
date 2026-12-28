<div>
    <x-ui.page-header title="Pendaftaran & Pelayanan Dasar" description="Register kunjungan fiktif: jenis pelayanan (poli), petugas, status, dan rujukan keluar. Kunjungan pasien yang juga sasaran program bisa dicatat ke program.">
        <x-slot:actions>
            <flux:button icon="printer" :href="route('sim.puskesmas.services.print', [$workspace, 'tab' => $tab, 'mulai' => $from, 'sampai' => $to, 'poli' => $unit, 'petugas' => $examiner, 'status' => $status])" target="_blank">
                {{ $tab === 'rujukan' ? 'Cetak register rujukan' : 'Cetak register kunjungan' }}
            </flux:button>
            @if ($canServe)
                <flux:button icon="queue-list" :href="route('sim.queue', $workspace)" wire:navigate>Antrean &amp; Poli</flux:button>
            @endif
            @if ($canRegister)
                <flux:button variant="primary" icon="identification" :href="route('sim.registration', $workspace)" wire:navigate>Daftarkan kunjungan</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Kunjungan" :value="$stats['visits']" icon="user-plus" hint="Tanpa kunjungan batal" />
        <x-ui.stat label="Selesai dilayani" :value="$stats['done']" icon="check-circle" tone="success" />
        <x-ui.stat label="Dirujuk keluar" :value="$stats['referred']" icon="arrow-top-right-on-square" tone="warning" />
        <x-ui.stat label="Kunjungan sasaran program" :value="$stats['program']" icon="heart" tone="teal" hint="Pasien yang tertaut ke register sasaran" />
    </div>

    <div class="mb-4 inline-flex flex-wrap rounded-xl border border-line bg-white p-1" role="tablist" aria-label="Bagian register">
        @foreach ($tabs as $key => $label)
            <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $tab === $key, 'text-ink-2 hover:bg-primary-50' => $tab !== $key])>
                {{ $label }}
            </button>
        @endforeach
    </div>

    <div class="mb-4 flex flex-wrap items-end gap-3">
        <div class="w-40"><flux:input type="date" wire:model.live="from" label="Dari" /></div>
        <div class="w-40"><flux:input type="date" wire:model.live="to" label="Sampai" /></div>
        <div class="w-48">
            <flux:select wire:model.live="unit" label="Poli / jenis pelayanan">
                <flux:select.option value="">Semua poli</flux:select.option>
                @foreach ($units as $option)
                    <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
        <div class="w-56">
            <flux:select wire:model.live="examiner" label="Petugas pemeriksa">
                <flux:select.option value="">Semua petugas</flux:select.option>
                @foreach ($examiners as $option)
                    <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
        @if ($tab === 'kunjungan')
            <div class="w-44">
                <flux:select wire:model.live="status" label="Status">
                    <flux:select.option value="">Semua status</flux:select.option>
                    @foreach ($statuses as $option)
                        <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                    @endforeach
                    <flux:select.option value="referred">Dirujuk keluar</flux:select.option>
                </flux:select>
            </div>
        @endif
    </div>

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
        @if ($tab === 'kunjungan')
            @if ($visits->isEmpty())
                <x-ui.empty-state image="kosong-antrean" title="Tidak ada kunjungan pada periode ini" description="Ubah rentang tanggal atau saringan, atau daftarkan kunjungan baru di menu Pendaftaran." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5">Tanggal &amp; nomor</th>
                                <th class="px-4 py-2.5">Pasien</th>
                                <th class="px-4 py-2.5">Jenis pelayanan</th>
                                <th class="px-4 py-2.5">Petugas</th>
                                <th class="px-4 py-2.5">Status</th>
                                <th class="px-4 py-2.5">Program</th>
                                @if ($canRecord)<th class="px-5 py-2.5"><span class="sr-only">Aksi</span></th>@endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($visits as $visit)
                                @php($patientTargets = $targets->get($visit->sim_patient_id, collect()))
                                @php($records = $recorded->get($visit->id, collect()))
                                <tr wire:key="visit-{{ $visit->id }}" class="hover:bg-surface/60">
                                    <td class="whitespace-nowrap px-5 py-3">
                                        <a href="{{ route('sim.visit', [$workspace, $visit->id]) }}" wire:navigate class="font-mono text-xs font-semibold text-primary hover:text-primary-700">{{ $visit->visit_number }}</a>
                                        <div class="text-xs text-muted">{{ $visit->registered_at->translatedFormat('d M Y H:i') }}</div>
                                    </td>
                                    <td class="px-4 py-3"><x-sim.patient :patient="$visit->patient" /></td>
                                    <td class="px-4 py-3"><div class="text-ink">{{ $visit->serviceUnit->name }}</div><div class="text-xs text-muted">{{ $visit->payer?->name }}</div></td>
                                    <td class="px-4 py-3"><div class="text-ink-2">{{ $visit->doctor?->name ?? '–' }}</div><div class="text-xs text-muted">{{ $visit->doctor?->profession }}</div></td>
                                    <td class="px-4 py-3">
                                        <x-ui.chip :tone="$visit->status->color()" dot>{{ $visit->status->label() }}</x-ui.chip>
                                        @foreach ($visit->referrals as $referral)
                                            <div class="mt-1 max-w-52 text-xs text-warning-text">Dirujuk ke {{ $referral->destination }}</div>
                                        @endforeach
                                    </td>
                                    <td class="px-4 py-3">
                                        @foreach ($patientTargets as $target)
                                            <x-ui.chip tone="teal">Sasaran {{ $target->target_number }}</x-ui.chip>
                                        @endforeach
                                        @foreach ($records as $record)
                                            <div class="mt-1 text-xs text-success-text">✓ {{ $record->activity->program->activityKindName($record->activity->activity_kind) }} · {{ $record->activity->activity_number }}</div>
                                        @endforeach
                                        @if ($patientTargets->isEmpty() && $records->isEmpty())<span class="text-xs text-muted">–</span>@endif
                                    </td>
                                    @if ($canRecord)
                                        <td class="whitespace-nowrap px-5 py-3 text-right">
                                            @if ($patientTargets->isNotEmpty() && in_array($visit->status, [\App\Enums\VisitStatus::InService, \App\Enums\VisitStatus::Done], true))
                                                <flux:button size="sm" :variant="$records->isEmpty() ? 'primary' : 'ghost'" icon="clipboard-document-check" wire:click="openRecordForm({{ $visit->id }})">Catat ke program</flux:button>
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($visits->hasPages())
                    <div class="border-t border-line px-5 py-3">{{ $visits->links() }}</div>
                @endif
            @endif
        @else
            @if ($referrals->isEmpty())
                <x-ui.empty-state title="Tidak ada rujukan keluar pada periode ini" description="Rujukan dibuat petugas dari halaman kunjungan (Antrean & Poli)." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr><th class="px-5 py-2.5">Waktu rujukan</th><th class="px-4 py-2.5">Pasien</th><th class="px-4 py-2.5">Kunjungan</th><th class="px-4 py-2.5">Petugas</th><th class="px-4 py-2.5">Tujuan</th><th class="px-5 py-2.5">Alasan</th></tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($referrals as $referral)
                                <tr wire:key="referral-{{ $referral->id }}">
                                    <td class="whitespace-nowrap px-5 py-3 text-ink-2">{{ $referral->referred_at->translatedFormat('d M Y H:i') }}</td>
                                    <td class="px-4 py-3"><x-sim.patient :patient="$referral->visit->patient" /></td>
                                    <td class="px-4 py-3"><a href="{{ route('sim.visit', [$workspace, $referral->sim_visit_id]) }}" wire:navigate class="font-mono text-xs font-semibold text-primary hover:text-primary-700">{{ $referral->visit->visit_number }}</a><div class="text-xs text-muted">{{ $referral->visit->serviceUnit->name }}</div></td>
                                    <td class="px-4 py-3 text-ink-2">{{ $referral->visit->doctor?->name ?? '–' }}</td>
                                    <td class="px-4 py-3 font-medium text-ink">{{ $referral->destination }}</td>
                                    <td class="px-5 py-3 text-ink-2">{{ $referral->reason ?? '–' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($referrals->hasPages())
                    <div class="border-t border-line px-5 py-3">{{ $referrals->links() }}</div>
                @endif
            @endif
        @endif
    </x-ui.card>
    <p class="mt-3 text-xs text-muted">Periode {{ $period[0]->translatedFormat('d M Y') }} – {{ $period[1]->translatedFormat('d M Y') }}. Di Puskesmas, petugas pemeriksa boleh dokter, dokter gigi, bidan, atau perawat. Tombol <em>Catat ke program</em> muncul untuk pasien yang tertaut ke register sasaran, setelah pelayanan dimulai; pasien dicatat sebagai peserta kegiatan dalam gedung pada tanggal kunjungan.</p>

    @if ($canRecord)
        <flux:modal name="record-to-program" class="w-full max-w-lg">
            <form wire:submit="recordToProgram" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Catat ke program</h2>
                    @if ($recordVisit)
                        <p class="text-sm text-muted">{{ $recordVisit->patient->name }} · <span class="font-mono">{{ $recordVisit->visit_number }}</span> · {{ $recordVisit->registered_at->translatedFormat('d M Y') }}</p>
                    @endif
                </div>
                @if ($recordPrograms->isEmpty())
                    <p class="rounded-xl bg-warning-bg px-4 py-3 text-sm text-warning-text">Belum ada program aktif untuk kelompok sasaran pasien ini.</p>
                @else
                    <flux:select wire:model.live="recordProgram" label="Program">
                        @foreach ($recordPrograms as $option)
                            <flux:select.option value="{{ $option->id }}">{{ $option->code }} – {{ $option->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:select wire:model="recordKind" label="Jenis kegiatan">
                        @foreach ($recordPrograms->firstWhere('id', (int) $recordProgram)?->activity_kinds ?? [] as $kind)
                            <flux:select.option value="{{ $kind['code'] }}">{{ $kind['name'] }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:textarea wire:model="recordNote" label="Catatan hasil (teks latihan, boleh kosong)" rows="2" placeholder="mis. Ditimbang di Poli KIA" />
                @endif
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    @if ($recordPrograms->isNotEmpty())
                        <flux:button type="submit" variant="primary">Catat</flux:button>
                    @endif
                </div>
            </form>
        </flux:modal>
    @endif
</div>
