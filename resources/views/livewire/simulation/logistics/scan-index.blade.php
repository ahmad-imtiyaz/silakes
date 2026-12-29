<div>
    <x-ui.page-header title="Pindai Kode Batang" description="Arahkan pemindai ke label barang, bets, atau aset, atau ketik kodenya lalu tekan Enter. Halaman ini hanya mencari data, tidak mengubah stok.">
        <x-slot:actions>
            <flux:button icon="printer" :href="route('sim.logistics.labels.items', $workspace)" target="_blank">Cetak label barang</flux:button>
            <flux:button icon="printer" :href="route('sim.logistics.labels.batches', $workspace)" target="_blank">Cetak label bets</flux:button>
            <flux:button icon="printer" :href="route('sim.logistics.labels.assets', $workspace)" target="_blank">Cetak label aset</flux:button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6">
            <x-ui.card>
                <form wire:submit="scan" class="space-y-3">
                    <flux:input wire:model="code" label="Kode" icon="qr-code" placeholder="Pindai atau ketik kode" autofocus autocomplete="off" />
                    <flux:button type="submit" variant="primary" icon="magnifying-glass" class="w-full">Cari</flux:button>
                </form>
                <div class="mt-4 rounded-xl bg-surface p-3 text-xs text-ink-2">
                    <p class="font-semibold text-ink">Format kode</p>
                    <ul class="mt-1 list-disc space-y-0.5 pl-4">
                        <li>Barang: kode barang, mis. <span class="font-mono">BHP-001</span></li>
                        <li>Bets: kode barang/nomor bets, mis. <span class="font-mono">BHP-001/KSA-2702B</span></li>
                        <li>Aset: nomor aset, mis. <span class="font-mono">AST-0001</span></li>
                    </ul>
                    <p class="mt-2">Pemindai kode batang USB bekerja seperti papan ketik: kode terketik di kolom lalu Enter terkirim otomatis.</p>
                </div>
            </x-ui.card>

            <x-ui.card>
                <h2 class="mb-1 text-base font-extrabold text-primary-900">Contoh label</h2>
                <p class="mb-3 text-xs text-muted">Klik untuk mencoba tanpa pemindai.</p>
                <div class="flex flex-wrap gap-2">
                    @foreach ($sampleItems as $sample)
                        <button type="button" wire:click="scanSample('{{ $sample->barcode() }}')" class="min-h-9 rounded-lg border border-line px-3 font-mono text-xs font-semibold text-primary-700 hover:bg-primary-50">{{ $sample->barcode() }}</button>
                    @endforeach
                    @foreach ($sampleBatches as $sample)
                        <button type="button" wire:click="scanSample('{{ $sample->barcode() }}')" class="min-h-9 rounded-lg border border-line px-3 font-mono text-xs font-semibold text-primary-700 hover:bg-primary-50">{{ $sample->barcode() }}</button>
                    @endforeach
                    @foreach ($sampleAssets as $sample)
                        <button type="button" wire:click="scanSample('{{ $sample->barcode() }}')" class="min-h-9 rounded-lg border border-line px-3 font-mono text-xs font-semibold text-sky hover:bg-sky-bg">{{ $sample->barcode() }}</button>
                    @endforeach
                </div>
                @if ($recent !== [])
                    <h3 class="mb-2 mt-4 text-xs font-semibold uppercase tracking-wide text-muted">Baru dipindai</h3>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($recent as $code)
                            <button type="button" wire:click="scanSample('{{ $code }}')" class="min-h-8 rounded-lg bg-surface px-2.5 font-mono text-xs text-ink-2 hover:bg-primary-50">{{ $code }}</button>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>
        </div>

        <div class="lg:col-span-2">
            <div wire:loading.delay class="mb-2 h-1 w-full animate-pulse rounded bg-primary-200"></div>
            @if ($scanned === '')
                <x-ui.card>
                    <x-ui.empty-state title="Belum ada kode yang dipindai" description="Hasil pindai menampilkan saldo barang per lokasi, atau lokasi, saldo, dan kedaluwarsa satu bets." />
                </x-ui.card>
            @elseif ($asset)
                <x-ui.card>
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="min-w-0">
                            <x-ui.chip tone="sky">Label aset</x-ui.chip>
                            <h2 class="mt-2 text-xl font-extrabold text-primary-900">{{ $asset->name }}</h2>
                            <div class="text-sm text-muted"><span class="font-mono">{{ $asset->asset_number }}</span> · {{ $asset->asset_group->label() }}@if ($asset->serial_number) · SN {{ $asset->serial_number }}@endif</div>
                        </div>
                        <div class="w-56 rounded-xl border border-line bg-white p-2 text-center">
                            <div class="h-14 [&>svg]:h-full [&>svg]:w-full">{!! \App\Support\Barcode::svg($asset->barcode()) !!}</div>
                            <div class="mt-1 font-mono text-xs">{{ $asset->barcode() }}</div>
                        </div>
                    </div>
                    <dl class="mt-4 grid gap-3 border-t border-line pt-4 text-sm sm:grid-cols-4">
                        <div><dt class="text-xs text-muted">Lokasi</dt><dd class="font-semibold text-ink">{{ $asset->location->name ?? '–' }}</dd></div>
                        <div><dt class="text-xs text-muted">Status</dt><dd><x-ui.chip :tone="$asset->status->color()" dot>{{ $asset->status->label() }}</x-ui.chip></dd></div>
                        <div><dt class="text-xs text-muted">Kondisi</dt><dd><x-ui.chip :tone="$asset->condition->color()">{{ $asset->condition->label() }}</x-ui.chip></dd></div>
                        <div><dt class="text-xs text-muted">Nilai buku</dt><dd class="font-semibold tabular-nums text-ink">{{ $asset->isDisposed() ? 'Dihapus' : rupiah($assetBookValue) }}</dd></div>
                    </dl>
                    <div class="mt-4 flex flex-wrap justify-end gap-2">
                        <flux:button icon="printer" :href="route('sim.logistics.labels.assets', [$workspace, 'aset' => $asset->id])" target="_blank">Cetak label</flux:button>
                        <flux:button variant="primary" icon-trailing="chevron-right" :href="route('sim.logistics.asset', [$workspace, $asset->id])" wire:navigate>Buka data aset</flux:button>
                    </div>
                </x-ui.card>
            @elseif ($match === null)
                <x-ui.card>
                    <div class="flex items-start gap-3 text-sm">
                        <div class="grid size-10 shrink-0 place-items-center rounded-xl bg-danger-bg text-danger-text"><flux:icon.exclamation-triangle class="size-5" /></div>
                        <div>
                            <div class="font-semibold text-ink">Kode <span class="font-mono">{{ $scanned }}</span> tidak ditemukan di ruang ini.</div>
                            <p class="text-ink-2">Periksa label, atau pastikan bets itu masih tercatat di kartu stok ruang simulasi ini.</p>
                        </div>
                    </div>
                </x-ui.card>
            @else
                @php($item = $match->item)
                <x-ui.card class="mb-6">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="min-w-0">
                            <x-ui.chip :tone="$match->isBatch() ? 'info' : 'gray'">{{ $match->isBatch() ? 'Label bets' : 'Label barang' }}</x-ui.chip>
                            <h2 class="mt-2 text-xl font-extrabold text-primary-900">{{ $item->name }}</h2>
                            <div class="text-sm text-muted"><span class="font-mono">{{ $item->code }}</span> · {{ $item->category->label() }} · {{ $item->base_unit }}@if ($item->conversionLabel()) ({{ $item->conversionLabel() }})@endif</div>
                            @if ($match->isBatch())<div class="mt-1 text-sm font-semibold text-ink">Bets <span class="font-mono">{{ $match->batchNumber }}</span></div>@endif
                        </div>
                        <div class="w-56 rounded-xl border border-line bg-white p-2 text-center">
                            <div class="h-14 [&>svg]:h-full [&>svg]:w-full">{!! \App\Support\Barcode::svg($match->code) !!}</div>
                            <div class="mt-1 font-mono text-xs">{{ $match->code }}</div>
                        </div>
                    </div>
                    <dl class="mt-4 grid gap-3 border-t border-line pt-4 text-sm sm:grid-cols-4">
                        <div><dt class="text-xs text-muted">Gudang</dt><dd class="font-semibold text-ink">{{ $item->warehouse?->name ?? '–' }}</dd></div>
                        <div><dt class="text-xs text-muted">Pemasok utama</dt><dd class="font-semibold text-ink">{{ $item->defaultSupplier?->name ?? '–' }}</dd></div>
                        <div><dt class="text-xs text-muted">Stok min. / maks.</dt><dd class="font-semibold text-ink">{{ number_format($item->min_stock, 0, ',', '.') }} / {{ $item->max_stock === null ? '–' : number_format($item->max_stock, 0, ',', '.') }}</dd></div>
                        <div><dt class="text-xs text-muted">Titik pesan ulang</dt><dd class="font-semibold text-ink">
                            @if ($reorderFigures)
                                {{ number_format($reorderFigures->reorderPoint, 0, ',', '.') }}
                                @if ($reorderFigures->reached && $reorderFigures->suggestedQuantity > 0)<x-ui.chip tone="warning">Tercapai</x-ui.chip>@endif
                            @else
                                –
                            @endif
                        </dd></div>
                    </dl>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <flux:button size="sm" icon="document-text" :href="route('sim.logistics.card', [$workspace, $item->id])" wire:navigate>Kartu stok</flux:button>
                        <flux:button size="sm" variant="ghost" icon="printer" :href="route('sim.logistics.labels.items', [$workspace, 'barang' => $item->id])" target="_blank">Label barang ini</flux:button>
                        @if ($match->isBatch())
                            <flux:button size="sm" variant="ghost" icon="printer" :href="route('sim.logistics.labels.batches', [$workspace, 'barang' => $item->id, 'bets' => $match->batchNumber])" target="_blank">Label bets ini</flux:button>
                        @endif
                    </div>
                </x-ui.card>

                @if ($recalls !== [])
                    <div class="mb-6 flex items-start gap-3 rounded-2xl border border-danger/30 bg-danger-bg p-4 text-sm text-danger-text">
                        <flux:icon.megaphone class="mt-0.5 size-5 shrink-0" />
                        <div>
                            @foreach ($recalls as $recall)
                                <p><strong>Pemberitahuan penarikan {{ $recall['number'] }}</strong> ({{ $recall['date']->translatedFormat('d M Y') }}) untuk bets {{ $recall['batch'] }}: {{ $recall['reason'] }}</p>
                            @endforeach
                            <p class="mt-1">Tahan bets ini lewat menu Retur &amp; Penarikan.</p>
                        </div>
                    </div>
                @endif

                <x-ui.card padding="p-0" class="overflow-hidden">
                    <div class="border-b border-line px-5 py-3"><h2 class="text-base font-extrabold text-primary-900">{{ $match->isBatch() ? 'Lokasi bets ini' : 'Saldo per lokasi dan bets' }}</h2></div>
                    @php($rows = $match->isBatch() ? $match->batches : $itemBatches)
                    @if ($rows->isEmpty())
                        <p class="px-5 py-4 text-sm text-muted">Tidak ada saldo barang ini di lokasi mana pun.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                                    <tr>
                                        <th class="px-5 py-2.5">Lokasi</th>
                                        @unless ($match->isBatch())<th class="px-3 py-2.5">Bets</th>@endunless
                                        <th class="px-3 py-2.5">Kedaluwarsa</th>
                                        <th class="px-3 py-2.5 text-right">Saldo</th>
                                        <th class="px-5 py-2.5">Keadaan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line">
                                    @foreach ($rows as $batch)
                                        @php($days = $batch->daysToExpiry())
                                        <tr wire:key="scan-batch-{{ $batch->id }}">
                                            <td class="px-5 py-2.5 font-semibold text-ink">{{ $batch->location->name }}</td>
                                            @unless ($match->isBatch())
                                                <td class="px-3 py-2.5"><button type="button" wire:click="scanSample('{{ $batch->barcode() }}')" class="font-mono text-xs font-semibold text-primary-700 hover:underline">{{ $batch->batch_number }}</button></td>
                                            @endunless
                                            <td class="px-3 py-2.5 text-ink-2">{{ $batch->expires_on?->translatedFormat('d M Y') ?? 'Tanpa kedaluwarsa' }}@if ($days !== null && $days > 0 && $days <= 90)<div class="text-xs text-warning-text">{{ $days }} hari lagi</div>@endif</td>
                                            <td class="px-3 py-2.5 text-right tabular-nums font-semibold text-ink">{{ $item->quantityLabel($batch->quantity) }}</td>
                                            <td class="px-5 py-2.5">
                                                @if ($batch->location->isQuarantine())
                                                    <x-ui.chip tone="warning">Tertahan di karantina</x-ui.chip>
                                                @elseif ($batch->isExpired())
                                                    <x-ui.chip tone="danger">Kedaluwarsa</x-ui.chip>
                                                @else
                                                    <x-ui.chip tone="success">Layak pakai</x-ui.chip>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </x-ui.card>
            @endif
        </div>
    </div>
</div>
