<div>
    <x-ui.page-header title="Stok Opname" description="Hitung fisik barang per lokasi dan bandingkan dengan saldo sistem. Setiap selisih wajib diberi alasan; saldo baru dikoreksi setelah Pemberi Persetujuan menyetujui.">
        <x-slot:actions>
            @if ($canStart)
                <flux:button variant="primary" icon="plus" wire:click="openStart">Mulai opname</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-3 sm:grid-cols-4">
        @foreach ([['Mulai', 'saldo sistem dibekukan', 'play'], ['Hitung fisik', 'isi jumlah & alasan selisih', 'clipboard-document-check'], ['Disetujui / ditolak', 'Pemberi Persetujuan', 'check-badge'], ['Koreksi stok', 'baris koreksi di kartu stok', 'arrows-right-left']] as $i => [$step, $who, $icon])
            <div class="flex items-center gap-3 rounded-2xl border border-line bg-white p-3">
                <div class="grid size-10 shrink-0 place-items-center rounded-xl bg-primary-50 text-primary"><flux:icon :icon="$icon" class="size-5" /></div>
                <div class="min-w-0">
                    <div class="text-sm font-semibold text-ink">{{ $i + 1 }}. {{ $step }}</div>
                    <div class="text-xs text-muted">{{ $who }}</div>
                </div>
            </div>
        @endforeach
    </div>

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div class="flex flex-wrap items-end gap-3 border-b border-line p-4">
            <div class="w-48">
                <flux:select wire:model.live="location" aria-label="Lokasi">
                    <flux:select.option value="">Semua lokasi</flux:select.option>
                    @foreach ($locations as $option)
                        <flux:select.option value="{{ $option->code }}">{{ $option->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <div class="w-48">
                <flux:select wire:model.live="status" aria-label="Status opname">
                    <flux:select.option value="">Semua status</flux:select.option>
                    @foreach ($statuses as $option)
                        <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
        </div>
        <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
        @if ($opnames->isEmpty())
            <x-ui.empty-state title="Belum ada stok opname" description="Petugas gudang (atau unit pemakai untuk lokasinya) memulai opname. Saldo sistem setiap bets dibekukan sebagai pembanding hitungan fisik." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-5 py-2.5">No. opname</th>
                            <th class="px-5 py-2.5">Lokasi</th>
                            <th class="px-5 py-2.5">Dimulai</th>
                            <th class="px-5 py-2.5 text-right">Bets dihitung</th>
                            <th class="px-5 py-2.5 text-right">Selisih</th>
                            <th class="px-5 py-2.5">Status</th>
                            <th class="px-5 py-2.5"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($opnames as $opname)
                            @php($counted = $opname->lines->whereNotNull('physical_quantity'))
                            <tr wire:key="opname-{{ $opname->id }}">
                                <td class="px-5 py-3 font-mono font-semibold text-primary-800">{{ $opname->opname_number }}</td>
                                <td class="px-5 py-3 text-ink">{{ $opname->location->name }}</td>
                                <td class="px-5 py-3 whitespace-nowrap text-ink-2">{{ $opname->started_at->translatedFormat('d M Y H:i') }}<div class="text-xs text-muted">{{ $opname->counter?->name ?? '–' }}</div></td>
                                <td class="px-5 py-3 text-right tabular-nums text-ink-2">{{ $counted->count() }} / {{ $opname->lines->count() }}</td>
                                <td class="px-5 py-3 text-right tabular-nums {{ $counted->filter(fn ($line) => $line->difference() !== 0)->isNotEmpty() ? 'font-semibold text-warning-text' : 'text-ink-2' }}">{{ $counted->filter(fn ($line) => $line->difference() !== 0)->count() }} bets</td>
                                <td class="px-5 py-3"><x-ui.chip :tone="$opname->status->color()" dot>{{ $opname->status->label() }}</x-ui.chip></td>
                                <td class="px-5 py-3 text-right">
                                    <flux:button size="sm" variant="ghost" icon-trailing="chevron-right" :href="route('sim.logistics.opname', [$workspace, $opname->id])" wire:navigate>Buka</flux:button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-line px-5 py-3">{{ $opnames->links() }}</div>
        @endif
    </x-ui.card>

    @if ($canStart)
        <flux:modal name="start-opname" class="w-full max-w-md">
            <form wire:submit="start" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Mulai stok opname</h2>
                    <p class="text-sm text-muted">Saldo sistem semua bets bersaldo di lokasi ini dibekukan sebagai pembanding. Satu lokasi hanya boleh punya satu opname yang belum selesai.</p>
                </div>
                <flux:select wire:model="startLocation" label="Lokasi">
                    @foreach ($manageable as $option)
                        <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:textarea wire:model="startNotes" label="Catatan (opsional)" rows="2" placeholder="mis. Opname akhir bulan" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Mulai opname</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
