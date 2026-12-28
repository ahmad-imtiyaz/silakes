<div>
    <x-ui.page-header title="Data Pegawai & Organisasi" description="Daftar pegawai fiktif per unit: nomor pegawai, profesi, jabatan, penempatan, jenis hubungan kerja, mulai kerja, status aktif, serta pusat biaya (U-05B) tempat biaya tenaganya dibebankan.">
        <x-slot:actions>
            <flux:button icon="printer" :href="route('sim.hr.employees.print', [$workspace, 'unit' => $unit, 'status' => $status])" target="_blank">Cetak daftar per unit</flux:button>
            @if ($canManageEmployees)
                <flux:button variant="primary" icon="plus" wire:click="openEmployeeForm">Tambah pegawai</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Pegawai aktif" :value="$stats['active']" icon="user-group" />
        <x-ui.stat label="Tidak aktif" :value="$stats['inactive']" icon="user-minus" tone="sky" hint="Mis. tugas belajar; tidak dihitung sebagai tenaga tersedia" />
        <x-ui.stat label="Kontrak, honorer & mitra" :value="$stats['nonPermanent']" icon="document-text" tone="teal" hint="Pegawai aktif yang wajib punya kontrak kerja" />
        <a href="{{ route('sim.hr.documents', [$workspace, 'saringan' => 'pengingat']) }}" wire:navigate class="block rounded-2xl transition hover:-translate-y-0.5">
            <x-ui.stat label="Dokumen perlu tindak lanjut" :value="$stats['documents']" icon="bell-alert" tone="warning" hint="Kedaluwarsa atau segera berakhir" />
        </a>
    </div>

    <div class="mb-4 inline-flex rounded-xl border border-line bg-white p-1" role="tablist" aria-label="Bagian data pegawai">
        @foreach ($tabs as $key => $label)
            <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $tab === $key, 'text-ink-2 hover:bg-primary-50' => $tab !== $key])>
                {{ $label }}
            </button>
        @endforeach
    </div>

    @if ($tab === 'pegawai')
        <div class="mb-4 flex flex-wrap items-center gap-3">
            <div class="w-64"><flux:input wire:model.live.debounce.400ms="search" icon="magnifying-glass" placeholder="Cari nama, nomor, jabatan" aria-label="Cari pegawai" /></div>
            <div class="w-56">
                <flux:select wire:model.live="unit" aria-label="Unit penempatan">
                    <flux:select.option value="">Semua unit</flux:select.option>
                    @foreach ($units as $option)
                        <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <div class="w-56">
                <flux:select wire:model.live="profession" aria-label="Profesi">
                    <flux:select.option value="">Semua profesi</flux:select.option>
                    @foreach ($professions as $option)
                        <flux:select.option value="{{ $option }}">{{ $option }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <div class="w-40">
                <flux:select wire:model.live="status" aria-label="Status pegawai">
                    <flux:select.option value="">Semua status</flux:select.option>
                    <flux:select.option value="aktif">Aktif</flux:select.option>
                    <flux:select.option value="nonaktif">Tidak aktif</flux:select.option>
                </flux:select>
            </div>
        </div>

        <x-ui.card padding="p-0" class="overflow-hidden">
            <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
            @if ($employees->isEmpty())
                <x-ui.empty-state title="Pegawai tidak ditemukan" description="Coba kata kunci atau saringan lain." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5">Pegawai</th>
                                <th class="px-4 py-2.5">Profesi &amp; jabatan</th>
                                <th class="px-4 py-2.5">Unit penempatan</th>
                                <th class="px-4 py-2.5">Pusat biaya</th>
                                <th class="px-4 py-2.5">Hubungan kerja</th>
                                <th class="px-4 py-2.5">Status</th>
                                @if ($canManageEmployees)<th class="px-5 py-2.5"><span class="sr-only">Aksi</span></th>@endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($employees as $employee)
                                <tr wire:key="employee-{{ $employee->id }}" class="hover:bg-surface/60">
                                    <td class="px-5 py-3">
                                        <a href="{{ route('sim.hr.employee', [$workspace, $employee->id]) }}" wire:navigate class="font-semibold text-primary hover:text-primary-700">{{ $employee->name }}</a>
                                        <div class="font-mono text-xs text-muted">{{ $employee->employee_number }}</div>
                                    </td>
                                    <td class="px-4 py-3"><div class="text-ink">{{ $employee->profession }}</div><div class="text-xs text-muted">{{ $employee->position ?? '–' }}</div></td>
                                    <td class="px-4 py-3 text-ink-2">{{ $employee->serviceUnit?->name ?? '–' }}</td>
                                    <td class="px-4 py-3 text-ink-2">{{ $employee->costCenter?->label() ?? '–' }}</td>
                                    <td class="px-4 py-3"><div class="text-ink-2">{{ $employee->employment_type->label() }}</div><div class="text-xs text-muted">Mulai {{ $employee->started_on?->translatedFormat('d M Y') ?? '–' }}</div></td>
                                    <td class="px-4 py-3"><x-ui.chip :tone="$employee->is_active ? 'success' : 'gray'" dot>{{ $employee->is_active ? 'Aktif' : 'Tidak aktif' }}</x-ui.chip></td>
                                    @if ($canManageEmployees)
                                        <td class="px-5 py-3 text-right"><flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="openEmployeeForm({{ $employee->id }})">Ubah</flux:button></td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($employees->hasPages())
                    <div class="border-t border-line px-5 py-3">{{ $employees->links() }}</div>
                @endif
            @endif
        </x-ui.card>
        <p class="mt-3 text-xs text-muted">Profesi dipilih dari daftar profesi paket data agar analisis beban kerja dan jadwal mencocokkan profesi dengan tepat. Pegawai tidak aktif tidak dihitung sebagai tenaga tersedia.</p>
    @else
        <div wire:loading.delay class="mb-3 h-1 w-full animate-pulse rounded bg-primary-200"></div>
        @if ($organization->isEmpty())
            <x-ui.card><x-ui.empty-state title="Belum ada pegawai" description="Pegawai dari paket data akan tampil di sini setelah sesi disiapkan." /></x-ui.card>
        @else
            <div class="grid gap-4 lg:grid-cols-2">
                @foreach ($organization as $row)
                    <x-ui.card wire:key="org-{{ $row['unit']?->id ?? 0 }}">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h2 class="text-base font-extrabold text-primary-900">{{ $row['unit']?->name ?? 'Tanpa unit' }}</h2>
                                <div class="font-mono text-xs text-muted">{{ $row['unit']?->code }}</div>
                            </div>
                            <div class="text-right text-sm">
                                <div class="font-display text-xl font-extrabold text-ink">{{ $row['active'] }}</div>
                                <div class="text-xs text-muted">pegawai aktif{{ $row['inactive'] > 0 ? ' · '.$row['inactive'].' tidak aktif' : '' }}</div>
                            </div>
                        </div>
                        <div class="mt-4 space-y-3">
                            @foreach ($row['centers'] as $center)
                                <div class="rounded-xl border border-line p-3">
                                    <div class="flex items-center gap-2 text-sm font-semibold text-ink-2">
                                        <flux:icon.building-office-2 variant="micro" class="text-primary-500" />
                                        Pusat biaya: {{ $center['center']?->label() ?? 'belum dipasang' }}
                                    </div>
                                    <div class="mt-2 flex flex-wrap gap-2">
                                        @forelse ($center['professions'] as $name => $count)
                                            <x-ui.chip tone="info">{{ $name }}: {{ $count }}</x-ui.chip>
                                        @empty
                                            <span class="text-xs text-muted">Tidak ada pegawai aktif.</span>
                                        @endforelse
                                        @if ($center['inactive'] > 0)
                                            <x-ui.chip tone="gray">Tidak aktif: {{ $center['inactive'] }}</x-ui.chip>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </x-ui.card>
                @endforeach
            </div>
        @endif
    @endif

    @include('livewire.simulation.hr.partials.employee-form')
</div>
