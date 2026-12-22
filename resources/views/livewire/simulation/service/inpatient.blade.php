<div>
    <x-ui.page-header title="Rawat inap" description="Papan tempat tidur, admisi, pindah tempat tidur, dan pulang. Satu tempat tidur hanya untuk satu pasien aktif.">
        <x-slot:actions>
            @if ($canManage)
                <flux:button variant="primary" icon="plus" wire:click="openAdmit">Admisi pasien</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    {{-- Legenda --}}
    <div class="mb-4 flex flex-wrap gap-3 text-xs text-ink-2">
        @foreach (\App\Enums\BedStatus::cases() as $s)
            <x-ui.chip :tone="$s->color()" dot>{{ $s->label() }}</x-ui.chip>
        @endforeach
    </div>

    {{-- Papan tempat tidur --}}
    <div class="mb-8 grid gap-6 xl:grid-cols-2">
        @foreach ($this->wards as $ward)
            <x-ui.card wire:key="ward-{{ $ward->id }}">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="font-bold text-ink">{{ $ward->name }}</h2>
                    <span class="text-xs text-muted">{{ $ward->beds->where('status', \App\Enums\BedStatus::Available)->count() }} dari {{ $ward->beds->count() }} kosong</span>
                </div>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @foreach ($ward->beds as $bed)
                        @php($occ = $bed->activeOccupancy)
                        <div wire:key="bed-{{ $bed->id }}" @class([
                            'flex min-h-28 flex-col rounded-xl border-2 p-3 transition',
                            'border-success/40 bg-success-bg/50' => $bed->status === \App\Enums\BedStatus::Available,
                            'border-primary-200 bg-primary-50' => $bed->status === \App\Enums\BedStatus::Occupied,
                            'border-warning/50 bg-warning-bg/60' => $bed->status === \App\Enums\BedStatus::Cleaning,
                            'border-line bg-zinc-50' => $bed->status === \App\Enums\BedStatus::Blocked,
                        ])>
                            <div class="flex items-center justify-between">
                                <span class="font-mono text-sm font-bold text-ink">{{ $bed->code }}</span>
                                <span class="text-[10px] font-semibold uppercase text-muted">{{ $bed->bed_class->label() }}</span>
                            </div>
                            <div class="text-[11px] text-muted">{{ $bed->room_name }}</div>
                            <div class="mt-auto pt-2 text-xs">
                                @if ($occ)
                                    <div class="truncate font-semibold text-primary-800" title="{{ $occ->admission->visit->patient->name }}">{{ $occ->admission->visit->patient->name }}</div>
                                    <div class="text-muted">sejak {{ $occ->from_at->translatedFormat('d M') }}</div>
                                @elseif ($bed->status === \App\Enums\BedStatus::Cleaning)
                                    @if ($canManage)
                                        <button type="button" wire:click="markReady({{ $bed->id }})" class="font-semibold text-warning-text underline-offset-2 hover:underline">Tandai siap</button>
                                    @else
                                        <span class="text-warning-text">Dibersihkan</span>
                                    @endif
                                @elseif ($bed->status === \App\Enums\BedStatus::Available && $canManage)
                                    <button type="button" wire:click="openAdmit({{ $bed->id }})" class="font-semibold text-success-text underline-offset-2 hover:underline">Pakai</button>
                                @else
                                    <span class="text-muted">{{ $bed->status->label() }}</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        @endforeach
    </div>

    {{-- Pasien dirawat --}}
    <x-ui.card padding="p-0" class="overflow-hidden">
        <div class="flex items-center justify-between border-b border-line px-5 py-4">
            <h2 class="font-bold text-ink">Pasien sedang dirawat</h2>
            <x-ui.chip tone="info">{{ $this->activeAdmissions->count() }} pasien</x-ui.chip>
        </div>
        @if ($this->activeAdmissions->isEmpty())
            <x-ui.empty-state title="Belum ada pasien dirawat" description="Pasien dari poli/IGD atau admisi langsung akan tampil di sini." />
        @else
            <ul class="divide-y divide-line">
                @foreach ($this->activeAdmissions as $admission)
                    <li class="flex flex-wrap items-center gap-4 px-5 py-3" wire:key="adm-{{ $admission->id }}">
                        <x-sim.patient :patient="$admission->visit->patient" class="min-w-56 flex-1" />
                        <div class="text-xs text-muted">
                            <div class="font-mono font-semibold text-ink-2">{{ $admission->visit->visit_number }}</div>
                            masuk {{ $admission->admitted_at->translatedFormat('d M H:i') }}
                        </div>
                        <x-ui.chip tone="info">{{ $admission->activeOccupancy?->bed->code }} · {{ $admission->activeOccupancy?->bed->ward->name }}</x-ui.chip>
                        <div class="flex gap-1.5">
                            <flux:button size="sm" variant="ghost" icon="document-text" :href="route('sim.visit', [$workspace, $admission->sim_visit_id])" wire:navigate>Detail</flux:button>
                            @if ($canManage)
                                <flux:button size="sm" variant="outline" icon="arrows-right-left" wire:click="openTransfer({{ $admission->id }})">Pindah</flux:button>
                                <flux:button size="sm" variant="primary" icon="arrow-right-start-on-rectangle" wire:click="openDischarge({{ $admission->id }})">Pulang</flux:button>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.card>

    {{-- Modal admisi --}}
    <flux:modal name="admit" class="w-full max-w-lg">
        <form wire:submit="admit" class="space-y-4">
            <div>
                <h2 class="text-lg font-extrabold text-primary-900">Admisi rawat inap</h2>
                <p class="text-sm text-muted">Pasien dari poli/IGD melanjutkan kunjungan yang sama: nomor kunjungan dan tagihan tetap satu.</p>
            </div>

            @if ($this->sourceVisit)
                <div class="rounded-xl border border-primary-200 bg-primary-50/60 p-3">
                    <x-sim.patient :patient="$this->sourceVisit->patient" />
                    <p class="mt-2 text-xs text-muted">Dari {{ $this->sourceVisit->serviceUnit->name }} · {{ $this->sourceVisit->visit_number }} · {{ $this->sourceVisit->payer->name }}</p>
                </div>
            @else
                @if ($directPatientId)
                    @php($dp = \App\Models\Simulation\SimPatient::query()->find($directPatientId))
                    <div class="flex items-center justify-between rounded-xl border border-primary-200 bg-primary-50/60 p-3">
                        <x-sim.patient :patient="$dp" />
                        <flux:button size="xs" variant="ghost" wire:click="$set('directPatientId', null)">Ganti</flux:button>
                    </div>
                    <flux:select wire:model="directPayerId" label="Penjamin">
                        @foreach ($this->payers as $payer)
                            <flux:select.option :value="$payer->id">{{ $payer->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                @else
                    <div>
                        <flux:input wire:model.live.debounce.300ms="patientSearch" icon="magnifying-glass" label="Pasien (admisi langsung)" placeholder="No. RM atau nama" />
                        @error('directPatientId') <p class="mt-1 text-sm text-danger-text">{{ $message }}</p> @enderror
                        @if ($this->patientResults->isNotEmpty())
                            <ul class="mt-2 divide-y divide-line rounded-xl border border-line">
                                @foreach ($this->patientResults as $r)
                                    <li><button type="button" wire:click="chooseDirectPatient({{ $r->id }})" class="w-full px-3 py-2 text-left hover:bg-primary-50"><x-sim.patient :patient="$r" /></button></li>
                                @endforeach
                            </ul>
                        @endif
                        <p class="mt-2 text-xs text-muted">Untuk pasien dari poli/IGD, buka detail kunjungannya lalu klik “Rawat inap”.</p>
                    </div>
                @endif
            @endif

            <flux:select wire:model="bedId" label="Tempat tidur" placeholder="Pilih tempat tidur kosong">
                @foreach ($this->availableBeds as $bed)
                    <flux:select.option :value="$bed->id">{{ $bed->code }} · {{ $bed->ward->name }} · {{ $bed->bed_class->label() }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model="entitlement" label="Hak kelas (opsional)" placeholder="Sama dengan kelas tempat tidur">
                @foreach ($bedClasses as $class)
                    <flux:select.option :value="$class->value">{{ $class->label() }}</flux:select.option>
                @endforeach
            </flux:select>

            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Admisi</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Modal pindah tempat tidur --}}
    <flux:modal name="transfer-bed" class="w-full max-w-md">
        <form wire:submit="transferBed" class="space-y-4">
            <h2 class="text-lg font-extrabold text-primary-900">Pindah tempat tidur</h2>
            @if ($currentAdmission)
                <p class="text-sm text-muted">{{ $currentAdmission->visit->patient->name }} saat ini di <strong>{{ $currentAdmission->activeOccupancy?->bed->code }}</strong>.</p>
            @endif
            <flux:select wire:model="newBedId" label="Tempat tidur baru" placeholder="Pilih tempat tidur kosong">
                @foreach ($this->availableBeds as $bed)
                    <flux:select.option :value="$bed->id">{{ $bed->code }} · {{ $bed->ward->name }} · {{ $bed->bed_class->label() }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:input wire:model="transferReason" label="Alasan pindah" placeholder="mis. Permintaan naik kelas" />
            <div class="flex justify-end gap-2"><flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close><flux:button type="submit" variant="primary">Pindahkan</flux:button></div>
        </form>
    </flux:modal>

    {{-- Modal pulang --}}
    <flux:modal name="discharge" class="w-full max-w-md">
        <form wire:submit="discharge" class="space-y-4">
            <h2 class="text-lg font-extrabold text-primary-900">Pulangkan pasien</h2>
            @if ($currentAdmission)
                <p class="text-sm text-muted">{{ $currentAdmission->visit->patient->name }} · {{ $currentAdmission->activeOccupancy?->bed->code }}. Biaya kamar dihitung per hari (hari pulang tidak dihitung, minimal 1 hari).</p>
            @endif
            <flux:select wire:model="dischargeStatus" label="Cara pulang">
                @foreach ($dischargeStatuses as $ds)
                    <flux:select.option :value="$ds->value">{{ $ds->label() }}</flux:select.option>
                @endforeach
            </flux:select>
            <div class="flex justify-end gap-2"><flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close><flux:button type="submit" variant="primary">Pulangkan</flux:button></div>
        </form>
    </flux:modal>
</div>
