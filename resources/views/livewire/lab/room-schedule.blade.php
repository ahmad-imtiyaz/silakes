<div>
    <x-ui.page-header :title="$approver ? 'Jadwal Ruang' : 'Pemakaian Ruang'"
        :description="$approver
            ? 'Pemakaian ruang lab per minggu: sesi praktikum dan pemesanan ruang. Setujui atau tolak permintaan dari dosen. Ruang tidak bisa dipesan dua kali di jam yang sama, dan peserta tidak boleh melebihi kapasitas (±2,5 m² per orang).'
            : 'Lihat kapan ruang lab kosong, lalu ajukan pemakaian ruang di luar sesi praktikum (penelitian, pelatihan, pengabdian, atau praktikum tambahan). Laboran akan menyetujui permintaanmu.'">
        <x-slot:actions>
            <flux:button variant="primary" icon="plus" wire:click="openCreate">{{ $approver ? 'Pesan ruang' : 'Ajukan pemakaian ruang' }}</flux:button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($approver && $pending->isNotEmpty())
        <section class="mb-6 rounded-2xl border border-warning/40 bg-warning-bg/60 p-4" aria-labelledby="pending-title">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 id="pending-title" class="flex items-center gap-2 font-bold text-warning-text">
                    <flux:icon.inbox-arrow-down variant="mini" /> {{ $pending->count() }} permintaan menunggu persetujuan
                </h2>
                @if ($pending->count() > 3)
                    <button type="button" wire:click="setTab('daftar')" class="text-sm font-semibold text-primary hover:text-primary-700">Lihat semua</button>
                @endif
            </div>
            <ul class="mt-3 grid gap-2 lg:grid-cols-3">
                @foreach ($pending->take(3) as $booking)
                    <li wire:key="pend-{{ $booking->id }}" class="flex items-start justify-between gap-3 rounded-xl bg-white p-3 ring-1 ring-line">
                        <div class="min-w-0">
                            <p class="truncate font-semibold text-ink">{{ $booking->title }}</p>
                            <p class="text-xs text-muted">{{ $booking->room->name }} · {{ $booking->starts_at->translatedFormat('D, d M') }} {{ $booking->starts_at->format('H:i') }}–{{ $booking->ends_at->format('H:i') }}</p>
                            <p class="text-xs text-muted">{{ $booking->requester->name }} · {{ $booking->attendees }} orang</p>
                            @if (($overlaps[$booking->id] ?? 0) > 0)
                                <p class="mt-1 flex items-center gap-1 text-xs font-semibold text-warning-text"><flux:icon.exclamation-triangle variant="micro" /> Beririsan dengan {{ $overlaps[$booking->id] }} permintaan lain</p>
                            @endif
                        </div>
                        <flux:button size="sm" variant="primary" wire:click="showDetail({{ $booking->id }})">Periksa</flux:button>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex rounded-xl bg-white p-1 ring-1 ring-line" role="tablist" aria-label="Tampilan">
            <button type="button" role="tab" wire:click="setTab('minggu')" aria-selected="{{ $tab === 'minggu' ? 'true' : 'false' }}"
                @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition duration-150', 'bg-primary-50 text-primary-700' => $tab === 'minggu', 'text-muted hover:text-ink' => $tab !== 'minggu'])>Jadwal mingguan</button>
            <button type="button" role="tab" wire:click="setTab('daftar')" aria-selected="{{ $tab === 'daftar' ? 'true' : 'false' }}"
                @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition duration-150', 'bg-primary-50 text-primary-700' => $tab === 'daftar', 'text-muted hover:text-ink' => $tab !== 'daftar'])>
                {{ $approver ? 'Daftar pemesanan' : 'Pengajuan saya' }}
                @if (($approver ? $pending->count() : $myPendingCount) > 0)
                    <span class="ml-1 rounded-full bg-warning px-1.5 text-xs text-white">{{ $approver ? $pending->count() : $myPendingCount }}</span>
                @endif
            </button>
        </div>

        @if ($tab === 'minggu')
            <div class="flex flex-wrap items-center gap-2">
                <flux:button size="sm" variant="ghost" icon="chevron-left" wire:click="shiftWeek(-1)" aria-label="Minggu sebelumnya" />
                <span class="min-w-40 text-center text-sm font-bold text-ink">{{ $weekLabel }}</span>
                <flux:button size="sm" variant="ghost" icon="chevron-right" wire:click="shiftWeek(1)" aria-label="Minggu berikutnya" />
                <flux:button size="sm" variant="outline" wire:click="thisWeek">Minggu ini</flux:button>
                <input type="date" wire:model.live="week" aria-label="Lompat ke tanggal"
                    class="h-9 rounded-lg border border-line bg-white px-2 text-sm text-ink focus:outline-hidden focus:ring-2 focus:ring-primary-200">
                <select wire:model.live="roomFilter" aria-label="Saring ruang"
                    class="h-9 rounded-lg border border-line bg-white px-2 text-sm text-ink focus:outline-hidden focus:ring-2 focus:ring-primary-200">
                    <option value="">Semua ruang</option>
                    @foreach ($rooms as $room)
                        <option value="{{ $room->id }}">{{ $room->name }}</option>
                    @endforeach
                </select>
            </div>
        @elseif ($approver)
            <select wire:model.live="statusFilter" aria-label="Saring status"
                class="h-9 rounded-lg border border-line bg-white px-2 text-sm text-ink focus:outline-hidden focus:ring-2 focus:ring-primary-200">
                @foreach (\App\Livewire\Lab\RoomSchedule::STATUS_FILTERS as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        @endif
    </div>

    <div wire:loading.delay.class="opacity-60" wire:target="shiftWeek, thisWeek, week, roomFilter, setTab, statusFilter" class="transition-opacity">
        @if ($tab === 'minggu')
            <div class="mb-3 flex flex-wrap gap-4 text-xs text-muted" aria-label="Keterangan warna">
                <span class="flex items-center gap-1.5"><span class="size-3 rounded bg-primary-100 ring-1 ring-primary-200"></span> Sesi praktikum</span>
                <span class="flex items-center gap-1.5"><span class="size-3 rounded bg-success-bg ring-1 ring-success/30"></span> Pemesanan disetujui</span>
                <span class="flex items-center gap-1.5"><span class="size-3 rounded border border-dashed border-warning bg-warning-bg"></span> Menunggu persetujuan</span>
                <span class="flex items-center gap-1.5"><span class="size-3 rounded bg-danger-bg ring-2 ring-danger"></span> Bentrok</span>
            </div>

            <div class="card overflow-x-auto">
                <table class="w-full min-w-[980px] table-fixed border-collapse text-left text-sm">
                    <caption class="sr-only">Jadwal ruang minggu {{ $weekLabel }}</caption>
                    <thead>
                        <tr class="border-b border-line bg-surface">
                            <th scope="col" class="w-36 px-3 py-2.5 text-xs font-semibold uppercase tracking-wide text-muted">Ruang</th>
                            @foreach ($days as $day)
                                <th scope="col" @class(['px-2 py-2.5 text-center', 'bg-primary-50' => $day->isToday()])>
                                    <span @class(['block text-xs font-semibold uppercase tracking-wide', 'text-primary-700' => $day->isToday(), 'text-muted' => ! $day->isToday()])>{{ $day->translatedFormat('D') }}</span>
                                    <span @class(['block font-bold', 'text-primary-700' => $day->isToday(), 'text-ink' => ! $day->isToday()])>{{ $day->translatedFormat('d M') }}</span>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($shownRooms as $room)
                            <tr wire:key="row-{{ $room->id }}" class="align-top">
                                <th scope="row" class="px-3 py-3">
                                    <span class="block font-semibold leading-snug text-ink">{{ $room->name }}</span>
                                    <span class="text-xs font-normal text-muted">Kapasitas {{ $room->capacity }} orang</span>
                                </th>
                                @foreach ($days as $day)
                                    @php($events = $cells[$room->id][$day->toDateString()] ?? [])
                                    @php($open = $day->isToday() || $day->isFuture())
                                    <td @class(['group relative h-24 border-l border-line px-1.5 py-1.5', 'bg-primary-50/40' => $day->isToday()])>
                                        <div class="space-y-1.5">
                                            @foreach ($events as $event)
                                                @php($classes = match (true) {
                                                    $event['conflict'] => 'bg-danger-bg ring-2 ring-danger',
                                                    $event['kind'] === 'session' => 'bg-primary-100 ring-1 ring-primary-200',
                                                    $event['tone'] === 'warning' => 'border border-dashed border-warning bg-warning-bg',
                                                    default => 'bg-success-bg ring-1 ring-success/30',
                                                })
                                                @if ($event['kind'] === 'booking')
                                                    <button type="button" wire:key="ev-b{{ $event['id'] }}" wire:click="showDetail({{ $event['id'] }})"
                                                        class="{{ $classes }} block w-full rounded-lg px-2 py-1.5 text-left transition duration-150 hover:brightness-95 focus:outline-hidden focus:ring-2 focus:ring-primary-500"
                                                        title="{{ $event['title'] }} · {{ $event['who'] }}">
                                                @else
                                                    <div wire:key="ev-s{{ $event['id'] }}" class="{{ $classes }} rounded-lg px-2 py-1.5" title="{{ $event['subtitle'] }} · {{ $event['who'] }}">
                                                @endif
                                                    <span class="block text-[11px] font-bold text-ink-2">{{ $event['starts_at']->format('H:i') }}–{{ $event['ends_at']->format('H:i') }}</span>
                                                    <span class="block truncate text-xs font-semibold text-ink">{{ $event['title'] }}</span>
                                                    <span class="block truncate text-[11px] text-muted">{{ $event['kind'] === 'session' ? 'Sesi · '.$event['status'] : $event['subtitle'].' · '.$event['status'] }}</span>
                                                    @if ($event['conflict'])
                                                        <span class="mt-0.5 block text-[11px] font-bold text-danger-text">Bentrok</span>
                                                    @endif
                                                @if ($event['kind'] === 'booking')
                                                    </button>
                                                @else
                                                    </div>
                                                @endif
                                            @endforeach
                                        </div>
                                        @if ($open)
                                            <button type="button" wire:click="openCreate({{ $room->id }}, '{{ $day->toDateString() }}')"
                                                aria-label="{{ $approver ? 'Pesan' : 'Ajukan' }} {{ $room->name }} pada {{ $day->translatedFormat('d M Y') }}"
                                                class="mt-1.5 flex h-7 w-full items-center justify-center rounded-lg text-xs font-semibold text-primary opacity-0 ring-1 ring-dashed ring-primary-200 transition duration-150 hover:bg-primary-50 focus:opacity-100 group-hover:opacity-100">
                                                <flux:icon.plus variant="micro" />
                                            </button>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if (collect($cells)->flatten(1)->isEmpty())
                <p class="mt-3 text-center text-sm text-muted">Belum ada pemakaian ruang di minggu ini. Arahkan kursor ke kotak hari untuk {{ $approver ? 'memesan' : 'mengajukan pemakaian' }}.</p>
            @endif
        @else
            @if ($list->isEmpty())
                <x-ui.card>
                    <x-ui.empty-state image="kosong-jadwal"
                        :title="$approver ? 'Tidak ada pemesanan dengan status ini' : 'Belum ada pengajuan'"
                        :description="$approver ? 'Coba pilih status lain di kanan atas.' : 'Ajukan pemakaian ruang untuk kegiatan di luar sesi praktikum. Kamu bisa melihat jadwal kosong di tab Jadwal mingguan.'">
                        @unless ($approver)<flux:button variant="primary" icon="plus" wire:click="openCreate">Ajukan pemakaian ruang</flux:button>@endunless
                    </x-ui.empty-state>
                </x-ui.card>
            @else
                <div class="card overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-line bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-3">Kegiatan</th>
                                <th class="px-5 py-3">Ruang</th>
                                <th class="px-5 py-3">Waktu</th>
                                <th class="px-5 py-3 text-right">Peserta</th>
                                @if ($approver)<th class="px-5 py-3">Pemohon</th>@endif
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3"><span class="sr-only">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($list as $booking)
                                <tr wire:key="bk-{{ $booking->id }}">
                                    <td class="px-5 py-3">
                                        <span class="block font-semibold text-ink">{{ $booking->title }}</span>
                                        <span class="text-xs text-muted">{{ $booking->purpose->label() }}</span>
                                    </td>
                                    <td class="px-5 py-3 text-ink-2">{{ $booking->room->name }}</td>
                                    <td class="px-5 py-3 text-ink-2">{{ $booking->starts_at->translatedFormat('D, d M Y') }}<br><span class="text-xs text-muted">{{ $booking->starts_at->format('H:i') }}–{{ $booking->ends_at->format('H:i') }}</span></td>
                                    <td class="px-5 py-3 text-right text-ink">{{ $booking->attendees }}</td>
                                    @if ($approver)<td class="px-5 py-3 text-ink-2">{{ $booking->requester->name }}</td>@endif
                                    <td class="px-5 py-3">
                                        <x-ui.chip :tone="$booking->status->color()" dot>{{ $booking->status->label() }}</x-ui.chip>
                                        @if ($booking->decision_note)
                                            <p class="mt-1 max-w-56 text-xs text-danger-text">{{ $booking->decision_note }}</p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 text-right"><flux:button size="sm" variant="ghost" icon="eye" wire:click="showDetail({{ $booking->id }})">Detail</flux:button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $list->links() }}</div>
            @endif
        @endif
    </div>

    {{-- Form pemesanan --}}
    <flux:modal name="booking-form" class="w-full max-w-xl">
        <form wire:submit="save" class="space-y-4">
            <div>
                <flux:heading size="lg">{{ $approver ? 'Pesan ruang' : 'Ajukan pemakaian ruang' }}</flux:heading>
                <flux:text class="mt-1">{{ $approver ? 'Pemesanan oleh laboran/Kepala Lab langsung disetujui.' : 'Permintaan akan menunggu persetujuan laboran. Untuk sesi praktikum biasa, jadwalkan dari menu Skenario.' }}</flux:text>
            </div>
            <flux:input wire:model="title" label="Nama kegiatan" placeholder="mis. Pelatihan aplikasi SIMRS untuk asisten lab" required maxlength="150" />
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:select wire:model="purpose" label="Tujuan">
                    @foreach ($purposes as $option)
                        <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="roomId" label="Ruang" placeholder="Pilih ruang">
                    @foreach ($rooms as $room)
                        <flux:select.option value="{{ $room->id }}">{{ $room->name }} · {{ $room->capacity }} orang</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <flux:error name="roomId" />
            <div class="grid gap-4 sm:grid-cols-3">
                <flux:input type="date" wire:model="date" label="Tanggal" :min="now()->toDateString()" required />
                <flux:input type="time" wire:model="startTime" label="Jam mulai" required />
                <flux:input type="time" wire:model="endTime" label="Jam selesai" required />
            </div>
            <div class="grid gap-4 sm:grid-cols-[160px_minmax(0,1fr)] sm:items-start">
                <flux:input type="number" wire:model="attendees" label="Jumlah peserta" min="1" max="500" required />
                @php($chosen = $rooms->firstWhere('id', (int) $roomId))
                <p class="text-sm text-muted sm:pt-7">
                    @if ($chosen)
                        {{ $chosen->name }} muat paling banyak <strong class="text-ink">{{ $chosen->capacity }} orang</strong> (±2,5 m² per orang).
                    @else
                        Pilih ruang untuk melihat kapasitasnya.
                    @endif
                </p>
            </div>
            <flux:textarea wire:model="notes" label="Catatan (opsional)" rows="2" placeholder="mis. butuh proyektor dan 10 laptop" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">{{ $approver ? 'Pesan' : 'Kirim permintaan' }}</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Detail pemesanan --}}
    <flux:modal name="booking-detail" class="w-full max-w-lg">
        @if ($detail)
            <div class="space-y-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.chip :tone="$detail->status->color()" dot>{{ $detail->status->label() }}</x-ui.chip>
                        <x-ui.chip tone="gray">{{ $detail->purpose->label() }}</x-ui.chip>
                    </div>
                    <flux:heading size="lg" class="mt-2">{{ $detail->title }}</flux:heading>
                </div>
                <dl class="grid grid-cols-[120px_minmax(0,1fr)] gap-x-3 gap-y-2 text-sm">
                    <dt class="text-muted">Ruang</dt><dd class="font-medium text-ink">{{ $detail->room->name }} <span class="text-muted">(kapasitas {{ $detail->room->capacity }})</span></dd>
                    <dt class="text-muted">Waktu</dt><dd class="font-medium text-ink">{{ $detail->starts_at->translatedFormat('l, d M Y') }}, {{ $detail->starts_at->format('H:i') }}–{{ $detail->ends_at->format('H:i') }}</dd>
                    <dt class="text-muted">Peserta</dt><dd class="font-medium text-ink">{{ $detail->attendees }} orang</dd>
                    <dt class="text-muted">Pemohon</dt><dd class="font-medium text-ink">{{ $detail->requester->name }}</dd>
                    @if ($detail->notes)
                        <dt class="text-muted">Catatan</dt><dd class="text-ink-2">{{ $detail->notes }}</dd>
                    @endif
                    @if ($detail->decided_at)
                        <dt class="text-muted">Diputuskan</dt><dd class="text-ink-2">{{ $detail->approver?->name }} · {{ $detail->decided_at->translatedFormat('d M Y H:i') }}</dd>
                    @endif
                    @if ($detail->decision_note)
                        <dt class="text-muted">Alasan ditolak</dt><dd class="text-danger-text">{{ $detail->decision_note }}</dd>
                    @endif
                </dl>

                @if ($approver && $detail->status === \App\Enums\BookingStatus::Pending && $detail->starts_at->isFuture())
                    @if (($overlaps[$detail->id] ?? 0) > 0)
                        <p class="rounded-xl bg-warning-bg px-3 py-2 text-sm text-warning-text">Beririsan dengan {{ $overlaps[$detail->id] }} permintaan lain di ruang yang sama. Setelah satu disetujui, yang lain otomatis tidak bisa disetujui.</p>
                    @endif
                    <div class="rounded-xl bg-surface p-4">
                        <flux:button variant="primary" icon="check" class="w-full" wire:click="approve({{ $detail->id }})">Setujui</flux:button>
                        <div class="mt-4 border-t border-line pt-4">
                            <flux:textarea wire:model="reason" label="Atau tolak dengan alasan" rows="2" placeholder="mis. Ruang dipakai persiapan ujian. Silakan pilih hari Kamis." />
                            <flux:button variant="danger" size="sm" class="mt-2" wire:click="reject">Tolak permintaan</flux:button>
                        </div>
                    </div>
                @endif

                <div class="flex items-center justify-between gap-2">
                    @can('cancel', $detail)
                        <flux:button variant="ghost" icon="x-circle" wire:click="cancel({{ $detail->id }})" wire:confirm="Batalkan pemakaian ruang ini?">Batalkan pemesanan</flux:button>
                    @else
                        <span></span>
                    @endcan
                    <flux:modal.close><flux:button>Tutup</flux:button></flux:modal.close>
                </div>
            </div>
        @endif
    </flux:modal>
</div>
