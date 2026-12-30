@php
    $selectClass = 'h-10 w-full rounded-lg border border-line bg-white px-3 text-sm text-ink focus:outline-hidden focus:ring-2 focus:ring-primary-200';
    $itemGroups = $items->groupBy(fn ($item) => $item->unit?->code ?? 'Tanpa unit');
@endphp
<div>
    <x-ui.page-header title="Pemeliharaan"
        description="Rencana pemeliharaan berkala dan log pelaksanaannya (Panduan Bab 7.2): pemeriksaan inventaris tiap semester, pemeliharaan komputer/jaringan minimal 2× setahun, evaluasi kebutuhan penggantian tiap tahun anggaran.">
        @unless ($readOnly)
            <x-slot:actions>
                <flux:button variant="outline" icon="pencil-square" wire:click="openRecordForm">Catat pemeliharaan</flux:button>
                <flux:button variant="primary" icon="plus" wire:click="openPlanForm">Tambah rencana</flux:button>
            </x-slot:actions>
        @endunless
    </x-ui.page-header>

    @if ($readOnly)
        <div class="mb-5 flex items-center gap-3 rounded-2xl bg-primary-50 px-4 py-3 text-sm text-primary-700">
            <flux:icon.eye variant="mini" /> <span><strong>Mode lihat.</strong> Pemeliharaan dikelola laboran.</span>
        </div>
    @endif

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Lewat jatuh tempo" :value="$stats['overdue']" icon="exclamation-circle" tone="danger" />
        <x-ui.stat label="Jatuh tempo ≤ 14 hari" :value="$stats['soon']" icon="clock" tone="warning" />
        <x-ui.stat label="Terlaksana bulan ini" :value="$stats['month']" icon="check-badge" tone="teal" />
        <x-ui.stat label="Perbaikan bulan ini" :value="$stats['repairs']" icon="wrench-screwdriver" tone="sky" />
    </div>

    <div class="mb-4 flex flex-wrap items-center gap-3">
        <div class="inline-flex rounded-xl border border-line bg-white p-1" role="tablist">
            @foreach (['rencana' => 'Rencana berkala', 'riwayat' => 'Log pemeliharaan'] as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="setTab('{{ $key }}')"
                    @class(['rounded-lg px-4 py-2 text-sm font-semibold transition duration-150', 'bg-primary-50 text-primary-700' => $tab === $key, 'text-ink-2 hover:text-ink' => $tab !== $key])>{{ $label }}</button>
            @endforeach
        </div>
        @if ($tab === 'riwayat')
            <select wire:model.live="kindFilter" aria-label="Saring jenis" class="h-10 rounded-lg border border-line bg-white px-3 text-sm text-ink">
                <option value="">Semua jenis</option>
                @foreach (\App\Enums\MaintenanceKind::cases() as $kind)
                    <option value="{{ $kind->value }}">{{ $kind->label() }}</option>
                @endforeach
            </select>
        @endif
    </div>

    <div wire:loading.delay.class="opacity-60" wire:target="setTab, kindFilter, gotoPage, nextPage, previousPage" class="transition-opacity">
        @if ($tab === 'rencana')
            @if ($plans->isEmpty())
                <x-ui.card>
                    <x-ui.empty-state image="kosong-alat" title="Belum ada rencana pemeliharaan" description="Buat rencana berkala, mis. pemeliharaan komputer tiap semester. Sistem akan mengingatkan saat jatuh tempo.">
                        @unless ($readOnly)<flux:button variant="primary" icon="plus" wire:click="openPlanForm">Tambah rencana</flux:button>@endunless
                    </x-ui.empty-state>
                </x-ui.card>
            @else
                <div class="card overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-line bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-3">Kegiatan</th>
                                <th class="px-5 py-3">Frekuensi</th>
                                <th class="px-5 py-3">Terakhir</th>
                                <th class="px-5 py-3">Berikutnya</th>
                                <th class="px-5 py-3">PJ</th>
                                <th class="px-5 py-3"><span class="sr-only">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($plans as $plan)
                                @php($state = $plan->dueState())
                                <tr wire:key="mp-{{ $plan->id }}" @class(['hover:bg-surface/60', 'opacity-60' => ! $plan->is_active])>
                                    <td class="px-5 py-3">
                                        <span class="font-semibold text-ink">{{ $plan->title }}</span>
                                        <span class="block text-xs text-muted">{{ $plan->item ? $plan->item->code.' · '.$plan->item->name : 'Seluruh lab' }}</span>
                                    </td>
                                    <td class="px-5 py-3 text-ink-2">{{ $plan->frequency->label() }}</td>
                                    <td class="whitespace-nowrap px-5 py-3 text-ink-2">{{ $plan->logs_max_performed_on ? \Illuminate\Support\Carbon::parse($plan->logs_max_performed_on)->translatedFormat('d M Y') : 'Belum pernah' }}</td>
                                    <td class="whitespace-nowrap px-5 py-3">
                                        <span class="block text-ink">{{ $plan->next_due_on->translatedFormat('d M Y') }}</span>
                                        @if (! $plan->is_active)
                                            <x-ui.chip tone="gray">Nonaktif</x-ui.chip>
                                        @elseif ($state === 'overdue')
                                            <x-ui.chip tone="danger" dot>Terlambat {{ (int) $plan->next_due_on->diffInDays(today()) }} hari</x-ui.chip>
                                        @elseif ($state === 'soon')
                                            <x-ui.chip tone="warning" dot>{{ $plan->next_due_on->isToday() ? 'Hari ini' : (int) today()->diffInDays($plan->next_due_on).' hari lagi' }}</x-ui.chip>
                                        @else
                                            <x-ui.chip tone="success" dot>Terjadwal</x-ui.chip>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 text-ink-2">{{ $plan->pic?->name ?? '–' }}</td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right">
                                        @unless ($readOnly)
                                            @if ($plan->is_active)
                                                <flux:button size="sm" variant="primary" icon="check" wire:click="openRecordForm({{ $plan->id }})">Catat</flux:button>
                                            @endif
                                            <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="openPlanForm({{ $plan->id }})" aria-label="Ubah rencana {{ $plan->title }}" />
                                        @endunless
                                        @if ($canPlanActions && $plan->is_active && $state === 'overdue')
                                            @if ($rtl = $planActions->get($plan->id))
                                                <a href="{{ route('admin.quality.actions', ['cari' => $rtl->number]) }}" wire:navigate class="text-xs font-semibold text-primary-700 hover:underline">{{ $rtl->number }} · {{ $rtl->status->label() }}</a>
                                            @else
                                                <flux:button size="sm" icon="plus" wire:click="actionForMaintenance({{ $plan->id }})">Buat RTL</flux:button>
                                            @endif
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @else
            @if ($logs->isEmpty())
                <x-ui.card><x-ui.empty-state image="kosong-alat" title="Belum ada log pemeliharaan" description="Setiap pemeliharaan berkala dan perbaikan dari laporan kerusakan tercatat di sini sebagai bukti (Panduan Bab 7.2)." /></x-ui.card>
            @else
                <div class="card overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-line bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-3">Tanggal</th>
                                <th class="px-5 py-3">Kegiatan</th>
                                <th class="px-5 py-3">Jenis</th>
                                <th class="px-5 py-3">Pelaksana</th>
                                <th class="px-5 py-3">Kondisi sesudah</th>
                                <th class="px-5 py-3 text-right">Biaya</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($logs as $log)
                                <tr wire:key="ml-{{ $log->id }}">
                                    <td class="whitespace-nowrap px-5 py-3 text-ink-2">{{ $log->performed_on->translatedFormat('d M Y') }}</td>
                                    <td class="px-5 py-3">
                                        <span class="font-semibold text-ink">{{ $log->title }}</span>
                                        <span class="block text-xs text-muted">{{ $log->item ? $log->item->code.' · '.$log->item->name : 'Seluruh lab' }}</span>
                                        @if ($log->description)<span class="mt-0.5 block max-w-md text-xs text-ink-2">{{ $log->description }}</span>@endif
                                    </td>
                                    <td class="px-5 py-3"><x-ui.chip :tone="$log->kind->color()">{{ $log->kind->label() }}</x-ui.chip></td>
                                    <td class="px-5 py-3 text-ink-2">{{ $log->performer ?? $log->recorder->name }}<span class="block text-xs text-muted">dicatat {{ $log->recorder->name }}</span></td>
                                    <td class="px-5 py-3">@if ($log->condition_after)<x-ui.chip :tone="$log->condition_after->color()" dot>{{ $log->condition_after->label() }}</x-ui.chip>@else<span class="text-xs text-muted">–</span>@endif</td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right text-ink-2">{{ $log->cost !== null ? 'Rp'.number_format($log->cost, 0, ',', '.') : '–' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $logs->links() }}</div>
            @endif
        @endif
    </div>

    @unless ($readOnly)
        <flux:modal name="plan-form" class="w-full max-w-xl">
            <form wire:submit="savePlan" class="space-y-4">
                <flux:heading size="lg">{{ $planId ? 'Ubah rencana pemeliharaan' : 'Tambah rencana pemeliharaan' }}</flux:heading>
                <flux:input wire:model="planTitle" label="Kegiatan" placeholder="mis. Pemeliharaan perangkat komputer & jaringan" required maxlength="150" />
                <div>
                    <flux:label for="plan-item">Alat</flux:label>
                    <select id="plan-item" wire:model="planItemId" class="mt-2 {{ $selectClass }}">
                        <option value="">Seluruh lab (mis. pemeriksaan inventaris)</option>
                        @foreach ($itemGroups as $group => $groupItems)
                            <optgroup label="{{ $group }}">
                                @foreach ($groupItems as $item)
                                    <option value="{{ $item->id }}">{{ $item->code }} · {{ $item->name }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    <flux:error name="planItemId" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:select wire:model="planFrequency" label="Frekuensi">
                        @foreach ($frequencies as $frequency)
                            <flux:select.option value="{{ $frequency->value }}">{{ $frequency->label() }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:input type="date" wire:model="planNextDueOn" label="Jadwal berikutnya" required />
                </div>
                <flux:select wire:model="planPicId" label="Penanggung jawab">
                    <flux:select.option value="">Belum ditentukan</flux:select.option>
                    @foreach ($pics as $pic)
                        <flux:select.option value="{{ $pic->id }}">{{ $pic->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:textarea wire:model="planDescription" label="Langkah / catatan (opsional)" rows="2" placeholder="mis. Bersihkan debu, cek antivirus & pembaruan, uji jaringan." />
                <flux:checkbox wire:model="planActive" label="Aktif (tampil di pengingat jatuh tempo)" />
                <div class="flex items-center justify-between gap-2">
                    <div>
                        @if ($planId)
                            <flux:button variant="ghost" icon="trash" wire:click="deletePlan" wire:confirm="Hapus rencana ini? Log pelaksanaannya tetap tersimpan.">Hapus</flux:button>
                        @endif
                    </div>
                    <div class="flex gap-2">
                        <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                        <flux:button type="submit" variant="primary">Simpan</flux:button>
                    </div>
                </div>
            </form>
        </flux:modal>

        <flux:modal name="record-form" class="w-full max-w-xl">
            <form wire:submit="saveRecord" class="space-y-4">
                <div>
                    <flux:heading size="lg">Catat pemeliharaan</flux:heading>
                    @if ($recordPlan)
                        <flux:text class="mt-1">{{ $recordPlan->title }} · {{ $recordPlan->item ? $recordPlan->item->code.' '.$recordPlan->item->name : 'Seluruh lab' }}. Jadwal berikutnya otomatis dimajukan {{ \Illuminate\Support\Str::lower($recordPlan->frequency->label()) }}.</flux:text>
                    @else
                        <flux:text class="mt-1">Pemeliharaan di luar rencana, mis. perbaikan langsung tanpa laporan kerusakan.</flux:text>
                    @endif
                </div>
                @unless ($recordPlan)
                    <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_210px]">
                        <flux:input wire:model="recordTitle" label="Kegiatan" placeholder="mis. Ganti toner printer" required maxlength="150" />
                        <flux:select wire:model="recordKind" label="Jenis">
                            @foreach (\App\Enums\MaintenanceKind::cases() as $kind)
                                <flux:select.option value="{{ $kind->value }}">{{ $kind->label() }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    </div>
                    <div>
                        <flux:label for="record-item">Alat (opsional)</flux:label>
                        <select id="record-item" wire:model.live="recordItemId" class="mt-2 {{ $selectClass }}">
                            <option value="">Seluruh lab</option>
                            @foreach ($itemGroups as $group => $groupItems)
                                <optgroup label="{{ $group }}">
                                    @foreach ($groupItems as $item)
                                        <option value="{{ $item->id }}">{{ $item->code }} · {{ $item->name }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        <flux:error name="recordItemId" />
                    </div>
                @endunless
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input type="date" wire:model="recordPerformedOn" label="Tanggal pelaksanaan" :max="today()->toDateString()" required />
                    <flux:input wire:model="recordPerformer" label="Pelaksana (opsional)" placeholder="{{ auth()->user()->name }}" maxlength="150" />
                </div>
                <flux:textarea wire:model="recordDescription" label="Hasil / catatan (opsional)" rows="2" placeholder="mis. 20 komputer dibersihkan, 1 keyboard perlu diganti." />
                <div class="grid gap-4 sm:grid-cols-2">
                    @if ($recordPlan?->item || (! $recordPlan && $recordItemId !== ''))
                        <flux:select wire:model="recordConditionAfter" label="Kondisi alat sesudahnya">
                            <flux:select.option value="">Tidak berubah</flux:select.option>
                            @foreach ($conditions as $condition)
                                <flux:select.option value="{{ $condition->value }}">{{ $condition->label() }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    @endif
                    <flux:input wire:model="recordCost" label="Biaya (opsional)" placeholder="mis. 250000" inputmode="numeric" />
                </div>
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Simpan catatan</flux:button>
                </div>
            </form>
        </flux:modal>
    @endunless
    @if ($canPlanActions)
        @include('livewire.lab.quality._action-modal')
    @endif
</div>
