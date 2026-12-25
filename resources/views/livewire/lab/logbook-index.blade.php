@php($printRoute = ['lab' => 'lab.logbook.print', 'admin' => 'admin.logbook.print', 'lecturer' => 'lecturer.logbook.print'][$scope])
<div>
    <x-ui.page-header :title="$scope === 'lecturer' ? 'Logbook Sesi Saya' : 'Logbook Lab'"
        :description="$scope === 'lecturer'
            ? 'Catatan pemakaian lab untuk sesi praktikum yang Anda ampu (Lampiran 3). Dibuat otomatis saat sesi ditutup dan diparaf laboran.'
            : 'Catatan pemakaian lab sesuai Lampiran 3: tanggal/jam, kegiatan, dosen/PIC, jumlah mahasiswa, ruang, alat, kondisi awal/akhir, dan paraf. Sesi praktikum tercatat otomatis saat ditutup.'">
        <x-slot:actions>
            <flux:button variant="outline" icon="printer" :href="route($printRoute, ['bulan' => $month])" target="_blank">Cetak</flux:button>
            @if ($canManage)
                <flux:button variant="primary" icon="plus" wire:click="openForm">Tambah isian</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @if ($scope === 'admin')
        <div class="mb-5 flex items-center gap-3 rounded-2xl bg-primary-50 px-4 py-3 text-sm text-primary-700">
            <flux:icon.eye variant="mini" /> <span><strong>Mode lihat.</strong> Logbook dikelola dan diparaf laboran.</span>
        </div>
    @endif

    <div class="mb-5 flex flex-wrap items-center gap-3">
        <div class="flex items-center gap-1 rounded-xl border border-line bg-white p-1">
            <button type="button" wire:click="shiftMonth(-1)" class="grid size-8 place-items-center rounded-lg text-ink-2 hover:bg-surface" aria-label="Bulan sebelumnya"><flux:icon.chevron-left variant="mini" /></button>
            <span class="min-w-32 text-center text-sm font-semibold text-ink">{{ $monthLabel }}</span>
            <button type="button" wire:click="shiftMonth(1)" class="grid size-8 place-items-center rounded-lg text-ink-2 hover:bg-surface" aria-label="Bulan berikutnya"><flux:icon.chevron-right variant="mini" /></button>
        </div>
        <div class="w-full sm:w-64"><flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari kegiatan atau dosen" aria-label="Cari logbook" /></div>
        <span class="ml-auto text-sm text-muted">{{ $totals['entries'] }} kegiatan · {{ $totals['students'] }} peserta{{ $canManage && $totals['unsigned'] > 0 ? ' · '.$totals['unsigned'].' belum diparaf' : '' }}</span>
    </div>

    <div wire:loading.delay.class="opacity-60" wire:target="shiftMonth, month, search, gotoPage, nextPage, previousPage" class="transition-opacity">
        @if ($entries->isEmpty())
            <x-ui.card><x-ui.empty-state image="kosong-jadwal" title="Belum ada isian logbook bulan ini" description="Logbook sesi praktikum dibuat otomatis saat dosen menutup sesi. Pemakaian lab lain bisa ditambahkan manual oleh laboran." /></x-ui.card>
        @else
            <div class="card overflow-x-auto">
                <table class="w-full min-w-[900px] text-left text-sm">
                    <thead class="border-b border-line bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-4 py-3">Tanggal/jam</th>
                            <th class="px-4 py-3">Kegiatan</th>
                            <th class="px-4 py-3">Dosen/PIC</th>
                            <th class="px-4 py-3 text-right">Mhs</th>
                            <th class="px-4 py-3">Alat</th>
                            <th class="px-4 py-3">Kondisi awal / akhir</th>
                            <th class="px-4 py-3">Paraf</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line align-top">
                        @foreach ($entries as $entry)
                            <tr wire:key="lb-{{ $entry->id }}">
                                <td class="whitespace-nowrap px-4 py-3 text-ink-2">{{ $entry->started_at->translatedFormat('d M Y') }}<span class="block text-xs text-muted">{{ $entry->started_at->format('H:i') }}{{ $entry->ended_at ? '–'.$entry->ended_at->format('H:i') : '' }}</span></td>
                                <td class="min-w-52 px-4 py-3">
                                    <span class="text-ink">{{ $entry->activity }}</span>
                                    <span class="mt-0.5 flex items-center gap-1 text-xs text-ink-2"><flux:icon.map-pin variant="micro" class="shrink-0 text-muted" /> {{ $entry->room?->name ?? 'Ruang belum diisi' }}</span>
                                    <span class="mt-0.5 block text-xs text-muted">{{ $entry->practicum_session_id ? 'Otomatis dari sesi' : ($entry->booking_id ? 'Dari pemesanan ruang' : 'Isian manual') }}</span>
                                </td>
                                <td class="px-4 py-3 text-ink-2">{{ $entry->pic?->name ?? '–' }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-ink">{{ $entry->student_count }}</td>
                                <td class="max-w-40 px-4 py-3 text-xs text-ink-2">{{ $entry->equipment_used ?? '–' }}</td>
                                <td class="max-w-56 px-4 py-3 text-xs">
                                    <span class="block text-ink-2"><span class="font-semibold text-muted">Awal:</span> {{ $entry->condition_start ?? '–' }}</span>
                                    <span class="mt-1 block text-ink-2"><span class="font-semibold text-muted">Akhir:</span> {{ $entry->condition_end ?? '–' }}</span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    @if ($entry->isSigned())
                                        <span class="inline-flex items-center gap-1 text-xs font-semibold text-success-text"><flux:icon.check-badge variant="micro" /> {{ $entry->signer->name }}</span>
                                        <span class="block text-xs text-muted">{{ $entry->signed_at?->translatedFormat('d M H:i') }}</span>
                                    @elseif ($canManage)
                                        <div class="flex items-center gap-1">
                                            <flux:button size="sm" variant="primary" wire:click="sign({{ $entry->id }})" wire:confirm="Paraf isian ini? Setelah diparaf, isian tidak bisa diubah.">Paraf</flux:button>
                                            <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="openForm({{ $entry->id }})" aria-label="Ubah isian" />
                                        </div>
                                    @else
                                        <span class="text-xs text-muted">Belum diparaf</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $entries->links() }}</div>
        @endif
    </div>

    @if ($canManage)
        <flux:modal name="logbook-form" class="w-full max-w-2xl">
            <form wire:submit="save" class="space-y-4">
                <div>
                    <flux:heading size="lg">{{ $entryId ? 'Ubah isian logbook' : 'Tambah isian logbook' }}</flux:heading>
                    <flux:text class="mt-1">{{ $entryFromSession ? 'Isian dari sesi praktikum: jadwal, kegiatan, dan jumlah mahasiswa mengikuti sesi. Lengkapi ruang, alat, dan kondisi bila perlu.' : 'Untuk pemakaian lab di luar sesi praktikum, mis. penelitian, pelatihan, atau pengabdian.' }}</flux:text>
                </div>
                @unless ($entryFromSession)
                    <flux:select wire:model.live="bookingId" label="Dari pemesanan ruang (opsional)">
                        <flux:select.option value="">Tanpa pemesanan</flux:select.option>
                        @foreach ($bookings as $booking)
                            <flux:select.option value="{{ $booking->id }}">{{ $booking->starts_at->translatedFormat('d M H:i') }} · {{ $booking->title ?? $booking->purpose->label() }} ({{ $booking->room->name }})</flux:select.option>
                        @endforeach
                    </flux:select>
                    <div class="grid gap-4 sm:grid-cols-3">
                        <flux:input type="date" wire:model="date" label="Tanggal" :max="today()->toDateString()" required />
                        <flux:input type="time" wire:model="startTime" label="Jam mulai" required />
                        <flux:input type="time" wire:model="endTime" label="Jam selesai" required />
                    </div>
                    <flux:input wire:model="activity" label="Kegiatan" placeholder="mis. Pelatihan aplikasi SIMRS untuk asisten lab" required maxlength="255" />
                    <div class="grid gap-4 sm:grid-cols-3">
                        <flux:select wire:model="roomId" label="Ruang" placeholder="Pilih ruang">
                            @foreach ($rooms as $room)
                                <flux:select.option value="{{ $room->id }}">{{ $room->name }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:select wire:model="picId" label="Dosen/PIC" placeholder="Pilih">
                            <flux:select.option value="">Belum ditentukan</flux:select.option>
                            @foreach ($pics as $pic)
                                <flux:select.option value="{{ $pic->id }}">{{ $pic->name }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:input type="number" wire:model="studentCount" label="Jumlah peserta" min="0" max="500" required />
                    </div>
                @else
                    <flux:select wire:model="roomId" label="Ruang" placeholder="Pilih ruang">
                        @foreach ($rooms as $room)
                            <flux:select.option value="{{ $room->id }}">{{ $room->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                @endunless
                <flux:textarea wire:model="equipmentUsed" label="Alat yang dipakai" rows="2" placeholder="mis. Komputer ×10, LCD proyektor ×1" />
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:textarea wire:model="conditionStart" label="Kondisi awal" rows="2" placeholder="mis. Baik, semua komputer menyala" />
                    <flux:textarea wire:model="conditionEnd" label="Kondisi akhir" rows="2" placeholder="mis. Baik, ruang dirapikan" />
                </div>
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Simpan</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
