<div>
    <a href="{{ route('sim.puskesmas.programs', $workspace) }}" wire:navigate class="mb-3 inline-flex items-center gap-1 text-sm font-semibold text-primary hover:text-primary-700"><flux:icon.arrow-left variant="micro" /> Semua program</a>
    <x-ui.page-header :title="$program->name" :description="$program->code.' · '.($program->cluster ?? 'klaster belum diisi')">
        <x-slot:actions>
            <flux:button icon="printer" :href="route('sim.puskesmas.program.print', [$workspace, $program->id])" target="_blank">Cetak profil &amp; kamus indikator</flux:button>
            @if ($canManagePrograms)
                <flux:button icon="pencil-square" wire:click="openProgramForm({{ $program->id }})">Ubah profil</flux:button>
                <flux:button variant="primary" icon="plus" wire:click="openIndicatorForm">Tambah indikator</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <x-ui.card class="lg:col-span-2">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-base font-extrabold text-primary-900">Profil program</h2>
                <x-ui.chip :tone="$program->is_active ? 'success' : 'gray'" dot>{{ $program->is_active ? 'Aktif' : 'Tidak aktif' }}</x-ui.chip>
            </div>
            <div class="mt-4 rounded-xl bg-primary-50 px-4 py-3">
                <div class="text-xs font-semibold uppercase tracking-wide text-primary-700">Masalah prioritas</div>
                <p class="mt-1 text-sm text-ink">{{ $program->priority_problem }}</p>
            </div>
            <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-muted">Klaster</dt><dd class="font-medium text-ink">{{ $program->cluster ?? '–' }}</dd></div>
                <div><dt class="text-muted">Kelompok sasaran</dt><dd class="font-medium text-ink">{{ $settings->targetGroupName($program->target_group) }}</dd></div>
                <div><dt class="text-muted">Wilayah</dt><dd class="font-medium text-ink">{{ $program->regionIds() === [] ? 'Semua desa wilayah kerja' : collect($program->regionIds())->map(fn ($id) => $regions[$id] ?? '?')->implode(', ') }}</dd></div>
                <div><dt class="text-muted">Penanggung jawab</dt><dd class="font-medium text-ink">{{ $program->pic?->name ?? '–' }}<div class="text-xs text-muted">{{ $program->pic?->position }}</div></dd></div>
            </dl>
        </x-ui.card>
        <x-ui.card>
            <h2 class="text-base font-extrabold text-primary-900">Jenis kegiatan</h2>
            <ul class="mt-3 space-y-2 text-sm">
                @foreach ($program->activity_kinds as $kind)
                    <li class="flex items-center justify-between gap-2">
                        <span class="text-ink">{{ $kind['name'] }}</span>
                        @if ($program->indicators->contains(fn ($i) => in_array($kind['code'], $i->counted_kinds, true)))
                            <x-ui.chip tone="info">dihitung indikator</x-ui.chip>
                        @endif
                    </li>
                @endforeach
            </ul>
            <p class="mt-4 text-xs text-muted">{{ $program->activities_count }} kegiatan sudah tercatat untuk program ini.</p>
        </x-ui.card>
    </div>

    <h2 class="mb-3 mt-8 text-lg font-extrabold text-primary-900">Kamus indikator</h2>
    @if ($program->indicators->isEmpty())
        <x-ui.card><x-ui.empty-state title="Belum ada indikator" description="Tambahkan indikator beserta pembilang, penyebut, target, dan sumber verifikasinya." /></x-ui.card>
    @else
        <div class="space-y-4">
            @foreach ($program->indicators as $indicator)
                <x-ui.card wire:key="indicator-{{ $indicator->id }}" @class(['opacity-70' => ! $indicator->is_active])>
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <div class="font-mono text-xs font-semibold text-muted">{{ $indicator->code }}</div>
                            <h3 class="text-base font-extrabold text-ink">{{ $indicator->name }}</h3>
                            @if ($indicator->definition)<p class="mt-1 max-w-3xl text-sm text-ink-2">{{ $indicator->definition }}</p>@endif
                        </div>
                        <div class="flex items-center gap-2">
                            <div class="rounded-xl bg-teal-bg px-4 py-2 text-center"><div class="text-xs text-teal-text">Target</div><div class="font-display text-xl font-extrabold text-teal-text">{{ angka($indicator->target_percent) }}%</div></div>
                            @if ($canManagePrograms)
                                <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="openIndicatorForm({{ $indicator->id }})">Ubah</flux:button>
                            @endif
                        </div>
                    </div>
                    <dl class="mt-4 grid gap-4 text-sm md:grid-cols-2 xl:grid-cols-3">
                        <div><dt class="text-muted">Pembilang</dt><dd class="text-ink">{{ $indicator->numerator_definition }}</dd></div>
                        <div><dt class="text-muted">Penyebut</dt><dd class="text-ink">{{ $indicator->denominator_definition }}</dd><dd class="mt-1"><x-ui.chip tone="sky">{{ $indicator->denominator_source->label() }}</x-ui.chip></dd></div>
                        <div><dt class="text-muted">Kegiatan yang dihitung</dt><dd class="text-ink">{{ collect($indicator->counted_kinds)->map(fn ($code) => $program->activityKindName($code))->implode(', ') }}</dd></div>
                        <div><dt class="text-muted">Sasaran &amp; periode</dt><dd class="text-ink">{{ $settings->targetGroupName($indicator->target_group) }} · {{ $indicator->frequency === 'monthly' ? 'bulanan' : $indicator->frequency }}</dd></div>
                        <div><dt class="text-muted">Sumber verifikasi</dt><dd class="text-ink">{{ $indicator->verification_source }}</dd></div>
                        <div><dt class="text-muted">Penanggung jawab</dt><dd class="text-ink">{{ $indicator->pic?->name ?? $program->pic?->name ?? '–' }}</dd></div>
                    </dl>
                </x-ui.card>
            @endforeach
        </div>
    @endif
    <p class="mt-3 text-xs text-muted">Cakupan = orang sasaran berbeda yang dilayani pada kegiatan yang dihitung ÷ penyebut × 100%. Desa dihitung dari domisili sasaran; gabungan = jumlah pembilang ÷ jumlah penyebut.</p>

    @include('livewire.simulation.puskesmas.partials.program-form')

    @if ($canManagePrograms)
        <flux:modal name="indicator-form" class="w-full max-w-2xl">
            <form wire:submit="saveIndicator" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">{{ $editIndicatorId ? 'Ubah indikator' : 'Tambah indikator' }}</h2>
                    <p class="text-sm text-muted">Kamus indikator program {{ $program->code }}. Periode hitung latihan: bulanan.</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input wire:model="iCode" label="Kode indikator" placeholder="mis. IND-02" />
                    <flux:input wire:model="iTarget" label="Target (%)" placeholder="mis. 85" />
                    <div class="sm:col-span-2"><flux:input wire:model="iName" label="Nama indikator" placeholder="mis. Cakupan balita ditimbang (D/S)" /></div>
                    <div class="sm:col-span-2"><flux:textarea wire:model="iDefinition" label="Definisi operasional (boleh kosong)" rows="2" /></div>
                    <flux:textarea wire:model="iNumerator" label="Pembilang" rows="2" placeholder="mis. Balita sasaran yang ditimbang (orang)" />
                    <flux:textarea wire:model="iDenominator" label="Penyebut" rows="2" placeholder="mis. Seluruh balita sasaran terdaftar" />
                    <flux:select wire:model="iSource" label="Sumber angka penyebut">
                        @foreach ($denominatorSources as $option)
                            <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:select wire:model="iPic" label="Penanggung jawab indikator">
                        <flux:select.option value="">Ikuti penanggung jawab program</flux:select.option>
                        @foreach ($formEmployees as $option)
                            <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <div class="sm:col-span-2"><flux:input wire:model="iVerification" label="Sumber verifikasi" placeholder="mis. Register penimbangan Posyandu (simulasi)" /></div>
                    <div class="sm:col-span-2">
                        <div class="mb-2 text-sm font-medium text-ink">Jenis kegiatan yang dihitung</div>
                        <div class="flex flex-wrap gap-4">
                            @foreach ($program->activity_kinds as $kind)
                                <flux:checkbox wire:model="iKinds" value="{{ $kind['code'] }}" label="{{ $kind['name'] }}" />
                            @endforeach
                        </div>
                    </div>
                    @if ($editIndicatorId)
                        <flux:checkbox wire:model="iActive" label="Indikator aktif" />
                    @endif
                </div>
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Simpan</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
