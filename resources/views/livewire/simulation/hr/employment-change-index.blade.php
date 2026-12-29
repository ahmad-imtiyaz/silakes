<div>
    <x-ui.page-header title="Mutasi & Akhir Masa Kerja" description="Bagian SDM menyusun mutasi (rotasi antarunit, promosi, penyesuaian jabatan) dan akhir masa kerja; pengunduran diri diajukan Pegawai. Pimpinan menetapkan. Perubahan berlaku otomatis pada tanggalnya, dan penugasan jadwal sesudahnya menjadi perlu pengganti di Jadwal & Shift.">
        <x-slot:actions>
            @if ($endingKinds !== [])
                <flux:button icon="user-minus" wire:click="openEndingForm">{{ $canManage ? 'Ajukan akhir masa kerja' : 'Ajukan pengunduran diri' }}</flux:button>
            @endif
            @if ($canManage)
                <flux:button variant="primary" icon="arrows-right-left" wire:click="openTransferForm">Susun mutasi</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Mutasi draf atau diajukan" :value="$stats['transfersPending']" icon="arrows-right-left" tone="primary" />
        <x-ui.stat label="Mutasi menunggu tanggal efektif" :value="$stats['transfersEstablished']" icon="calendar" tone="teal" />
        <x-ui.stat label="Akhir masa kerja diajukan" :value="$stats['endingsPending']" icon="user-minus" tone="sky" />
        <x-ui.stat label="Daftar periksa keluar berjalan" :value="$stats['endingsRunning']" icon="clipboard-document-check" tone="warning" hint="Ditetapkan, SKK belum terbit" />
    </div>

    @if ($canDecide && $stats['waiting'] > 0)
        <div class="mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-warning bg-warning-bg p-4 text-sm text-warning-text">
            <flux:icon.bell-alert class="size-5" />
            <span>{{ $stats['waiting'] }} mutasi atau akhir masa kerja menunggu penetapan Anda sebagai Pimpinan.</span>
        </div>
    @endif

    <div class="mb-4 inline-flex flex-wrap rounded-xl border border-line bg-white p-1" role="tablist" aria-label="Bagian mutasi dan akhir masa kerja">
        @foreach ($tabs as $key => $label)
            <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $tab === $key, 'text-ink-2 hover:bg-primary-50' => $tab !== $key])>{{ $label }}</button>
        @endforeach
    </div>

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
        @if ($tab === 'mutasi')
            @if ($transfers->isEmpty())
                <x-ui.empty-state image="kosong-data" title="Belum ada mutasi" description="Mutasi disusun Bagian SDM, mis. rotasi perawat dari IGD ke Poli Anak." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5">Nomor</th>
                                <th class="px-4 py-2.5">Pegawai</th>
                                <th class="px-4 py-2.5">Asal → tujuan</th>
                                <th class="px-4 py-2.5">Efektif</th>
                                <th class="px-4 py-2.5 text-right">Shift dilepas</th>
                                <th class="px-5 py-2.5">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($transfers as $transfer)
                                <tr wire:key="mpg-{{ $transfer->id }}" class="hover:bg-surface/60">
                                    <td class="px-5 py-3"><a href="{{ route('sim.hr.transfer', [$workspace, $transfer->id]) }}" wire:navigate class="font-mono text-xs font-semibold text-primary hover:text-primary-700">{{ $transfer->transfer_number }}</a><div class="mt-1"><x-ui.chip :tone="$transfer->kind->color()">{{ $transfer->kind->label() }}</x-ui.chip></div></td>
                                    <td class="px-4 py-3"><div class="font-medium text-ink">{{ $transfer->employee->name }}</div><div class="text-xs text-muted">{{ $transfer->employee->employee_number }} · {{ $transfer->employee->profession }}</div></td>
                                    <td class="px-4 py-3 text-ink-2">{{ $transfer->fromUnit?->name }} · {{ $transfer->from_position }}<br><span class="text-primary-700">→ {{ $transfer->toUnit?->name }} · {{ $transfer->to_position }}</span></td>
                                    <td class="whitespace-nowrap px-4 py-3 text-ink-2">{{ $transfer->effective_on->translatedFormat('d M Y') }}</td>
                                    <td class="px-4 py-3 text-right font-semibold text-ink">{{ $transfer->released_shifts }}</td>
                                    <td class="px-5 py-3"><x-ui.chip :tone="$transfer->status->color()" dot>{{ $transfer->status->label() }}</x-ui.chip></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @else
            @if ($endings->isEmpty())
                <x-ui.empty-state image="kosong-data" title="Belum ada akhir masa kerja" description="Pengunduran diri diajukan Pegawai; pensiun, kontrak berakhir, dan jenis lain diajukan Bagian SDM." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5">Nomor</th>
                                <th class="px-4 py-2.5">Pegawai</th>
                                <th class="px-4 py-2.5">Hari kerja terakhir</th>
                                <th class="px-4 py-2.5">Daftar periksa</th>
                                <th class="px-4 py-2.5 text-right">Shift dilepas</th>
                                <th class="px-5 py-2.5">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($endings as $ending)
                                @php $items = collect((array) $ending->checklist); @endphp
                                <tr wire:key="amk-{{ $ending->id }}" class="hover:bg-surface/60">
                                    <td class="px-5 py-3"><a href="{{ route('sim.hr.ending', [$workspace, $ending->id]) }}" wire:navigate class="font-mono text-xs font-semibold text-primary hover:text-primary-700">{{ $ending->ending_number }}</a><div class="mt-1"><x-ui.chip :tone="$ending->kind->color()">{{ $ending->kind->label() }}</x-ui.chip></div></td>
                                    <td class="px-4 py-3"><div class="font-medium text-ink">{{ $ending->employee->name }}</div><div class="text-xs text-muted">{{ $ending->employee->employee_number }} · {{ $ending->employee->profession }} · {{ $ending->employee->serviceUnit?->name }}</div></td>
                                    <td class="whitespace-nowrap px-4 py-3 text-ink-2">{{ $ending->last_working_day->translatedFormat('d M Y') }}<div class="text-xs text-muted">pemberitahuan {{ $ending->noticeDays() }} hari</div></td>
                                    <td class="px-4 py-3 text-ink-2">{{ $items->whereNotNull('done_at')->count() }}/{{ $items->count() }}{{ $ending->certificate_number ? ' · '.$ending->certificate_number : '' }}</td>
                                    <td class="px-4 py-3 text-right font-semibold text-ink">{{ $ending->released_shifts }}</td>
                                    <td class="px-5 py-3"><x-ui.chip :tone="$ending->status->color()" dot>{{ $ending->status->label() }}</x-ui.chip></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @endif
    </x-ui.card>

    @if ($canManage)
        <flux:modal name="transfer-form" class="w-full max-w-2xl">
            <form wire:submit="saveTransfer" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Susun mutasi</h2>
                    <p class="text-sm text-muted">Data asal (unit, jabatan, pusat biaya) dibekukan saat disusun. Tanggal efektif hari ini sampai 180 hari ke depan.</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <flux:select wire:model.live="transferEmployee" label="Pegawai">
                            <flux:select.option value="">Pilih pegawai</flux:select.option>
                            @foreach ($formEmployees as $option)
                                <flux:select.option value="{{ $option->id }}">{{ $option->employee_number }} · {{ $option->name }} ({{ $option->position ?? $option->profession }}, {{ $option->serviceUnit?->code }})</flux:select.option>
                            @endforeach
                        </flux:select>
                    </div>
                    <flux:select wire:model="transferKind" label="Jenis mutasi">
                        @foreach ($transferKinds as $option)
                            <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:input wire:model="transferEffectiveOn" type="date" label="Tanggal efektif" />
                    <flux:select wire:model="transferUnit" label="Unit tujuan">
                        <flux:select.option value="">Pilih unit</flux:select.option>
                        @foreach ($formUnits as $option)
                            <flux:select.option value="{{ $option->id }}">{{ $option->code }} · {{ $option->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:input wire:model="transferPosition" label="Jabatan tujuan" />
                    <div class="sm:col-span-2">
                        <flux:select wire:model="transferCostCenter" label="Pusat biaya tujuan (U-05B)" description="Kosongkan agar mengikuti pusat biaya aktif unit tujuan.">
                            <flux:select.option value="">Ikuti unit tujuan</flux:select.option>
                            @foreach ($formCostCenters as $option)
                                <flux:select.option value="{{ $option->id }}">{{ $option->label() }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    </div>
                    <div class="sm:col-span-2"><flux:textarea wire:model="transferReason" label="Alasan mutasi" rows="2" /></div>
                </div>
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Simpan draf</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif

    @if ($endingKinds !== [])
        <flux:modal name="ending-form" class="w-full max-w-xl">
            <form wire:submit="saveEnding" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">{{ $canManage ? 'Ajukan akhir masa kerja' : 'Ajukan pengunduran diri' }}</h2>
                    <p class="text-sm text-muted">Pegawai nonaktif mulai hari setelah hari kerja terakhir. Pengajuan ditetapkan atau ditolak Pimpinan.</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <flux:select wire:model="endingEmployee" label="{{ $canManage ? 'Pegawai' : 'Pegawai (fiktif) yang mengundurkan diri' }}">
                            <flux:select.option value="">Pilih pegawai</flux:select.option>
                            @foreach ($formEmployees as $option)
                                <flux:select.option value="{{ $option->id }}">{{ $option->employee_number }} · {{ $option->name }} ({{ $option->position ?? $option->profession }}, {{ $option->serviceUnit?->code }})</flux:select.option>
                            @endforeach
                        </flux:select>
                    </div>
                    <flux:select wire:model.live="endingKind" label="Jenis">
                        @foreach ($endingKinds as $option)
                            <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:input wire:model.live.debounce.500ms="endingLastDay" type="date" label="Hari kerja terakhir" />
                    <div class="sm:col-span-2"><flux:textarea wire:model="endingReason" label="Alasan" rows="2" /></div>
                </div>
                @if ($endingKind === 'resignation' && $noticeDays !== null && $noticeDays < $minimumNotice)
                    <div class="flex items-start gap-2 rounded-xl border border-warning bg-warning-bg p-3 text-sm text-warning-text">
                        <flux:icon.exclamation-triangle class="size-5 shrink-0" />
                        <span>Pemberitahuan {{ max($noticeDays, 0) }} hari, kurang dari {{ $minimumNotice }} hari. Pengajuan tetap bisa dikirim, tetapi dicatat sebagai pemberitahuan mendadak.</span>
                    </div>
                @endif
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Ajukan ke Pimpinan</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
