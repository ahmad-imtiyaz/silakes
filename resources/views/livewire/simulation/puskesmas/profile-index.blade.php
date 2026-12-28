<div>
    <x-ui.page-header title="Profil Fasilitas & Wilayah" description="Identitas Puskesmas, wilayah kerja (desa/kelurahan), Posyandu dan jejaring, jumlah penduduk, serta tabel sasaran per kelompok beserta sumber dan periode datanya.">
        <x-slot:actions>
            <flux:button icon="printer" :href="route('sim.puskesmas.profile.print', [$workspace, 'tahun' => $this->selectedYear()])" target="_blank">Cetak profil wilayah &amp; tabel sasaran</flux:button>
            @if ($canManage)
                @if ($tab === 'identitas')
                    <flux:button variant="primary" icon="pencil-square" wire:click="openProfileForm">Ubah identitas</flux:button>
                @elseif ($tab === 'wilayah')
                    <flux:button variant="primary" icon="plus" wire:click="openRegionForm">Tambah desa/kelurahan</flux:button>
                @endif
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Desa/kelurahan" :value="$stats['regions']" icon="map" tone="teal" />
        <x-ui.stat label="Jumlah penduduk" :value="angka($stats['population'], 0)" icon="users" :hint="angka($stats['households'], 0).' KK'" />
        <x-ui.stat label="Posyandu aktif" :value="$stats['networks']['posyandu'] ?? 0" icon="home" tone="sky" />
        <x-ui.stat label="Pustu & Poskesdes aktif" :value="($stats['networks']['pustu'] ?? 0) + ($stats['networks']['poskesdes'] ?? 0)" icon="building-storefront" tone="success" />
    </div>

    <div class="mb-4 inline-flex flex-wrap rounded-xl border border-line bg-white p-1" role="tablist" aria-label="Bagian profil">
        @foreach ($tabs as $key => $label)
            <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $tab === $key, 'text-ink-2 hover:bg-primary-50' => $tab !== $key])>
                {{ $label }}
            </button>
        @endforeach
    </div>
    <div wire:loading.delay class="mb-3 h-1 w-full animate-pulse rounded bg-primary-200"></div>

    @if ($tab === 'identitas')
        <div class="grid gap-6 lg:grid-cols-3">
            <x-ui.card class="lg:col-span-2">
                <div class="flex items-center gap-4">
                    <img src="{{ site_image($facility->logoSlot()) }}" alt="Logo {{ $facility->name }} (fiktif)" class="size-14" width="56" height="56">
                    <div>
                        <h2 class="text-xl font-extrabold text-primary-900">{{ $facility->name }}</h2>
                        <div class="text-sm text-muted"><span class="font-mono">{{ $facility->code }}</span> · {{ $profile['category'] ?? 'Puskesmas' }}</div>
                    </div>
                </div>
                <dl class="mt-6 grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                    <div><dt class="text-muted">Alamat</dt><dd class="font-medium text-ink">{{ $facility->address ?? '–' }}</dd></div>
                    <div><dt class="text-muted">Kecamatan / kabupaten</dt><dd class="font-medium text-ink">{{ collect([$profile['district'] ?? null, $profile['regency'] ?? null])->filter()->implode(', ') ?: '–' }}</dd></div>
                    <div><dt class="text-muted">Kepala Puskesmas</dt><dd class="font-medium text-ink">{{ $head?->name ?? '–' }}@if ($head) <span class="font-mono text-xs text-muted">({{ $head->employee_number }})</span>@endif</dd></div>
                    <div><dt class="text-muted">Telepon</dt><dd class="font-medium text-ink">{{ $profile['phone'] ?? '–' }}</dd></div>
                    <div><dt class="text-muted">Luas wilayah</dt><dd class="font-medium text-ink">{{ isset($profile['area_km2']) ? angka($profile['area_km2']).' km²' : '–' }}</dd></div>
                    <div><dt class="text-muted">Sumber &amp; periode data profil</dt><dd class="font-medium text-ink">{{ $profile['data_source'] ?? '–' }}{{ isset($profile['data_year']) ? ' · tahun '.$profile['data_year'] : '' }}</dd></div>
                </dl>
            </x-ui.card>

            <x-ui.card>
                <h2 class="text-base font-extrabold text-primary-900">Jenis pelayanan (poli &amp; unit)</h2>
                <ul class="mt-3 space-y-2 text-sm">
                    @forelse ($serviceUnits as $unit)
                        <li class="flex items-center justify-between gap-2"><span class="text-ink">{{ $unit->name }}</span><span class="font-mono text-xs text-muted">{{ $unit->code }}</span></li>
                    @empty
                        <li class="text-muted">Belum ada unit layanan.</li>
                    @endforelse
                </ul>
                <p class="mt-4 text-xs text-muted">Poli dan pegawai dikelola di <a href="{{ route('sim.master', $workspace) }}" wire:navigate class="font-semibold text-primary hover:text-primary-700">Data Induk &amp; Tarif</a>.</p>
            </x-ui.card>
        </div>

        <x-ui.card class="mt-6" padding="p-0">
            <div class="flex items-center justify-between px-5 pt-5">
                <h2 class="text-base font-extrabold text-primary-900">Wilayah kerja</h2>
                <button type="button" wire:click="$set('tab', 'wilayah')" class="text-sm font-semibold text-primary hover:text-primary-700">Lihat jejaring →</button>
            </div>
            <div class="mt-3 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr><th class="px-5 py-2.5">Desa/kelurahan</th><th class="px-4 py-2.5 text-right">Penduduk</th><th class="px-4 py-2.5 text-right">KK</th><th class="px-4 py-2.5">Jejaring</th><th class="px-5 py-2.5">Sumber &amp; periode</th></tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($regions as $region)
                            <tr wire:key="sum-region-{{ $region->id }}">
                                <td class="px-5 py-3"><div class="font-semibold text-ink">{{ $region->name }}</div><div class="text-xs text-muted"><span class="font-mono">{{ $region->code }}</span> · {{ $region->type->label() }}</div></td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $region->population !== null ? angka($region->population, 0) : '–' }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $region->households !== null ? angka($region->households, 0) : '–' }}</td>
                                <td class="px-4 py-3 text-ink-2">{{ $region->networkUnits->where('is_active', true)->count() }} unit</td>
                                <td class="px-5 py-3 text-xs text-muted">{{ $region->data_source ?? '–' }}{{ $region->data_year ? ' · '.$region->data_year : '' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><x-ui.empty-state title="Belum ada wilayah kerja" description="Tambahkan desa atau kelurahan di tab Wilayah & jejaring." /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    @elseif ($tab === 'wilayah')
        @if ($regions->isEmpty())
            <x-ui.card><x-ui.empty-state title="Belum ada desa/kelurahan" description="Wilayah kerja dari paket data akan tampil di sini." /></x-ui.card>
        @else
            <div class="grid gap-6 lg:grid-cols-2">
                @foreach ($regions as $region)
                    <x-ui.card wire:key="region-{{ $region->id }}">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h2 class="text-lg font-extrabold text-primary-900">{{ $region->name }}</h2>
                                <div class="text-xs text-muted"><span class="font-mono">{{ $region->code }}</span> · {{ $region->type->label() }} · {{ $region->data_source ?? 'sumber belum diisi' }}{{ $region->data_year ? ' ('.$region->data_year.')' : '' }}</div>
                            </div>
                            @if ($canManage)
                                <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="openRegionForm({{ $region->id }})">Ubah</flux:button>
                            @endif
                        </div>
                        <div class="mt-4 grid grid-cols-2 gap-3">
                            <div class="rounded-xl bg-surface px-4 py-3"><div class="text-xs text-muted">Penduduk</div><div class="font-display text-xl font-extrabold text-ink">{{ $region->population !== null ? angka($region->population, 0) : '–' }}</div></div>
                            <div class="rounded-xl bg-surface px-4 py-3"><div class="text-xs text-muted">Kepala keluarga</div><div class="font-display text-xl font-extrabold text-ink">{{ $region->households !== null ? angka($region->households, 0) : '–' }}</div></div>
                        </div>
                        <div class="mt-5 flex items-center justify-between">
                            <h3 class="text-sm font-bold text-ink-2">Posyandu &amp; jejaring</h3>
                            @if ($canManage)
                                <flux:button size="xs" variant="ghost" icon="plus" wire:click="openNetworkForm(null, {{ $region->id }})">Tambah jejaring</flux:button>
                            @endif
                        </div>
                        <ul class="mt-2 divide-y divide-line rounded-xl border border-line">
                            @forelse ($region->networkUnits as $unit)
                                <li wire:key="network-{{ $unit->id }}" @class(['flex items-center gap-3 px-4 py-2.5 text-sm', 'opacity-60' => ! $unit->is_active])>
                                    <flux:icon :icon="$unit->type->icon()" variant="mini" class="text-teal" />
                                    <div class="min-w-0 flex-1">
                                        <div class="font-semibold text-ink">{{ $unit->name }}</div>
                                        <div class="text-xs text-muted"><span class="font-mono">{{ $unit->code }}</span> · {{ $unit->type->label() }}{{ $unit->cadre_count !== null ? ' · '.$unit->cadre_count.' kader' : '' }}{{ $unit->address ? ' · '.$unit->address : '' }}</div>
                                    </div>
                                    @unless ($unit->is_active)<x-ui.chip tone="gray">Tidak aktif</x-ui.chip>@endunless
                                    @if ($canManage)
                                        <flux:button size="xs" variant="ghost" icon="pencil-square" wire:click="openNetworkForm({{ $unit->id }})" aria-label="Ubah {{ $unit->name }}" />
                                    @endif
                                </li>
                            @empty
                                <li class="px-4 py-3 text-sm text-muted">Belum ada jejaring di desa ini.</li>
                            @endforelse
                        </ul>
                    </x-ui.card>
                @endforeach
            </div>
        @endif
    @else
        <div class="mb-4 flex flex-wrap items-center gap-3">
            <div class="w-40">
                <flux:select wire:model.live="year" aria-label="Tahun tabel sasaran">
                    @foreach ($years as $option)
                        <flux:select.option value="{{ $option }}">Tahun {{ $option }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <p class="text-sm text-muted">Angka sasaran profil wilayah (perkiraan) berdampingan dengan jumlah orang aktif di register sasaran.</p>
        </div>

        <x-ui.card padding="p-0" class="overflow-hidden">
            @if ($table->rows === [])
                <x-ui.empty-state title="Belum ada desa/kelurahan" description="Tambahkan wilayah kerja lebih dulu." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5">Desa/kelurahan</th>
                                @foreach ($table->groups as $group)
                                    <th class="px-4 py-2.5 text-center">{{ $group['name'] }}@if ($group['note'])<div class="font-normal normal-case tracking-normal">{{ $group['note'] }}</div>@endif</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($table->rows as $row)
                                <tr wire:key="target-row-{{ $row['region']->id }}">
                                    <td class="px-5 py-3 font-semibold text-ink">{{ $row['region']->name }}</td>
                                    @foreach ($table->groups as $group)
                                        @php($cell = $row['cells'][$group['code']])
                                        <td class="px-4 py-3 text-center">
                                            @if ($canManage)
                                                <button type="button" wire:click="openEstimateForm({{ $row['region']->id }}, '{{ $group['code'] }}')" class="rounded-lg px-2 py-1 hover:bg-primary-50" aria-label="Ubah sasaran {{ $group['name'] }} {{ $row['region']->name }}">
                                                    <span class="font-display text-lg font-extrabold {{ $cell['estimate'] ? 'text-ink' : 'text-muted' }}">{{ $cell['estimate']?->estimated_count ?? '–' }}</span>
                                                </button>
                                            @else
                                                <span class="font-display text-lg font-extrabold {{ $cell['estimate'] ? 'text-ink' : 'text-muted' }}">{{ $cell['estimate']?->estimated_count ?? '–' }}</span>
                                            @endif
                                            <div class="text-xs text-muted">terdaftar {{ $cell['registered'] }}</div>
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="border-t-2 border-line bg-surface/60 font-semibold">
                            <tr>
                                <td class="px-5 py-3 text-ink">Jumlah</td>
                                @foreach ($table->groups as $group)
                                    <td class="px-4 py-3 text-center"><div class="text-ink">{{ $table->totals[$group['code']]['estimate'] ?? '–' }}</div><div class="text-xs font-normal text-muted">terdaftar {{ $table->totals[$group['code']]['registered'] }}</div></td>
                                @endforeach
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </x-ui.card>
        <p class="mt-3 text-xs text-muted">Sumber data tahun {{ $table->year }}: {{ $table->sources() ?: 'belum ada angka' }}. Indikator program memilih penyebutnya sendiri: <em>sasaran terdaftar</em> (register sasaran) atau <em>angka sasaran profil wilayah</em> (tabel ini).@if ($canManage) Klik angka untuk mengubahnya.@endif</p>
    @endif

    @include('livewire.simulation.puskesmas.partials.profile-forms')
</div>
