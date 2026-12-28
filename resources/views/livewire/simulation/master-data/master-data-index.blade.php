<div>
    <x-ui.page-header title="Data induk" description="Data acuan bersama untuk semua transaksi di fasilitas ini: unit layanan, bangsal, pegawai, jadwal dokter, penjamin, tarif, dan kode latihan. Semuanya fiktif dan berasal dari paket data skenario." />

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex flex-wrap rounded-xl border border-line bg-white p-1" role="tablist" aria-label="Jenis data induk">
            @foreach (\App\Livewire\Simulation\MasterData\MasterDataIndex::TABS as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')" wire:key="tab-{{ $key }}"
                    @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $tab === $key, 'text-ink-2 hover:text-primary-700' => $tab !== $key])>{{ $label }}</button>
            @endforeach
        </div>
        @if (in_array($tab, ['pegawai', 'tarif', 'kode'], true))
            <div class="w-full sm:w-72">
                <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" aria-label="Cari data induk"
                    :placeholder="match ($tab) { 'pegawai' => 'Cari nama, nomor, profesi', 'tarif' => 'Cari kode atau nama layanan', default => 'Cari kode atau deskripsi' }" />
            </div>
        @endif
    </div>

    <div wire:loading.delay class="mb-3 h-1 w-full animate-pulse rounded bg-primary-200"></div>

    @switch($tab)
        @case('unit')
            <div class="grid gap-6 xl:grid-cols-3">
                <x-ui.card class="xl:col-span-1">
                    <div class="flex items-start gap-4">
                        <x-ui.image :name="$facility?->logoSlot() ?? 'logo-rs-simulasi'" alt="Logo fasilitas simulasi" class="size-14 shrink-0" width="56" height="56" />
                        <div class="min-w-0">
                            <p class="text-xs font-semibold uppercase tracking-wide text-muted">Fasilitas</p>
                            <h2 class="font-extrabold text-primary-900">{{ $facility?->name ?? '–' }}</h2>
                            <p class="text-sm text-ink-2">{{ $facility?->type?->label() }} · kode <span class="font-mono">{{ $facility?->code }}</span></p>
                            @if ($facility?->address)
                                <p class="mt-1 text-sm text-muted">{{ $facility->address }}</p>
                            @endif
                        </div>
                    </div>
                </x-ui.card>
                <x-ui.card padding="p-0" class="overflow-hidden xl:col-span-2">
                    <div class="px-5 pt-5">
                        <h2 class="text-lg font-extrabold text-primary-900">Unit layanan</h2>
                        <p class="text-xs text-muted">Poli, IGD, penunjang, dan unit kerja yang bisa dipilih saat mendaftar atau meminta layanan.</p>
                    </div>
                    <div class="mt-3 overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-surface text-xs uppercase tracking-wide text-muted">
                                <tr><th class="px-5 py-2.5">Kode</th><th class="px-5 py-2.5">Nama</th><th class="px-5 py-2.5">Jenis</th><th class="px-5 py-2.5">Status</th></tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @forelse ($this->units as $unit)
                                    <tr wire:key="unit-{{ $unit->id }}">
                                        <td class="px-5 py-2.5 font-mono text-xs">{{ $unit->code }}</td>
                                        <td class="px-5 py-2.5 font-medium text-ink">{{ $unit->name }}</td>
                                        <td class="px-5 py-2.5 text-ink-2">{{ $unit->type->label() }}</td>
                                        <td class="px-5 py-2.5"><x-ui.chip :tone="$unit->is_active ? 'success' : 'gray'">{{ $unit->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.chip></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4"><x-ui.empty-state title="Belum ada unit layanan" description="Unit layanan dimuat dari paket data saat sesi disiapkan." /></td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-ui.card>
            </div>
            @break

        @case('bangsal')
            @php($beds = $this->wards->flatMap->beds)
            <div class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @foreach (\App\Enums\BedStatus::cases() as $status)
                    <x-ui.card padding="p-4" wire:key="bs-{{ $status->value }}">
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-muted">{{ $status->label() }}</span>
                            <x-ui.chip :tone="$status->color()" dot>{{ $beds->where('status', $status)->count() }}</x-ui.chip>
                        </div>
                    </x-ui.card>
                @endforeach
            </div>
            <div class="grid gap-6 lg:grid-cols-2">
                @forelse ($this->wards as $ward)
                    <x-ui.card wire:key="ward-{{ $ward->id }}">
                        <div class="flex items-baseline justify-between gap-2">
                            <h2 class="text-lg font-extrabold text-primary-900">{{ $ward->name }}</h2>
                            <span class="font-mono text-xs text-muted">{{ $ward->code }} · {{ $ward->beds->count() }} tempat tidur</span>
                        </div>
                        <ul class="mt-3 grid gap-2 sm:grid-cols-2">
                            @foreach ($ward->beds as $bed)
                                <li class="flex items-center justify-between gap-2 rounded-xl border border-line px-3 py-2" wire:key="bed-{{ $bed->id }}">
                                    <div class="min-w-0">
                                        <div class="font-mono text-sm font-semibold text-ink">{{ $bed->code }}</div>
                                        <div class="truncate text-xs text-muted">{{ $bed->room_name }} · {{ $bed->bed_class->label() }}</div>
                                    </div>
                                    <x-ui.chip :tone="$bed->status->color()" dot>{{ $bed->status->label() }}</x-ui.chip>
                                </li>
                            @endforeach
                        </ul>
                    </x-ui.card>
                @empty
                    <x-ui.card class="lg:col-span-2"><x-ui.empty-state title="Belum ada bangsal" description="Bangsal dan tempat tidur dimuat dari paket data saat sesi disiapkan." /></x-ui.card>
                @endforelse
            </div>
            <p class="mt-3 text-xs text-muted">Status tempat tidur berubah otomatis saat admisi, pindah, dan pulang. Tempat tidur bekas pasien berstatus <em>Dibersihkan</em> sampai petugas bangsal menandainya siap.</p>
            @break

        @case('pegawai')
            <x-ui.card padding="p-0" class="overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[760px] text-left text-sm">
                        <thead class="bg-surface text-xs uppercase tracking-wide text-muted">
                            <tr><th class="px-5 py-2.5">No. pegawai</th><th class="px-5 py-2.5">Nama</th><th class="px-5 py-2.5">Profesi</th><th class="px-5 py-2.5">Jabatan</th><th class="px-5 py-2.5">Unit</th><th class="px-5 py-2.5">Status</th></tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($this->employees as $employee)
                                <tr wire:key="emp-{{ $employee->id }}">
                                    <td class="px-5 py-2.5 font-mono text-xs">{{ $employee->employee_number }}</td>
                                    <td class="px-5 py-2.5 font-medium text-ink">{{ $employee->name }}</td>
                                    <td class="px-5 py-2.5 text-ink-2">{{ $employee->profession }}</td>
                                    <td class="px-5 py-2.5 text-ink-2">{{ $employee->position ?? '–' }}</td>
                                    <td class="px-5 py-2.5 text-ink-2">{{ $employee->serviceUnit?->name ?? '–' }}</td>
                                    <td class="px-5 py-2.5">
                                        <x-ui.chip :tone="$employee->is_active ? 'success' : 'gray'">{{ $employee->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.chip>
                                        @if ($employee->employment_type)
                                            <span class="ml-1 text-xs text-muted">{{ $employee->employment_type->label() }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6"><x-ui.empty-state title="Pegawai tidak ditemukan" description="Coba kata kunci lain." /></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-ui.card>
            <p class="mt-3 text-xs text-muted">
                Daftar ini hanya untuk dibaca. Pegawai dikelola Bagian SDM di menu SDM (U-05A) › Data Pegawai &amp; Organisasi.
                @if (\App\Simulation\Hr\HrAccess::canOpen())
                    <a href="{{ route('sim.hr.employees', $workspace) }}" wire:navigate class="font-semibold text-primary hover:text-primary-700">Buka Data Pegawai &amp; Organisasi</a>
                @endif
            </p>
            @break

        @case('jadwal')
            @php($today = now()->dayOfWeekIso)
            @php($rows = $this->schedules->groupBy(fn ($s) => $s->sim_service_unit_id.'-'.$s->sim_employee_id))
            <x-ui.card padding="p-0" class="overflow-hidden">
                <div class="px-5 pt-5">
                    <h2 class="text-lg font-extrabold text-primary-900">Jadwal praktik dokter</h2>
                    <p class="text-xs text-muted">Dipakai petugas loket saat mendaftarkan pasien rawat jalan: hanya dokter yang praktik hari ini yang bisa dipilih, dan kuota per hari dijaga. IGD buka 24 jam tanpa jadwal.</p>
                </div>
                <div class="mt-3 overflow-x-auto">
                    <table class="w-full min-w-[900px] text-left text-sm">
                        <thead class="bg-surface text-xs uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5">Poli</th>
                                <th class="px-5 py-2.5">Dokter</th>
                                @foreach (\App\Models\Simulation\SimDoctorSchedule::DAYS as $num => $day)
                                    <th @class(['px-3 py-2.5 text-center', 'bg-primary-50 text-primary-700' => $num === $today])>{{ $day }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($rows as $key => $items)
                                @php($first = $items->first())
                                <tr wire:key="sched-{{ $key }}">
                                    <td class="px-5 py-2.5 text-ink-2">{{ $first->serviceUnit->name }}</td>
                                    <td class="px-5 py-2.5 font-medium text-ink">{{ $first->doctor->name }}</td>
                                    @foreach (\App\Models\Simulation\SimDoctorSchedule::DAYS as $num => $day)
                                        @php($slot = $items->where('day_of_week', $num))
                                        <td @class(['px-3 py-2.5 text-center text-xs', 'bg-primary-50/60' => $num === $today])>
                                            @forelse ($slot as $s)
                                                <span class="block whitespace-nowrap font-mono text-ink">{{ $s->timeRange() }}</span>
                                                <span class="block text-muted">kuota {{ $s->quota ?? '∞' }}</span>
                                            @empty
                                                <span class="text-muted" aria-label="Tidak praktik">–</span>
                                            @endforelse
                                        </td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr><td colspan="9"><x-ui.empty-state title="Belum ada jadwal dokter" description="Paket data ini tidak memuat jadwal praktik, jadi dokter dipilih langsung dari daftar dokter poli saat pendaftaran." /></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-ui.card>
            <p class="mt-3 text-xs text-muted">Kolom berwarna adalah hari ini. Jam praktik hanya keterangan; praktikum tetap bisa berjalan di luar jam tersebut.</p>
            @break

        @case('penjamin')
            <x-ui.card padding="p-0" class="overflow-hidden">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs uppercase tracking-wide text-muted">
                        <tr><th class="px-5 py-2.5">Kode</th><th class="px-5 py-2.5">Nama</th><th class="px-5 py-2.5">Jenis</th></tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($this->payers as $payer)
                            <tr wire:key="payer-{{ $payer->id }}">
                                <td class="px-5 py-2.5 font-mono text-xs">{{ $payer->code }}</td>
                                <td class="px-5 py-2.5 font-medium text-ink">{{ $payer->name }}</td>
                                <td class="px-5 py-2.5 text-ink-2">{{ $payer->type->label() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </x-ui.card>
            <p class="mt-3 text-xs text-muted">Penjamin JKN dan asuransi di sini tiruan. Tidak ada sambungan ke BPJS atau perusahaan asuransi sungguhan.</p>
            @break

        @case('tarif')
            <div class="mb-4 rounded-2xl border border-line bg-primary-50 p-4 text-sm text-primary-800">
                <strong>Cara kerja tarif.</strong> Setiap tarif punya periode berlaku. Saat layanan dicatat, harganya
                <strong>dibekukan</strong> sesuai tarif hari itu, jadi tagihan lama tidak ikut berubah bila tarif naik.
                @if ($canManageTariffs)
                    Klik <strong>Ubah tarif</strong> untuk menetapkan tarif baru mulai tanggal tertentu.
                @else
                    Tarif hanya bisa diubah oleh peran <strong>Bagian Keuangan</strong>.
                @endif
            </div>
            <x-ui.card padding="p-0" class="overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[820px] text-left text-sm">
                        <thead class="bg-surface text-xs uppercase tracking-wide text-muted">
                            <tr><th class="px-5 py-2.5">Layanan</th><th class="px-5 py-2.5">Berlaku untuk</th><th class="px-5 py-2.5 text-right">Tarif</th><th class="px-5 py-2.5">Periode</th><th class="px-5 py-2.5"><span class="sr-only">Aksi</span></th></tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($this->serviceTypes as $type)
                                @php($groups = $type->tariffs->groupBy(fn ($t) => ($t->sim_payer_id ?? 0).'|'.($t->bed_class?->value ?? '')))
                                @forelse ($groups as $scopeKey => $periods)
                                    @php($current = $periods->first(fn ($t) => $t->valid_from->toDateString() <= $today && ($t->valid_to === null || $t->valid_to->toDateString() >= $today)))
                                    @php($upcoming = $periods->filter(fn ($t) => $t->valid_from->toDateString() > $today)->sortBy('valid_from'))
                                    @php($history = $periods->filter(fn ($t) => $t->valid_to !== null && $t->valid_to->toDateString() < $today))
                                    @php($sample = $periods->first())
                                    <tr wire:key="tariff-{{ $type->id }}-{{ $scopeKey }}" class="align-top">
                                        <td class="px-5 py-3">
                                            @if ($loop->first)
                                                <div class="font-medium text-ink">{{ $type->name }}</div>
                                                <div class="text-xs text-muted"><span class="font-mono">{{ $type->code }}</span> · {{ $type->category->label() }}</div>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3 text-ink-2">{{ \App\Actions\Simulation\Billing\SetTariff::scopeLabel($sample->payer, $sample->bed_class) }}</td>
                                        <td class="px-5 py-3 text-right font-semibold tabular-nums text-ink">{{ $current ? rupiah($current->amount) : '–' }}</td>
                                        <td class="px-5 py-3 text-xs text-ink-2">
                                            @if ($current)
                                                Sejak {{ $current->valid_from->translatedFormat('d M Y') }}{{ $current->valid_to ? ' s.d. '.$current->valid_to->translatedFormat('d M Y') : '' }}
                                            @else
                                                <span class="text-warning-text">Tidak ada tarif berlaku hari ini</span>
                                            @endif
                                            @foreach ($upcoming as $next)
                                                <div class="mt-1"><x-ui.chip tone="info">Mulai {{ $next->valid_from->translatedFormat('d M Y') }}: {{ rupiah($next->amount) }}</x-ui.chip></div>
                                            @endforeach
                                            @if ($history->isNotEmpty())
                                                <details class="mt-1">
                                                    <summary class="cursor-pointer text-primary-700">Riwayat ({{ $history->count() }})</summary>
                                                    <ul class="mt-1 space-y-0.5">
                                                        @foreach ($history as $old)
                                                            <li>{{ $old->valid_from->translatedFormat('d M Y') }} – {{ $old->valid_to->translatedFormat('d M Y') }}: {{ rupiah($old->amount) }}</li>
                                                        @endforeach
                                                    </ul>
                                                </details>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3 text-right">
                                            @if ($canManageTariffs)
                                                <flux:button size="sm" variant="outline" icon="pencil-square" wire:click="openTariff({{ $type->id }}, {{ $sample->id }})">Ubah tarif</flux:button>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr wire:key="tariff-{{ $type->id }}-none">
                                        <td class="px-5 py-3"><div class="font-medium text-ink">{{ $type->name }}</div><div class="font-mono text-xs text-muted">{{ $type->code }}</div></td>
                                        <td class="px-5 py-3 text-warning-text" colspan="3">Belum ada tarif</td>
                                        <td class="px-5 py-3 text-right">
                                            @if ($canManageTariffs)
                                                <flux:button size="sm" variant="outline" icon="plus" wire:click="openTariff({{ $type->id }})">Tetapkan tarif</flux:button>
                                            @endif
                                        </td>
                                    </tr>
                                @endforelse
                            @empty
                                <tr><td colspan="5"><x-ui.empty-state title="Layanan tidak ditemukan" description="Coba kata kunci lain." /></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-ui.card>
            @break

        @case('kode')
            <x-ui.card padding="p-0" class="overflow-hidden">
                <div class="px-5 pt-5">
                    <h2 class="text-lg font-extrabold text-primary-900">Kode latihan</h2>
                    <p class="text-xs text-muted">Daftar kode diagnosis dan tindakan yang dipakai paket praktik. Hanya untuk latihan pengodean, bukan untuk keputusan klinis.</p>
                </div>
                <div class="mt-3 overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs uppercase tracking-wide text-muted">
                            <tr><th class="px-5 py-2.5">Jenis</th><th class="px-5 py-2.5">Kode</th><th class="px-5 py-2.5">Deskripsi</th></tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($this->codes as $code)
                                <tr wire:key="code-{{ $code->id }}">
                                    <td class="px-5 py-2.5 text-ink-2">{{ $code->system->label() }}</td>
                                    <td class="px-5 py-2.5 font-mono text-xs font-semibold">{{ $code->code }}</td>
                                    <td class="px-5 py-2.5 text-ink">{{ $code->description }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3"><x-ui.empty-state title="Kode tidak ditemukan" description="Coba kata kunci lain." /></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="px-5 py-3">{{ $this->codes->links() }}</div>
            </x-ui.card>
            @break
    @endswitch

    <flux:modal name="set-tariff" class="w-full max-w-lg">
        <form wire:submit="saveTariff" class="space-y-4" novalidate>
            <div>
                <flux:heading size="lg">{{ $this->editingType ? 'Tarif baru: '.$this->editingType->name : 'Tarif baru' }}</flux:heading>
                <flux:text class="mt-1">Tarif lama otomatis berakhir sehari sebelum tanggal berlaku. Tagihan yang sudah tercatat tidak berubah.</flux:text>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:select wire:model="payerId" label="Penjamin">
                    <flux:select.option value="">Semua penjamin</flux:select.option>
                    @foreach ($this->payers as $payer)
                        <flux:select.option :value="$payer->id">{{ $payer->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model="bedClass" label="Kelas rawat">
                    <flux:select.option value="">Semua kelas</flux:select.option>
                    @foreach ($bedClasses as $class)
                        <flux:select.option :value="$class->value">{{ $class->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="amount" label="Tarif baru (Rp)" inputmode="numeric" placeholder="mis. 80000" />
                <flux:input wire:model="validFrom" type="date" label="Berlaku mulai" :min="$today" />
            </div>
            <flux:textarea wire:model="reason" label="Alasan perubahan" rows="2" placeholder="mis. Penyesuaian tarif tahun anggaran baru" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary" icon="check">Simpan tarif</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
