<div>
    <x-ui.page-header title="Data Barang & Pemasok" description="Daftar barang (kode, kategori, satuan dan konversi kemasan, pemasok, gudang, rak, stok minimum), pemasok fiktif, dan lokasi stok. Semua jumlah disimpan dalam satuan dasar.">
        <x-slot:actions>
            @if ($tab === 'barang')
                <flux:button icon="printer" :href="route('sim.logistics.labels.items', $workspace)" target="_blank">Cetak label barang</flux:button>
            @endif
            @if ($tab === 'barang' && $manageableCategories !== [])
                <flux:button variant="primary" icon="plus" wire:click="openItem">Tambah barang</flux:button>
            @elseif ($tab === 'pemasok' && $canManageSuppliers)
                <flux:button variant="primary" icon="plus" wire:click="openSupplier">Tambah pemasok</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-5 inline-flex rounded-xl border border-line bg-white p-1" role="tablist">
        @foreach (\App\Livewire\Simulation\Logistics\ItemIndex::TABS as $key => $label)
            <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $tab === $key, 'text-ink-2 hover:bg-primary-50' => $tab !== $key])>
                {{ $label }}
            </button>
        @endforeach
    </div>

    @if ($tab === 'barang')
        <x-ui.card padding="p-0" class="overflow-hidden">
            <div class="flex flex-wrap items-end gap-3 border-b border-line p-4">
                <div class="w-full max-w-xs">
                    <flux:input wire:model.live.debounce.400ms="search" icon="magnifying-glass" placeholder="Kode atau nama barang" aria-label="Cari barang" />
                </div>
                <div class="w-44">
                    <flux:select wire:model.live="category" aria-label="Kategori">
                        <flux:select.option value="">Semua kategori</flux:select.option>
                        @foreach ($categories as $option)
                            <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>
                @if ($manageableCategories === [])
                    <p class="ml-auto text-xs text-muted">Data barang diubah oleh Petugas Gudang Farmasi (Farmasi & BMHP) atau Petugas Gudang Umum (Umum).</p>
                @endif
            </div>
            <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
            @if ($items->isEmpty())
                <x-ui.empty-state image="kosong-alat" title="Belum ada barang yang cocok" description="Ubah kata kunci atau kategori, atau tambahkan barang baru bila Anda petugas gudang." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5">Kode</th>
                                <th class="px-5 py-2.5">Nama barang</th>
                                <th class="px-5 py-2.5">Kategori</th>
                                <th class="px-5 py-2.5">Satuan &amp; kemasan</th>
                                <th class="px-5 py-2.5">Gudang · rak</th>
                                <th class="px-5 py-2.5 text-right">Stok min. / maks.</th>
                                <th class="px-5 py-2.5 text-right">Saldo gudang</th>
                                <th class="px-5 py-2.5">Pemasok utama</th>
                                <th class="px-5 py-2.5"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($items as $item)
                                @php($balance = $warehouseBalances[$item->id] ?? 0)
                                <tr wire:key="item-{{ $item->id }}" @class(['opacity-60' => ! $item->is_active])>
                                    <td class="whitespace-nowrap px-5 py-3 font-mono font-semibold text-primary-800">{{ $item->code }}</td>
                                    <td class="px-5 py-3">
                                        <div class="font-semibold text-ink">{{ $item->name }}</div>
                                        <div class="text-xs text-muted">{{ $item->is_asset ? 'Aset · '.$item->asset_group?->label().', umur '.$item->useful_life_months.' bulan' : ($item->has_expiry ? 'Berkedaluwarsa (FEFO)' : 'Tanpa kedaluwarsa (FIFO)') }}@unless ($item->is_active) · <span class="font-semibold">nonaktif</span>@endunless</div>
                                        @if ($item->storage_condition === \App\Enums\StorageCondition::Cold || $item->is_asset)
                                            <div class="mt-1 flex flex-wrap gap-1">
                                                @if ($item->storage_condition === \App\Enums\StorageCondition::Cold)<x-ui.chip :tone="$item->storage_condition->color()">{{ $item->storage_condition->label() }}</x-ui.chip>@endif
                                                @if ($item->is_asset)<x-ui.chip tone="sky">Barang aset</x-ui.chip>@endif
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3"><x-ui.chip :tone="$item->category->color()">{{ $item->category->label() }}</x-ui.chip></td>
                                    <td class="px-5 py-3 text-ink-2">
                                        <div>{{ $item->base_unit }}</div>
                                        @if ($item->conversionLabel())
                                            <div class="text-xs text-muted">{{ $item->conversionLabel() }}</div>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 text-ink-2"><div class="whitespace-nowrap">{{ $item->warehouse->name }}</div><div class="text-xs text-muted">rak {{ $item->rack ?? '–' }}</div></td>
                                    <td class="px-5 py-3 text-right tabular-nums text-ink-2">{{ number_format($item->min_stock, 0, ',', '.') }} / {{ $item->max_stock === null ? '–' : number_format($item->max_stock, 0, ',', '.') }}</td>
                                    <td class="px-5 py-3 text-right tabular-nums">
                                        <span @class(['font-semibold', 'text-danger-text' => $balance === 0, 'text-warning-text' => $balance > 0 && $balance < $item->min_stock, 'text-ink' => $balance >= $item->min_stock && $balance > 0])>{{ number_format($balance, 0, ',', '.') }}</span>
                                    </td>
                                    <td class="px-5 py-3 text-ink-2">{{ $item->defaultSupplier?->name ?? '–' }}</td>
                                    <td class="px-5 py-3 text-right whitespace-nowrap">
                                        <flux:button size="sm" variant="ghost" icon="document-text" :href="route('sim.logistics.card', [$workspace, $item->id])" wire:navigate>Kartu stok</flux:button>
                                        @if (\App\Simulation\Logistics\LogisticsAccess::canManageCategory($item->category))
                                            <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="openItem({{ $item->id }})" aria-label="Ubah {{ $item->name }}" />
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>
    @elseif ($tab === 'pemasok')
        <x-ui.card padding="p-0" class="overflow-hidden">
            @unless ($canManageSuppliers)
                <p class="border-b border-line px-5 py-3 text-xs text-muted">Data pemasok diubah oleh Petugas Pengadaan.</p>
            @endunless
            @if ($suppliers->isEmpty())
                <x-ui.empty-state title="Belum ada pemasok" description="Petugas Pengadaan bisa menambahkan pemasok fiktif." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5">Kode</th>
                                <th class="px-5 py-2.5">Nama pemasok</th>
                                <th class="px-5 py-2.5">Kontak</th>
                                <th class="px-5 py-2.5">Alamat</th>
                                <th class="px-5 py-2.5 text-right">Waktu tunggu</th>
                                <th class="px-5 py-2.5 text-right">Barang utama</th>
                                <th class="px-5 py-2.5"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($suppliers as $supplier)
                                <tr wire:key="supplier-{{ $supplier->id }}">
                                    <td class="whitespace-nowrap px-5 py-3 font-mono font-semibold text-primary-800">{{ $supplier->code }}</td>
                                    <td class="px-5 py-3 font-semibold text-ink">{{ $supplier->name }}</td>
                                    <td class="px-5 py-3 text-ink-2">{{ $supplier->contact ?? '–' }}</td>
                                    <td class="px-5 py-3 text-ink-2">{{ $supplier->address ?? '–' }}</td>
                                    <td class="px-5 py-3 text-right tabular-nums text-ink-2">{{ $supplier->lead_time_days }} hari</td>
                                    <td class="px-5 py-3 text-right tabular-nums text-ink-2">{{ $supplier->items_count }}</td>
                                    <td class="px-5 py-3 text-right">
                                        @if ($canManageSuppliers)
                                            <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="openSupplier({{ $supplier->id }})" aria-label="Ubah {{ $supplier->name }}" />
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>
    @else
        <div class="mb-4 flex items-start gap-3 rounded-2xl border border-primary-200 bg-primary-50 p-4 text-sm text-primary-700">
            <flux:icon.map-pin class="mt-0.5 size-5 shrink-0" />
            <p>Lokasi stok dipisah per kewenangan: <strong>Gudang Farmasi</strong> (Petugas Gudang Farmasi), <strong>Gudang Umum</strong> (Petugas Gudang Umum), dan <strong>unit pemakai</strong> (Unit Pemakai). Stok di <strong>Area Karantina</strong> tertahan dan tidak bisa dikirim atau dipakai.</p>
        </div>
        <x-ui.card padding="p-0" class="overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-5 py-2.5">Kode</th>
                            <th class="px-5 py-2.5">Lokasi</th>
                            <th class="px-5 py-2.5">Jenis</th>
                            <th class="px-5 py-2.5">Dikelola oleh</th>
                            <th class="px-5 py-2.5">Unit layanan</th>
                            <th class="px-5 py-2.5 text-right">Bets bersaldo</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($locations as $location)
                            <tr wire:key="location-{{ $location->id }}">
                                <td class="px-5 py-3 font-mono font-semibold text-primary-800">{{ $location->code }}</td>
                                <td class="px-5 py-3 font-semibold text-ink">{{ $location->name }}</td>
                                <td class="px-5 py-3"><x-ui.chip :tone="$location->type->color()">{{ $location->type->label() }}</x-ui.chip></td>
                                <td class="px-5 py-3 text-ink-2">
                                    @if ($location->isWarehouse())
                                        {{ $location->category?->role()->label() }}
                                    @elseif ($location->isUnit())
                                        Unit Pemakai
                                    @else
                                        Ditahan sampai retur atau pemusnahan
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-ink-2">{{ $location->serviceUnit?->name ?? '–' }}</td>
                                <td class="px-5 py-3 text-right tabular-nums text-ink-2">{{ $location->batches_count }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    @endif

    @if ($manageableCategories !== [])
        {{-- Formulir barang --}}
        <flux:modal name="item-form" class="w-full max-w-2xl">
            <form wire:submit="saveItem" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">{{ $editingItemId ? 'Ubah data barang' : 'Tambah barang' }}</h2>
                    <p class="text-sm text-muted">Jumlah stok selalu dicatat dalam <strong>satuan dasar</strong>. Satuan kemasan dipakai untuk konversi saat mengisi formulir (mis. 1 box = 10 bungkus).</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-3">
                    <flux:input wire:model="itemCode" label="Kode barang" placeholder="mis. BHP-006" />
                    <div class="sm:col-span-2"><flux:input wire:model="itemName" label="Nama barang" placeholder="Nama umum, tanpa merek" /></div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:select wire:model.live="itemCategory" label="Kategori">
                        @foreach ($manageableCategories as $option)
                            <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <div>
                        <flux:label>Gudang</flux:label>
                        <div class="mt-2 flex min-h-10 items-center rounded-lg border border-line bg-surface px-3 text-sm text-ink-2">{{ $formWarehouse?->name ?? '–' }} <span class="ml-1 text-xs text-muted">(mengikuti kategori)</span></div>
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-3">
                    <flux:input wire:model="itemBaseUnit" label="Satuan dasar" placeholder="mis. bungkus" />
                    <flux:input wire:model="itemPackageUnit" label="Satuan kemasan (opsional)" placeholder="mis. box" />
                    <flux:input wire:model="itemPackageSize" type="number" min="2" label="Isi per kemasan" placeholder="mis. 10" />
                </div>
                <div class="grid gap-4 sm:grid-cols-3">
                    <flux:select wire:model="itemSupplierId" label="Pemasok utama">
                        <flux:select.option value="">– Tidak ada –</flux:select.option>
                        @foreach ($suppliers as $supplier)
                            <flux:select.option value="{{ $supplier->id }}">{{ $supplier->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:input wire:model="itemRack" label="Lokasi rak" placeholder="mis. B-6" />
                    <flux:input wire:model="itemMinStock" type="number" min="0" label="Stok minimum (satuan dasar)" />
                </div>
                <div class="grid gap-4 sm:grid-cols-3">
                    <flux:input wire:model="itemMaxStock" type="number" min="0" label="Stok maksimum (satuan dasar)" description="Dasar jumlah usulan pemesanan ulang. Kosongkan bila tidak dihitung." />
                    <flux:select wire:model="itemStorage" label="Kondisi simpan" description="Barang dingin dipantau di titik pantau suhu lemari pendingin.">
                        @foreach ($storageConditions as $option)
                            <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:input wire:model="itemStabilityNote" label="Catatan stabilitas (fiktif)" placeholder="mis. tidak boleh di atas 8 °C lebih dari 2 jam" description="Dasar keputusan saat suhu menyimpang." />
                </div>
                @if ($itemCategory === \App\Enums\ItemCategory::General->value)
                    <div class="space-y-3 rounded-xl border border-line p-4">
                        <flux:checkbox wire:model.live="itemIsAsset" label="Barang aset" description="Setiap unit yang diterima menjadi satu aset AST- (tanpa bets, tanpa kartu stok, tidak ikut rencana kebutuhan) dan disusutkan garis lurus." />
                        @if ($itemIsAsset)
                            <div class="grid gap-4 sm:grid-cols-3">
                                <flux:select wire:model="itemAssetGroup" label="Kelompok aset">
                                    <flux:select.option value="">Pilih…</flux:select.option>
                                    @foreach ($assetGroups as $option)
                                        <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                                    @endforeach
                                </flux:select>
                                <flux:input wire:model="itemUsefulLife" type="number" min="12" max="360" label="Umur manfaat (bulan)" placeholder="mis. 60" />
                                <flux:input wire:model="itemResidual" type="number" min="0" label="Nilai sisa (Rp)" placeholder="0" />
                            </div>
                        @endif
                    </div>
                @endif
                <div class="flex flex-wrap gap-6">
                    @unless ($itemIsAsset)
                        <flux:checkbox wire:model="itemHasExpiry" label="Berkedaluwarsa" description="Wajib nomor bets & tanggal kedaluwarsa saat diterima; keluar dengan FEFO." />
                    @endunless
                    <flux:checkbox wire:model="itemActive" label="Aktif" description="Barang nonaktif tidak bisa diminta unit." />
                </div>
                @if ($editingItem && $editingItem->movements()->exists())
                    <p class="rounded-xl bg-warning-bg px-3 py-2 text-xs text-warning-text">Barang ini sudah punya kartu stok: satuan dasar, berkedaluwarsa atau tidak, dan gudang tidak bisa diubah.</p>
                @endif
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Simpan barang</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif

    @if ($canManageSuppliers)
        {{-- Formulir pemasok --}}
        <flux:modal name="supplier-form" class="w-full max-w-lg">
            <form wire:submit="saveSupplier" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">{{ $editingSupplierId ? 'Ubah data pemasok' : 'Tambah pemasok' }}</h2>
                    <p class="text-sm text-muted">Gunakan nama dan kontak fiktif.</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-3">
                    <flux:input wire:model="supplierCode" label="Kode" placeholder="SUP-04" />
                    <div class="sm:col-span-2"><flux:input wire:model="supplierName" label="Nama pemasok" placeholder="mis. UD Contoh Fiktif" /></div>
                </div>
                <flux:input wire:model="supplierContact" label="Kontak (fiktif)" placeholder="(000) 111-0004 (fiktif)" />
                <flux:input wire:model="supplierAddress" label="Alamat (fiktif)" />
                <flux:input wire:model="supplierLeadTime" type="number" min="0" max="180" label="Waktu tunggu (hari)" description="Lama dari pesanan dibuat sampai barang datang. Dipakai titik pesan ulang dan tanggal janji datang pesanan." />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Simpan pemasok</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
