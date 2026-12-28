<div>
    <x-ui.page-header title="Pendaftaran pasien" description="Cari pasien lama dulu sebelum membuat pasien baru, agar satu pasien tetap satu nomor rekam medis.">
        <x-slot:actions>
            @if ($canRegisterPatient)
                <flux:button variant="outline" icon="user-plus" wire:click="openNewPatient">Pasien baru</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-5">
        {{-- Langkah 1: cari pasien --}}
        <x-ui.card class="lg:col-span-2" padding="p-0">
            <div class="p-5">
                <h2 class="flex items-center gap-2 font-bold text-ink"><span class="grid size-6 place-items-center rounded-full bg-primary text-xs text-white">1</span> Cari pasien</h2>
                <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="No. RM, nama, atau NIK" class="mt-3" autofocus clearable />
                <p class="mt-2 text-xs text-muted">Contoh: <button type="button" class="font-mono text-primary hover:underline" wire:click="$set('search', 'SIM-000007')">SIM-000007</button></p>
            </div>
            <div class="border-t border-line">
                <div wire:loading.flex wire:target="search" class="items-center gap-2 px-5 py-4 text-sm text-muted"><flux:icon.loading variant="mini" /> Mencari…</div>
                <div wire:loading.remove wire:target="search">
                    @if (mb_strlen(trim($search)) < 2)
                        <p class="px-5 py-6 text-center text-sm text-muted">Ketik minimal 2 huruf untuk mencari.</p>
                    @elseif ($this->results->isEmpty())
                        <div class="px-5 py-6 text-center">
                            <p class="text-sm text-ink-2">Pasien "<strong>{{ $search }}</strong>" tidak ditemukan.</p>
                            @if ($canRegisterPatient)
                                <flux:button size="sm" variant="primary" icon="user-plus" class="mt-3" wire:click="openNewPatient">Daftarkan pasien baru</flux:button>
                            @endif
                        </div>
                    @else
                        <ul class="max-h-[28rem] divide-y divide-line overflow-y-auto">
                            @foreach ($this->results as $result)
                                <li wire:key="p-{{ $result->id }}">
                                    <button type="button" wire:click="selectPatient({{ $result->id }})" @class(['flex w-full items-center gap-3 px-5 py-3 text-left transition hover:bg-primary-50', 'bg-primary-50' => $patientId === $result->id])>
                                        <x-sim.patient :patient="$result" class="flex-1" />
                                        <flux:icon.chevron-right variant="mini" class="text-muted" />
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </x-ui.card>

        {{-- Langkah 2: daftarkan kunjungan --}}
        <x-ui.card class="lg:col-span-3">
            <h2 class="flex items-center gap-2 font-bold text-ink"><span class="grid size-6 place-items-center rounded-full bg-primary text-xs text-white">2</span> Daftarkan kunjungan</h2>
            @if ($this->patient)
                @php($p = $this->patient)
                <div class="mt-4 rounded-2xl border border-primary-200 bg-primary-50/60 p-4">
                    <div class="flex items-start justify-between gap-3">
                        <x-sim.patient :patient="$p" />
                        <div class="flex shrink-0 gap-1">
                            <flux:button size="xs" variant="ghost" icon="identification" :href="route('sim.print.patient-card', [$workspace, $p->id])" target="_blank">Kartu pasien</flux:button>
                            <flux:button size="xs" variant="ghost" icon="x-mark" wire:click="clearPatient">Ganti</flux:button>
                        </div>
                    </div>
                    <dl class="mt-4 grid gap-x-6 gap-y-2 text-sm sm:grid-cols-2">
                        <div><dt class="text-xs text-muted">Tanggal lahir</dt><dd class="text-ink">{{ $p->birth_date->translatedFormat('d M Y') }}</dd></div>
                        <div><dt class="text-xs text-muted">NIK (fiktif)</dt><dd class="font-mono text-ink">{{ $p->nik ?? '–' }}</dd></div>
                        <div class="sm:col-span-2"><dt class="text-xs text-muted">Alamat</dt><dd class="text-ink">{{ $p->address ?? '–' }}</dd></div>
                        <div><dt class="text-xs text-muted">Penjamin utama</dt><dd class="text-ink">{{ $p->defaultPayer?->name ?? 'Umum' }}</dd></div>
                        <div><dt class="text-xs text-muted">Kunjungan sebelumnya</dt><dd class="text-ink">{{ $p->visits->count() ? $p->visits->first()->registered_at->translatedFormat('d M Y').' · '.$p->visits->first()->serviceUnit->name : 'Belum ada' }}</dd></div>
                    </dl>
                </div>

                @if ($canRegisterVisit)
                    <form wire:submit="registerVisit" class="mt-5 grid gap-4 sm:grid-cols-2">
                        <flux:select wire:model.live="unitId" label="Tujuan" placeholder="Pilih poli atau IGD">
                            @foreach ($this->units as $unit)
                                <flux:select.option :value="$unit->id">{{ $unit->name }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        @if ($this->schedules === null)
                            <flux:select wire:model="doctorId" label="Dokter (fiktif)" placeholder="{{ $unitId ? 'Pilih dokter' : 'Pilih tujuan dulu' }}" :disabled="! $unitId">
                                @foreach ($this->doctors as $doctor)
                                    <flux:select.option :value="$doctor->id">{{ $doctor->name }}</flux:select.option>
                                @endforeach
                            </flux:select>
                        @else
                            {{-- Poli berjadwal: pilih dokter dari jadwal praktik hari ini --}}
                            <fieldset class="sm:col-span-2" wire:key="schedules-{{ $unitId }}">
                                <legend class="text-sm font-medium text-ink">Jadwal dokter hari ini <span class="font-normal text-muted">({{ \App\Models\Simulation\SimDoctorSchedule::DAYS[now()->dayOfWeekIso] }}, {{ now()->translatedFormat('d M Y') }})</span></legend>
                                @if ($this->schedules->isEmpty())
                                    <div class="mt-2 flex items-start gap-3 rounded-xl border border-warning/40 bg-warning-bg p-3 text-sm text-warning-text" role="status">
                                        <flux:icon.calendar-days class="mt-0.5 size-5 shrink-0" />
                                        <p>Poli ini tidak membuka praktik hari ini. Arahkan pasien ke poli lain, atau lihat jadwal lengkap di menu <span class="font-semibold">Data induk → Jadwal Dokter</span>.</p>
                                    </div>
                                @else
                                    <div class="mt-2 grid gap-2 sm:grid-cols-2">
                                        @foreach ($this->schedules as $schedule)
                                            @php($full = \App\Simulation\DoctorSchedules::isFull($schedule))
                                            @php($state = $schedule->statusAt(now()))
                                            @php($picked = (string) $schedule->id === $scheduleId)
                                            <button type="button" wire:click="selectSchedule({{ $schedule->id }})" wire:key="sch-{{ $schedule->id }}" @disabled($full) aria-pressed="{{ $picked ? 'true' : 'false' }}"
                                                @class([
                                                    'min-h-9 rounded-xl border p-3 text-left transition',
                                                    'border-primary bg-primary-50 ring-2 ring-primary-200' => $picked,
                                                    'border-line bg-white hover:border-primary-200' => ! $picked && ! $full,
                                                    'cursor-not-allowed border-line bg-surface opacity-70' => $full,
                                                ])>
                                                <span class="flex items-start justify-between gap-2">
                                                    <span class="text-sm font-semibold text-ink">{{ $schedule->doctor?->name }}</span>
                                                    @if ($picked)
                                                        <flux:icon.check-circle variant="solid" class="size-5 shrink-0 text-primary" />
                                                    @endif
                                                </span>
                                                <span class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-ink-2">
                                                    <span class="inline-flex items-center gap-1"><flux:icon.clock class="size-3.5" /> {{ $schedule->timeRange() }}</span>
                                                    <span>Kuota {{ $schedule->used }}/{{ $schedule->quota ?? '∞' }}</span>
                                                    <x-ui.chip :tone="$full ? 'danger' : $state['tone']">{{ $full ? 'Kuota penuh' : $state['label'] }}</x-ui.chip>
                                                </span>
                                            </button>
                                        @endforeach
                                    </div>
                                @endif
                                <flux:error name="scheduleId" />
                            </fieldset>
                        @endif
                        <flux:select wire:model.live="payerId" label="Penjamin kunjungan ini">
                            @foreach ($this->payers as $payer)
                                <flux:select.option :value="$payer->id">{{ $payer->name }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <div class="flex items-end">
                            @if ($this->jknSelected())
                                {{-- Tambahan Langkah 14: cek kepesertaan JKN tiruan, hanya peringatan --}}
                                @if (filled($p->jkn_number))
                                    <flux:button type="button" icon="identification" class="w-full" wire:click="checkEligibility" wire:loading.attr="disabled" wire:target="checkEligibility">Cek kepesertaan (tiruan)</flux:button>
                                @else
                                    <flux:button type="button" icon="identification" class="w-full" disabled>No. kartu JKN pasien belum diisi</flux:button>
                                @endif
                            @endif
                        </div>
                        @if ($this->jknSelected() && $this->eligibility)
                            @php($check = $this->eligibility)
                            @php($active = $check->response['active'] ?? null)
                            <div @class([
                                'sm:col-span-2 flex items-start gap-3 rounded-xl border p-3 text-sm',
                                'border-success/30 bg-success-bg text-success-text' => $active === true,
                                'border-warning/40 bg-warning-bg text-warning-text' => $active === false,
                                'border-danger/30 bg-danger-bg text-danger-text' => $active === null,
                            ]) role="status" wire:key="eligibility-{{ $check->id }}">
                                <flux:icon :icon="$active === true ? 'check-circle' : 'exclamation-triangle'" class="mt-0.5 size-5 shrink-0" />
                                <div>
                                    <p><strong>{{ $active === true ? 'Peserta aktif' : ($active === false ? 'Peserta tidak aktif' : 'Nomor kartu tidak ditemukan') }}</strong> · kartu <span class="font-mono">{{ $check->reference }}</span></p>
                                    @if ($active === false)
                                        <p class="mt-0.5">Keterangan: {{ $check->response['reason'] ?? '–' }}</p>
                                    @elseif ($active === null)
                                        <p class="mt-0.5">{{ $check->response['message'] ?? $check->summary }}</p>
                                    @endif
                                    @if ($active !== true)
                                        <p class="mt-1">Pendaftaran tetap bisa dilanjutkan. Tentukan langkah berikutnya sesuai SOP fasilitas, misalnya mengonfirmasi penjamin dengan pasien.</p>
                                    @endif
                                    <p class="mt-1 text-xs opacity-80">Dicek {{ $check->created_at?->translatedFormat('d M Y H:i') }} oleh {{ $check->sender?->name ?? '–' }} · {{ \App\Simulation\Exchange\MockExchangeReceiver::NOTE }}</p>
                                </div>
                            </div>
                        @endif
                        <div class="flex justify-end sm:col-span-2">
                            <flux:button type="submit" variant="primary" icon="ticket">Daftarkan kunjungan</flux:button>
                        </div>
                    </form>
                @endif
            @else
                @if ($this->lastVisit)
                    @php($lv = $this->lastVisit)
                    @php($lt = $lv->queueTickets->first())
                    <div class="mt-4 rounded-2xl border border-success/30 bg-success-bg p-4" role="status">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-success-text">Kunjungan {{ $lv->visit_number }} terdaftar</p>
                                <p class="mt-0.5 text-sm text-ink">{{ $lv->patient->name }} <span class="font-mono text-xs text-muted">({{ $lv->patient->rm_number }})</span> · {{ $lv->serviceUnit->name }}</p>
                                <p class="mt-0.5 text-xs text-ink-2">{{ $lt ? 'Nomor antrean '.$lt->number : 'Pasien IGD langsung ditangani, tanpa nomor antrean.' }}</p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                @if ($lt)
                                    <flux:button size="sm" variant="primary" icon="ticket" :href="route('sim.print.queue-ticket', [$workspace, $lt->id])" target="_blank">Cetak tiket antrean</flux:button>
                                @endif
                                <flux:button size="sm" variant="outline" icon="identification" :href="route('sim.print.patient-card', [$workspace, $lv->sim_patient_id])" target="_blank">Kartu pasien</flux:button>
                            </div>
                        </div>
                    </div>
                @endif
                <x-ui.empty-state image="kosong-antrean" title="Pilih pasien terlebih dulu" description="Cari pasien di sebelah kiri. Pasien lama tetap memakai nomor RM lamanya; setiap kunjungan mendapat nomor kunjungan baru." class="py-6" />
            @endif
        </x-ui.card>
    </div>

    {{-- Modal pasien baru --}}
    <flux:modal name="new-patient" class="w-full max-w-2xl">
        <form wire:submit="savePatient" class="space-y-5">
            <div>
                <h2 class="text-lg font-extrabold text-primary-900">Pasien baru</h2>
                <p class="text-sm text-muted">Sistem memeriksa calon pasien yang sama (nama, tanggal lahir, NIK) sebelum membuat nomor RM baru.</p>
            </div>

            @if ($duplicates !== [])
                <div @class(['rounded-2xl border p-4 text-sm', 'border-danger/40 bg-danger-bg text-danger-text' => $duplicateBlocking, 'border-warning/50 bg-warning-bg text-warning-text' => ! $duplicateBlocking])>
                    <p class="font-bold">{{ $duplicateBlocking ? 'NIK ini sudah terdaftar.' : 'Ditemukan calon pasien yang sama.' }}</p>
                    <p class="mt-1">{{ $duplicateBlocking ? 'Pakai data pasien lama di bawah ini. Satu pasien hanya boleh punya satu nomor RM.' : 'Periksa dulu. Bila memang orang yang sama, pakai nomor RM lamanya.' }}</p>
                    <ul class="mt-3 space-y-2">
                        @foreach ($duplicates as $dup)
                            <li class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-white/70 px-3 py-2 text-ink">
                                <span><span class="font-mono font-semibold text-primary-700">{{ $dup['rm'] }}</span> · {{ $dup['name'] }} · {{ $dup['birth'] }}</span>
                                <flux:button size="xs" variant="primary" wire:click="useExisting('{{ $dup['rm'] }}')">Pakai pasien ini</flux:button>
                            </li>
                        @endforeach
                    </ul>
                    @unless ($duplicateBlocking)
                        <flux:button size="sm" variant="ghost" class="mt-3" wire:click="savePatient(true)">Bukan orang yang sama, tetap buat pasien baru</flux:button>
                    @endunless
                </div>
            @endif

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="form.name" label="Nama lengkap" class="sm:col-span-2" />
                <flux:input wire:model="form.birth_date" type="date" label="Tanggal lahir" max="{{ now()->toDateString() }}" />
                <flux:radio.group wire:model="form.sex" label="Jenis kelamin" variant="segmented">
                    @foreach ($sexes as $sex)
                        <flux:radio :value="$sex->value" :label="$sex->label()" />
                    @endforeach
                </flux:radio.group>
                <flux:input wire:model="form.nik" label="NIK (fiktif)" placeholder="9999xxxxxxxxxxxx" maxlength="16" inputmode="numeric" description="Wajib berawalan 9999. Jangan memakai NIK asli." />
                <flux:input wire:model="form.phone" label="Telepon (opsional)" />
                <flux:textarea wire:model="form.address" label="Alamat (opsional)" rows="2" class="sm:col-span-2" />
                <flux:select wire:model="form.default_payer_id" label="Penjamin utama" placeholder="Umum">
                    @foreach ($this->payers as $payer)
                        <flux:select.option :value="$payer->id">{{ $payer->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="form.jkn_number" label="No. kartu JKN tiruan (opsional)" placeholder="9999…" inputmode="numeric" />
            </div>

            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Simpan pasien</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
