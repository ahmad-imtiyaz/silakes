<div>
    <x-ui.page-header title="Kredensial" description="Tenaga kesehatan berizin baru sah bertugas bila punya Surat Penugasan Klinis (SPK) yang berlaku. Bagian SDM menyiapkan berkas kredensial (pemeriksaan dokumen KR-1 dan orientasi KR-2), Kepala Unit memberi rekomendasi kewenangan, lalu Pimpinan menetapkan SPK yang berlaku 3 tahun. SPK yang berakhir dalam 90 hari perlu rekredensial." />

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="SPK berlaku" :value="$stats['valid']" icon="shield-check" tone="success" />
        <x-ui.stat label="Segera berakhir" :value="$stats['expiring']" icon="clock" tone="warning" :hint="'≤ '.$reminderDays.' hari, perlu rekredensial'" />
        <x-ui.stat label="Belum dikredensial atau berakhir" :value="$stats['missing']" icon="exclamation-triangle" tone="danger" hint="Tidak sah dijadwalkan (B-5)" />
        <x-ui.stat label="Berkas menunggu keputusan" :value="$stats['submitted'] + $stats['recommended']" icon="document-check" tone="sky" :hint="$stats['submitted'].' rekomendasi · '.$stats['recommended'].' penetapan'" />
    </div>

    @if ($canRecommend && $stats['submitted'] > 0)
        <div class="mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-warning bg-warning-bg p-4 text-sm text-warning-text">
            <flux:icon.bell-alert class="size-5" />
            <span>{{ $stats['submitted'] }} berkas kredensial menunggu rekomendasi kewenangan Anda sebagai Kepala Unit.</span>
            <flux:button size="sm" class="ml-auto" wire:click="$set('tab', 'berkas')">Tampilkan</flux:button>
        </div>
    @endif
    @if ($canDecide && $stats['recommended'] > 0)
        <div class="mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-warning bg-warning-bg p-4 text-sm text-warning-text">
            <flux:icon.bell-alert class="size-5" />
            <span>{{ $stats['recommended'] }} berkas kredensial menunggu penetapan SPK oleh Anda sebagai Pimpinan.</span>
            <flux:button size="sm" class="ml-auto" wire:click="$set('tab', 'berkas')">Tampilkan</flux:button>
        </div>
    @endif

    <div class="mb-4 flex flex-wrap items-center gap-3">
        <div class="inline-flex flex-wrap rounded-xl border border-line bg-white p-1" role="tablist" aria-label="Bagian kredensial">
            @foreach ($tabs as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                    @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $tab === $key, 'text-ink-2 hover:bg-primary-50' => $tab !== $key])>{{ $label }}</button>
            @endforeach
        </div>
        @if ($tab === 'spk')
            <div class="w-60"><flux:input wire:model.live.debounce.400ms="search" icon="magnifying-glass" placeholder="Cari nama atau nomor pegawai" aria-label="Cari pegawai" /></div>
            <div class="w-56">
                <flux:select wire:model.live="unit" aria-label="Unit">
                    <flux:select.option value="">Semua unit</flux:select.option>
                    @foreach ($units as $option)
                        <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <div class="w-56">
                <flux:select wire:model.live="state" aria-label="Keadaan SPK">
                    <flux:select.option value="">Semua keadaan SPK</flux:select.option>
                    @foreach ($states as $option)
                        <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
        @endif
    </div>

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
        @if ($tab === 'spk')
            @if ($rows->isEmpty())
                <x-ui.empty-state title="Tidak ada tenaga kesehatan" description="Tidak ada tenaga kesehatan berizin yang cocok dengan saringan ini." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5">Pegawai</th>
                                <th class="px-4 py-2.5">SPK berlaku</th>
                                <th class="px-4 py-2.5">Berlaku sampai</th>
                                <th class="px-4 py-2.5">Keadaan</th>
                                <th class="px-5 py-2.5">Berkas kredensial</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($rows as $row)
                                @php $employee = $row['employee']; $spk = $row['current'] ?? $row['latest']; @endphp
                                <tr wire:key="spk-{{ $employee->id }}" class="hover:bg-surface/60">
                                    <td class="px-5 py-3"><a href="{{ route('sim.hr.employee', [$workspace, $employee->id]) }}" wire:navigate class="font-medium text-ink hover:text-primary">{{ $employee->name }}</a><div class="text-xs text-muted">{{ $employee->employee_number }} · {{ $employee->profession }} · {{ $employee->serviceUnit?->name }}</div></td>
                                    <td class="px-4 py-3">
                                        @if ($spk)
                                            <a href="{{ route('sim.hr.credential', [$workspace, $spk->id]) }}" wire:navigate class="font-mono text-xs font-semibold text-primary hover:text-primary-700">{{ $spk->spk_number }}</a>
                                            @if ($spk->is_history)<div class="text-xs text-muted">riwayat paket</div>@endif
                                        @else
                                            <span class="text-muted">–</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-ink-2">{{ $spk?->effectiveUntil()?->translatedFormat('d M Y') ?? '–' }}</td>
                                    <td class="px-4 py-3"><x-ui.chip :tone="$row['state']->color()" dot>{{ $row['state']->label() }}</x-ui.chip></td>
                                    <td class="whitespace-nowrap px-5 py-3">
                                        @if ($row['open'])
                                            <a href="{{ route('sim.hr.credential', [$workspace, $row['open']->id]) }}" wire:navigate><x-ui.chip :tone="$row['open']->status->color()">{{ $row['open']->credential_number }} · {{ $row['open']->status->label() }}</x-ui.chip></a>
                                        @elseif ($canPrepare && $row['state']->needsAction())
                                            <flux:button size="sm" variant="primary" icon="document-plus" wire:click="prepare({{ $employee->id }})">{{ $row['latest'] ? 'Siapkan rekredensial' : 'Siapkan kredensial' }}</flux:button>
                                        @else
                                            <span class="text-xs text-muted">–</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            <p class="border-t border-line px-5 py-3 text-xs text-muted">
                Tenaga kesehatan = profesi yang wajib STR &amp; SIP di paket data. Berlaku sampai = tanggal akhir SPK, atau sehari sebelum SPK pengganti berlaku.
                @if ($required) SPK menjadi syarat jadwal: penugasan tanpa SPK berlaku ditandai benturan B-5 di Jadwal &amp; Shift. @endif
            </p>
        @else
            @if ($files->isEmpty())
                <x-ui.empty-state image="kosong-data" title="Belum ada berkas kredensial" description="Berkas disiapkan Bagian SDM dari tab SPK tenaga kesehatan, untuk pegawai yang belum dikredensial atau SPK-nya segera berakhir." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5">Nomor</th>
                                <th class="px-4 py-2.5">Pegawai</th>
                                <th class="px-4 py-2.5">Jenis</th>
                                <th class="px-4 py-2.5">SPK</th>
                                <th class="px-5 py-2.5">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($files as $file)
                                <tr wire:key="krd-{{ $file->id }}" class="hover:bg-surface/60">
                                    <td class="px-5 py-3"><a href="{{ route('sim.hr.credential', [$workspace, $file->id]) }}" wire:navigate class="font-mono text-xs font-semibold text-primary hover:text-primary-700">{{ $file->credential_number }}</a></td>
                                    <td class="px-4 py-3"><div class="font-medium text-ink">{{ $file->employee->name }}</div><div class="text-xs text-muted">{{ $file->employee->employee_number }} · {{ $file->employee->profession }} · {{ $file->employee->serviceUnit?->name }}</div></td>
                                    <td class="px-4 py-3 text-ink-2">{{ $file->kind->label() }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-ink-2">{{ $file->spk_number ? $file->spk_number.' · s.d. '.$file->effectiveUntil()?->translatedFormat('d M Y') : '–' }}</td>
                                    <td class="px-5 py-3"><x-ui.chip :tone="$file->status->color()" dot>{{ $file->status->label() }}</x-ui.chip></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @endif
    </x-ui.card>
</div>
