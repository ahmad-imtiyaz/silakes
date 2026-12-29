<div>
    <x-ui.page-header :title="$asset->asset_number.' · '.$asset->name" :back="route('sim.logistics.assets', $workspace)" back-label="Kembali ke Aset & Penyusutan"
        :description="$asset->asset_group->label().' · '.($asset->location->name ?? '–')">
        <x-slot:actions>
            <flux:button icon="qr-code" :href="route('sim.logistics.labels.assets', [$workspace, 'aset' => $asset->id])" target="_blank">Cetak label</flux:button>
            @if ($canManage)
                <flux:button icon="pencil-square" wire:click="openEdit">Ubah data</flux:button>
            @endif
            @if ($canRequestDisposal)
                <flux:button variant="danger" icon="trash" wire:click="openDisposal">Ajukan penghapusan</flux:button>
            @endif
            @if ($canMove)
                <flux:button variant="primary" icon="arrows-right-left" wire:click="openMove">Mutasi</flux:button>
            @endif
            @if ($canDecide)
                <flux:modal.trigger name="asset-decision">
                    <flux:button variant="primary" icon="check-badge">Putuskan penghapusan</flux:button>
                </flux:modal.trigger>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-primary-200 bg-primary-50 p-4 text-sm text-primary-700">
        <x-ui.chip :tone="$asset->status->color()" dot>{{ $asset->status->label() }}</x-ui.chip>
        <x-ui.chip :tone="$asset->condition->color()">{{ $asset->condition->label() }}</x-ui.chip>
        <span>
            @if ($asset->isDisposed())
                Dihapus {{ $asset->disposed_on?->translatedFormat('d M Y') }}. Aset tidak lagi disusutkan sesudah bulan penghapusan.
            @elseif ($pending)
                Penghapusan {{ $pending->disposal_number }} ({{ $pending->reason->label() }}) menunggu keputusan Pemberi Persetujuan.
            @elseif ($asset->status === \App\Enums\AssetStatus::InStorage)
                Masih di gudang. Petugas Gudang Umum menempatkannya ke unit pemakai lewat mutasi.
            @else
                Dipakai di {{ $asset->location->name ?? '–' }}.
            @endif
        </span>
    </div>

    @if ($asset->notes)
        <div class="mb-6 rounded-2xl border border-warning/30 bg-warning-bg p-4 text-sm text-warning-text"><span class="font-semibold">Catatan:</span> {{ $asset->notes }}</div>
    @endif

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Harga perolehan" :value="rupiah((float) $asset->acquisition_cost)" icon="banknotes" tone="sky" :hint="'Diperoleh '.$asset->acquired_on->translatedFormat('d M Y')" />
        <x-ui.stat label="Penyusutan per bulan" :value="rupiah($monthly)" icon="arrow-trending-down" :hint="'Umur '.$asset->useful_life_months.' bulan, nilai sisa '.rupiah((float) $asset->residual_value)" />
        <x-ui.stat label="Akumulasi penyusutan" :value="rupiah($accumulated)" icon="calculator" tone="warning" hint="Sampai akhir bulan lalu" />
        <x-ui.stat label="Nilai buku" :value="rupiah($bookValue)" icon="chart-bar" tone="teal" :hint="'Disusutkan '.$firstMonth->translatedFormat('M Y').' – '.$lastMonth->translatedFormat('M Y')" />
    </div>

    <div class="mb-6 grid gap-6 xl:grid-cols-3">
        <x-ui.card class="xl:col-span-2">
            <h2 class="mb-4 text-base font-extrabold text-primary-900">Data aset</h2>
            <dl class="grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-xs text-muted">Barang asal</dt><dd class="text-ink">{{ $asset->item ? $asset->item->code.' · '.$asset->item->name : 'Aset awal paket data' }}</dd></div>
                <div><dt class="text-xs text-muted">Nomor seri</dt><dd class="font-mono text-ink">{{ $asset->serial_number ?? '–' }}</dd></div>
                <div><dt class="text-xs text-muted">Lokasi</dt><dd class="text-ink">{{ $asset->location->name ?? '–' }}</dd></div>
                <div><dt class="text-xs text-muted">Pusat biaya (dari lokasi)</dt><dd class="text-ink">{{ $asset->location?->costCenter ? $asset->location->costCenter->code.' · '.$asset->location->costCenter->name : 'Belum dipasang' }}</dd></div>
                <div><dt class="text-xs text-muted">Asal perolehan</dt>
                    <dd class="text-ink">
                        @if ($asset->receiptLine?->receipt)
                            Penerimaan <span class="font-mono">{{ $asset->receiptLine->receipt->receipt_number }}</span> dari pesanan <span class="font-mono">{{ $asset->receiptLine->receipt->order?->po_number }}</span>
                            <a class="ml-1 text-xs font-semibold text-primary-700 underline" href="{{ route('sim.logistics.receipt.print', [$workspace, $asset->receiptLine->receipt->id]) }}" target="_blank">bukti</a>
                        @else
                            Saldo awal paket data
                        @endif
                    </dd>
                </div>
                <div><dt class="text-xs text-muted">Kode batang</dt><dd class="font-mono text-ink">{{ $asset->barcode() }}</dd></div>
            </dl>
            @if ($points->isNotEmpty())
                <div class="mt-4 rounded-xl bg-sky-bg p-3 text-sm text-ink-2">
                    <span class="font-semibold text-sky">Terhubung ke pemantauan suhu:</span>
                    @foreach ($points as $point)
                        <a class="font-semibold text-primary-700 underline" href="{{ route('sim.logistics.temperature', [$workspace, 'titik' => $point->code]) }}" wire:navigate>{{ $point->code }} {{ $point->name }}</a>@if (! $loop->last), @endif
                    @endforeach
                </div>
            @endif
        </x-ui.card>

        <x-ui.card padding="p-0" class="overflow-hidden">
            <div class="border-b border-line px-5 py-3"><h2 class="text-base font-extrabold text-primary-900">Penghapusan</h2></div>
            @if ($disposals->isEmpty())
                <p class="px-5 py-4 text-sm text-muted">Belum pernah diajukan.</p>
            @else
                <ul class="divide-y divide-line text-sm">
                    @foreach ($disposals as $disposal)
                        <li wire:key="disposal-{{ $disposal->id }}" class="space-y-1 px-5 py-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono font-semibold text-primary-800">{{ $disposal->disposal_number }}</span>
                                <x-ui.chip :tone="$disposal->status->color()" dot>{{ $disposal->status->label() }}</x-ui.chip>
                            </div>
                            <div class="font-semibold text-ink">{{ $disposal->reason->label() }}</div>
                            <p class="text-ink-2">{{ $disposal->explanation }}</p>
                            <div class="text-xs text-muted">Diajukan {{ $disposal->requester?->name ?? '–' }} · {{ $disposal->requested_at->translatedFormat('d M Y H.i') }}</div>
                            @if ($disposal->decided_at)
                                <div class="text-xs text-muted">Diputuskan {{ $disposal->decider?->name ?? '–' }} · {{ $disposal->decided_at->translatedFormat('d M Y H.i') }}@if ($disposal->book_value !== null) · nilai buku {{ rupiah((float) $disposal->book_value) }}@endif</div>
                                @if ($disposal->decision_note)<div class="text-xs text-ink-2">{{ $disposal->decision_note }}</div>@endif
                            @endif
                            @if ($disposal->status === \App\Enums\AssetDisposalStatus::Approved)
                                <flux:button size="sm" variant="ghost" icon="printer" :href="route('sim.logistics.asset.disposal.print', [$workspace, $disposal->id])" target="_blank">Berita acara penghapusan</flux:button>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <x-ui.card padding="p-0" class="overflow-hidden">
            <div class="border-b border-line px-5 py-3"><h2 class="text-base font-extrabold text-primary-900">Riwayat mutasi</h2></div>
            @if ($movements->isEmpty())
                <p class="px-5 py-4 text-sm text-muted">Belum ada mutasi.</p>
            @else
                <ul class="divide-y divide-line text-sm">
                    @foreach ($movements as $movement)
                        <li wire:key="movement-{{ $movement->id }}" class="flex items-start justify-between gap-3 px-5 py-3">
                            <div>
                                <div><span class="font-mono font-semibold text-primary-800">{{ $movement->movement_number }}</span> <span class="text-xs text-muted">{{ $movement->moved_at->translatedFormat('d M Y H.i') }}</span></div>
                                <div class="text-ink-2">{{ $movement->fromLocation->name ?? '–' }} → <span class="font-semibold text-ink">{{ $movement->toLocation->name ?? '–' }}</span></div>
                                <div class="text-xs text-muted">{{ $movement->reason }} · {{ $movement->mover?->name ?? '–' }}</div>
                            </div>
                            <flux:button size="sm" variant="ghost" icon="printer" :href="route('sim.logistics.asset.movement.print', [$workspace, $movement->id])" target="_blank" aria-label="Cetak berita acara {{ $movement->movement_number }}" />
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>

        <x-ui.card padding="p-0" class="overflow-hidden">
            <div class="border-b border-line px-5 py-3">
                <h2 class="text-base font-extrabold text-primary-900">Penyusutan yang ditetapkan</h2>
                <p class="text-xs text-muted">Baris penetapan bulanan Bagian Keuangan (angka dibekukan).</p>
            </div>
            @if ($depreciations->isEmpty())
                <p class="px-5 py-4 text-sm text-muted">Belum ada penetapan yang memuat aset ini.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr><th class="px-5 py-2.5">Bulan</th><th class="px-5 py-2.5">Pusat biaya</th><th class="px-5 py-2.5 text-right">Penyusutan</th><th class="px-5 py-2.5 text-right">Nilai buku</th></tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($depreciations as $line)
                                <tr wire:key="dep-{{ $line->id }}">
                                    <td class="px-5 py-2.5"><span class="font-mono text-xs text-primary-700">{{ $line->run->run_number }}</span><div class="text-xs text-muted">bulan ke-{{ $line->month_number }}</div></td>
                                    <td class="px-5 py-2.5 text-ink-2">{{ $line->costCenter->code ?? '–' }}</td>
                                    <td class="px-5 py-2.5 text-right tabular-nums font-semibold text-ink">{{ rupiah((float) $line->amount) }}</td>
                                    <td class="px-5 py-2.5 text-right tabular-nums text-ink-2">{{ rupiah((float) $line->book_value) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>
    </div>

    @if ($canManage)
        <flux:modal name="asset-edit" class="w-full max-w-lg">
            <form wire:submit="save" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Ubah data aset</h2>
                    <p class="text-sm text-muted">Harga, tanggal perolehan, umur, dan nilai sisa tidak bisa diubah karena menentukan penyusutan.</p>
                </div>
                <flux:input wire:model="name" label="Nama aset" />
                <div class="grid grid-cols-2 gap-4">
                    <flux:input wire:model="serial" label="Nomor seri" />
                    <flux:select wire:model="condition" label="Kondisi">
                        @foreach ($conditions as $option)
                            <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>
                <flux:textarea wire:model="notes" label="Catatan" rows="2" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary" icon="check">Simpan</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif

    @if ($canMove)
        <flux:modal name="asset-move" class="w-full max-w-lg">
            <form wire:submit="move" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Mutasi aset</h2>
                    <p class="text-sm text-muted">Dari {{ $asset->location->name ?? '–' }}. Ke unit: status menjadi <em>Dipakai</em>; ke gudang: <em>Di gudang</em>.</p>
                </div>
                <flux:select wire:model="moveTo" label="Lokasi tujuan">
                    <flux:select.option value="">Pilih lokasi…</flux:select.option>
                    @foreach ($destinations as $option)
                        <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="moveReason" label="Alasan / keperluan" placeholder="mis. penempatan untuk ruang tunggu IGD" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary" icon="arrows-right-left">Catat mutasi</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif

    @if ($canRequestDisposal)
        <flux:modal name="asset-disposal" class="w-full max-w-lg">
            <form wire:submit="requestDisposal" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Ajukan penghapusan</h2>
                    <p class="text-sm text-muted">Pemberi Persetujuan memutuskan. Nilai buku saat dihapus dibekukan ketika disetujui.</p>
                </div>
                <flux:select wire:model="disposalReason" label="Alasan">
                    <flux:select.option value="">Pilih alasan…</flux:select.option>
                    @foreach ($reasons as $option)
                        <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:textarea wire:model="disposalExplanation" label="Keterangan (minimal 10 karakter)" rows="3" placeholder="mis. hasil pemeriksaan kondisi, perkiraan biaya perbaikan" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="danger" icon="paper-airplane">Ajukan</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif

    @if ($canDecide)
        <flux:modal name="asset-decision" class="w-full max-w-md">
            <div class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Putuskan {{ $pending->disposal_number }}</h2>
                    <p class="text-sm text-muted">{{ $pending->reason->label() }}: {{ $pending->explanation }}</p>
                    <p class="mt-1 text-sm text-ink-2">Nilai buku bila disetujui bulan ini: <strong>{{ rupiah(\App\Simulation\Logistics\DepreciationSchedule::bookValueAfter($asset, now())) }}</strong></p>
                </div>
                <flux:textarea wire:model="decisionNote" label="Catatan (wajib bila ditolak)" rows="3" />
                <div class="flex justify-end gap-2">
                    <flux:button variant="danger" icon="no-symbol" wire:click="reject">Tolak</flux:button>
                    <flux:button variant="primary" icon="check-badge" wire:click="approve">Setujui</flux:button>
                </div>
            </div>
        </flux:modal>
    @endif
</div>
