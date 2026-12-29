<div>
    <x-ui.page-header title="Permintaan & Distribusi" description="Unit pemakai meminta barang ke gudang → Pemberi Persetujuan menyetujui → gudang mengirim (barang dalam perjalanan) → unit menerima. Pemakaian di unit mengurangi saldo unit.">
        <x-slot:actions>
            @if ($canRequest)
                @if ($tab === 'permintaan')
                    <flux:button variant="primary" icon="plus" wire:click="openRequest">Ajukan permintaan</flux:button>
                @else
                    <flux:button variant="primary" icon="plus" wire:click="openUsage">Catat pemakaian</flux:button>
                @endif
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-3 sm:grid-cols-4">
        @foreach ([['Diajukan', 'Unit Pemakai', 'pencil-square'], ['Disetujui / ditolak', 'Pemberi Persetujuan', 'check-badge'], ['Dikirim', 'Petugas gudang', 'truck'], ['Diterima', 'Unit Pemakai', 'inbox-arrow-down']] as $i => [$step, $who, $icon])
            <div class="flex items-center gap-3 rounded-2xl border border-line bg-white p-3">
                <div class="grid size-10 shrink-0 place-items-center rounded-xl bg-primary-50 text-primary"><flux:icon :icon="$icon" class="size-5" /></div>
                <div class="min-w-0">
                    <div class="text-sm font-semibold text-ink">{{ $i + 1 }}. {{ $step }}</div>
                    <div class="text-xs text-muted">{{ $who }}</div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mb-5 flex flex-wrap items-center gap-3">
        <div class="inline-flex rounded-xl border border-line bg-white p-1" role="tablist">
            @foreach (\App\Livewire\Simulation\Logistics\DistributionIndex::TABS as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                    @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $tab === $key, 'text-ink-2 hover:bg-primary-50' => $tab !== $key])>
                    {{ $label }}
                </button>
            @endforeach
        </div>
        <div class="w-48">
            <flux:select wire:model.live="unit" aria-label="Unit pemakai">
                <flux:select.option value="">Semua unit</flux:select.option>
                @foreach ($units as $option)
                    <flux:select.option value="{{ $option->code }}">{{ $option->name }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
        @if ($tab === 'permintaan')
            <div class="w-48">
                <flux:select wire:model.live="status" aria-label="Status permintaan">
                    <flux:select.option value="">Semua status</flux:select.option>
                    @foreach ($statuses as $option)
                        <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
        @endif
    </div>

    @if ($tab === 'permintaan')
        <x-ui.card padding="p-0" class="overflow-hidden">
            <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
            @if ($transfers->isEmpty())
                <x-ui.empty-state title="Belum ada permintaan yang cocok" description="Unit pemakai mengajukan permintaan ke Gudang Farmasi atau Gudang Umum. Satu permintaan untuk satu gudang." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5">No. permintaan</th>
                                <th class="px-5 py-2.5">Unit peminta</th>
                                <th class="px-5 py-2.5">Diajukan</th>
                                <th class="px-5 py-2.5">Barang</th>
                                <th class="px-5 py-2.5">Status</th>
                                <th class="px-5 py-2.5"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($transfers as $transfer)
                                <tr wire:key="transfer-{{ $transfer->id }}" class="align-top">
                                    <td class="px-5 py-3 font-mono font-semibold text-primary-800">{{ $transfer->transfer_number }}</td>
                                    <td class="px-5 py-3"><div class="font-semibold text-ink">{{ $transfer->destination->name }}</div><div class="text-xs text-muted">minta ke {{ $transfer->source->name }}</div></td>
                                    <td class="px-5 py-3 whitespace-nowrap text-ink-2">{{ $transfer->requested_at->translatedFormat('d M Y H:i') }}</td>
                                    <td class="px-5 py-3 text-ink-2">
                                        @foreach ($transfer->lines as $line)
                                            <div>{{ $line->item->name }}: {{ $line->item->quantityLabel($line->shipped_quantity > 0 ? $line->shipped_quantity : ($line->approved_quantity ?? $line->requested_quantity)) }}</div>
                                        @endforeach
                                    </td>
                                    <td class="px-5 py-3"><x-ui.chip :tone="$transfer->status->color()" dot>{{ $transfer->status->label() }}</x-ui.chip></td>
                                    <td class="px-5 py-3 text-right">
                                        <flux:button size="sm" variant="ghost" icon-trailing="chevron-right" :href="route('sim.logistics.transfer', [$workspace, $transfer->id])" wire:navigate>Buka</flux:button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-line px-5 py-3">{{ $transfers->links() }}</div>
            @endif
        </x-ui.card>
    @else
        <x-ui.card padding="p-0" class="overflow-hidden">
            <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
            @if ($usages->isEmpty())
                <x-ui.empty-state title="Belum ada pemakaian yang tercatat" description="Unit pemakai mencatat pemakaian barang di unitnya. Saldo unit berkurang mulai dari bets dengan kedaluwarsa terdekat." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5">No. pemakaian</th>
                                <th class="px-5 py-2.5">Tanggal</th>
                                <th class="px-5 py-2.5">Unit</th>
                                <th class="px-5 py-2.5">Barang</th>
                                <th class="px-5 py-2.5 text-right">Jumlah</th>
                                <th class="px-5 py-2.5 text-right">Nilai</th>
                                <th class="px-5 py-2.5">Keperluan</th>
                                <th class="px-5 py-2.5">Petugas</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($usages as $usage)
                                <tr wire:key="usage-{{ $usage->id }}">
                                    <td class="px-5 py-3 font-mono font-semibold text-primary-800">{{ $usage->usage_number }}</td>
                                    <td class="px-5 py-3 whitespace-nowrap text-ink-2">{{ $usage->used_at->translatedFormat('d M Y H:i') }}</td>
                                    <td class="px-5 py-3 text-ink-2">{{ $usage->location->name }}</td>
                                    <td class="px-5 py-3">
                                        <a href="{{ route('sim.logistics.card', [$workspace, $usage->sim_item_id, 'lokasi' => $usage->location->code]) }}" wire:navigate class="font-semibold text-ink hover:text-primary">{{ $usage->item->name }}</a>
                                    </td>
                                    <td class="px-5 py-3 text-right whitespace-nowrap tabular-nums text-ink">{{ $usage->item->quantityLabel($usage->quantity) }}</td>
                                    <td class="px-5 py-3 text-right tabular-nums text-ink-2">{{ rupiah($usageValues[$usage->id] ?? 0) }}</td>
                                    <td class="px-5 py-3 text-ink-2">{{ $usage->purpose ?? '–' }}</td>
                                    <td class="px-5 py-3 text-xs text-muted">{{ $usage->user?->name ?? 'Paket data' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-line px-5 py-3">{{ $usages->links() }}</div>
            @endif
        </x-ui.card>
    @endif

    @if ($canRequest)
        {{-- Formulir permintaan --}}
        <flux:modal name="request-form" class="w-full max-w-2xl">
            <form wire:submit="submitRequest" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Ajukan permintaan barang</h2>
                    <p class="text-sm text-muted">Satu permintaan ditujukan ke satu gudang. Barang Farmasi & BMHP diminta ke Gudang Farmasi, barang Umum ke Gudang Umum.</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:select wire:model="requestDestination" label="Unit peminta">
                        <flux:select.option value="">– Pilih unit –</flux:select.option>
                        @foreach ($units as $option)
                            <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:select wire:model.live="requestSource" label="Diminta ke gudang">
                        @foreach ($warehouses as $option)
                            <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>
                <div class="space-y-2">
                    <flux:label>Barang yang diminta</flux:label>
                    @foreach ($requestLines as $index => $line)
                        @php($picked = $sourceItems->firstWhere('id', (int) $line['item_id']))
                        <div wire:key="request-line-{{ $index }}" class="grid grid-cols-12 items-start gap-2">
                            <div class="col-span-6">
                                <flux:select wire:model.live="requestLines.{{ $index }}.item_id" aria-label="Barang baris {{ $index + 1 }}">
                                    <flux:select.option value="">– Pilih barang –</flux:select.option>
                                    @foreach ($sourceItems as $option)
                                        <flux:select.option value="{{ $option->id }}">{{ $option->name }} (stok layak {{ number_format($sourceAvailable[$option->id] ?? 0, 0, ',', '.') }} {{ $option->base_unit }})</flux:select.option>
                                    @endforeach
                                </flux:select>
                            </div>
                            <div class="col-span-2"><flux:input wire:model="requestLines.{{ $index }}.quantity" type="number" min="1" placeholder="Jumlah" aria-label="Jumlah baris {{ $index + 1 }}" /></div>
                            <div class="col-span-3">
                                <flux:select wire:model="requestLines.{{ $index }}.unit" aria-label="Satuan baris {{ $index + 1 }}">
                                    <flux:select.option value="base">{{ $picked?->base_unit ?? 'satuan dasar' }}</flux:select.option>
                                    @if ($picked?->conversionLabel())
                                        <flux:select.option value="package">{{ $picked->package_unit }} (isi {{ $picked->package_size }})</flux:select.option>
                                    @endif
                                </flux:select>
                            </div>
                            <div class="col-span-1">
                                <flux:button variant="ghost" icon="x-mark" wire:click="removeRequestLine({{ $index }})" aria-label="Hapus baris {{ $index + 1 }}" />
                            </div>
                        </div>
                    @endforeach
                    <flux:button size="sm" variant="ghost" icon="plus" wire:click="addRequestLine">Tambah barang</flux:button>
                </div>
                <flux:textarea wire:model="requestNotes" label="Catatan (opsional)" rows="2" placeholder="mis. Untuk kebutuhan sepekan" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Ajukan permintaan</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif

    @if ($canRequest)
        {{-- Formulir pemakaian --}}
        <flux:modal name="usage-form" class="w-full max-w-lg">
            <form wire:submit="submitUsage" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Catat pemakaian di unit</h2>
                    <p class="text-sm text-muted">Saldo unit berkurang otomatis mulai dari bets dengan kedaluwarsa terdekat (FEFO), lalu yang masuk lebih awal (FIFO).</p>
                </div>
                <flux:select wire:model.live="usageLocation" label="Unit">
                    @foreach ($units as $option)
                        <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <div>
                    <flux:input wire:model="usageScan" wire:keydown.enter.prevent="scanUsage" label="Pindai label bets (opsional)" icon="qr-code" placeholder="Pindai atau ketik kode, lalu Enter" autocomplete="off" />
                    @if ($usageScanResult)
                        <p @class(['mt-2 rounded-lg px-3 py-2 text-sm', 'bg-success-bg text-success-text' => $usageScanResult['tone'] === 'success', 'bg-warning-bg text-warning-text' => $usageScanResult['tone'] === 'warning', 'bg-danger-bg text-danger-text' => $usageScanResult['tone'] === 'danger']) role="status">{{ $usageScanResult['text'] }}</p>
                    @endif
                </div>
                <flux:select wire:model.live="usageItem" label="Barang">
                    <flux:select.option value="">– Pilih barang yang ada di unit ini –</flux:select.option>
                    @foreach ($usageItems as $option)
                        <flux:select.option value="{{ $option['item']->id }}">{{ $option['item']->name }} (stok layak {{ number_format($option['available'], 0, ',', '.') }} {{ $option['item']->base_unit }})</flux:select.option>
                    @endforeach
                </flux:select>
                @if ($usageItems->isEmpty())
                    <p class="text-xs text-muted">Belum ada stok di unit ini. Ajukan permintaan ke gudang terlebih dahulu.</p>
                @endif
                <div class="grid grid-cols-2 gap-4">
                    <flux:input wire:model="usageQuantity" type="number" min="1" label="Jumlah" />
                    <flux:select wire:model="usageUnit" label="Satuan">
                        <flux:select.option value="base">{{ $selectedUsageItem?->base_unit ?? 'satuan dasar' }}</flux:select.option>
                        @if ($selectedUsageItem?->conversionLabel())
                            <flux:select.option value="package">{{ $selectedUsageItem->package_unit }} (isi {{ $selectedUsageItem->package_size }})</flux:select.option>
                        @endif
                    </flux:select>
                </div>
                <flux:input wire:model="usagePurpose" label="Keperluan" placeholder="mis. Perawatan luka (simulasi)" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Catat pemakaian</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
