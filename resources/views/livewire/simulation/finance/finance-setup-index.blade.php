<div>
    <x-ui.page-header title="Akun, Pusat Biaya & Tarif" description="Kode akun, pusat biaya, dan pemasangannya ke jenis layanan, barang, dan lokasi stok. Pemasangan inilah yang membuat pesanan logistik otomatis tercatat di anggaran pusat biaya yang benar.">
        <x-slot:actions>
            @if ($canManage && $tab === 'akun')
                <flux:button variant="primary" icon="plus" wire:click="openAccount">Tambah akun</flux:button>
            @elseif ($canManage && $tab === 'pusat-biaya')
                <flux:button variant="primary" icon="plus" wire:click="openCenter">Tambah pusat biaya</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-5 flex flex-wrap items-center gap-3">
        <div class="inline-flex flex-wrap rounded-xl border border-line bg-white p-1" role="tablist">
            @foreach (\App\Livewire\Simulation\Finance\FinanceSetupIndex::TABS as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                    @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $tab === $key, 'text-ink-2 hover:bg-primary-50' => $tab !== $key])>
                    {{ $label }}
                </button>
            @endforeach
        </div>
        @unless ($canManage)
            <span class="text-xs text-muted">Mode lihat. Data ini diubah oleh peran Bagian Keuangan.</span>
        @endunless
    </div>

    <div wire:loading.delay class="mb-3 h-1 w-full animate-pulse rounded bg-primary-200"></div>

    @if ($tab === 'akun')
        <x-ui.card padding="p-0" class="overflow-hidden">
            <div class="border-b border-line px-5 py-3">
                <h2 class="text-base font-extrabold text-primary-900">Daftar akun</h2>
                <p class="text-xs text-muted">Kode fiktif untuk latihan, bukan bagan akun resmi. Saldo normal menentukan sisi bertambahnya saldo di jurnal dan buku besar.</p>
            </div>
            @if ($accounts->isEmpty())
                <x-ui.empty-state title="Belum ada akun" description="Paket data skenario ini belum berisi akun keuangan." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr><th class="px-5 py-2.5">Kode</th><th class="px-5 py-2.5">Nama akun</th><th class="px-5 py-2.5">Jenis</th><th class="px-5 py-2.5">Saldo normal</th><th class="px-5 py-2.5">Dipakai di</th><th class="px-5 py-2.5">Status</th><th class="px-5 py-2.5"><span class="sr-only">Aksi</span></th></tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($accounts as $account)
                                <tr wire:key="account-{{ $account->id }}">
                                    <td class="whitespace-nowrap px-5 py-3 font-mono text-ink">{{ $account->code }}</td>
                                    <td class="px-5 py-3 font-medium text-ink">{{ $account->name }}</td>
                                    <td class="px-5 py-3"><x-ui.chip :tone="$account->type->color()">{{ $account->type->label() }}</x-ui.chip></td>
                                    <td class="px-5 py-3 text-ink-2">{{ $account->normalSide()->label() }}@if ($account->normal_balance && $account->normal_balance !== $account->type->normalBalance())<span class="block text-xs text-muted">berbeda dari jenisnya</span>@endif</td>
                                    <td class="px-5 py-3 text-xs text-ink-2">
                                        @php($uses = array_filter([$account->service_types_count ? $account->service_types_count.' layanan' : null, $account->items_count ? $account->items_count.' barang' : null, $account->budget_lines_count ? $account->budget_lines_count.' baris anggaran' : null]))
                                        {{ $uses === [] ? '–' : implode(' · ', $uses) }}
                                    </td>
                                    <td class="px-5 py-3"><x-ui.chip :tone="$account->is_active ? 'success' : 'gray'" dot>{{ $account->is_active ? 'Aktif' : 'Tidak aktif' }}</x-ui.chip></td>
                                    <td class="px-5 py-3 text-right">
                                        @if ($canManage)
                                            <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="openAccount({{ $account->id }})" aria-label="Ubah akun {{ $account->code }}" />
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>
    @elseif ($tab === 'pusat-biaya')
        <x-ui.card padding="p-0" class="overflow-hidden">
            <div class="border-b border-line px-5 py-3">
                <h2 class="text-base font-extrabold text-primary-900">Pusat biaya</h2>
                <p class="text-xs text-muted">Unit yang memiliki anggaran dan lembar biaya. Pusat pendapatan menghasilkan layanan bertarif; penunjang dan administrasi melayani unit lain.</p>
            </div>
            @if ($centers->isEmpty())
                <x-ui.empty-state title="Belum ada pusat biaya" description="Paket data skenario ini belum berisi pusat biaya." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr><th class="px-5 py-2.5">Kode</th><th class="px-5 py-2.5">Nama</th><th class="px-5 py-2.5">Jenis</th><th class="px-5 py-2.5">Unit layanan</th><th class="px-5 py-2.5 text-right">Layanan</th><th class="px-5 py-2.5 text-right">Lokasi stok</th><th class="px-5 py-2.5 text-right">Usulan anggaran</th><th class="px-5 py-2.5">Status</th><th class="px-5 py-2.5"><span class="sr-only">Aksi</span></th></tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($centers as $center)
                                <tr wire:key="center-{{ $center->id }}">
                                    <td class="whitespace-nowrap px-5 py-3 font-mono text-ink">{{ $center->code }}</td>
                                    <td class="px-5 py-3 font-medium text-ink">{{ $center->name }}</td>
                                    <td class="px-5 py-3"><x-ui.chip :tone="$center->type->color()">{{ $center->type->label() }}</x-ui.chip></td>
                                    <td class="px-5 py-3 text-ink-2">{{ $center->serviceUnit?->name ?? '–' }}</td>
                                    <td class="px-5 py-3 text-right tabular-nums text-ink-2">{{ $center->service_types_count }}</td>
                                    <td class="px-5 py-3 text-right tabular-nums text-ink-2">{{ $center->stock_locations_count }}</td>
                                    <td class="px-5 py-3 text-right tabular-nums text-ink-2">{{ $center->budgets_count }}</td>
                                    <td class="px-5 py-3"><x-ui.chip :tone="$center->is_active ? 'success' : 'gray'" dot>{{ $center->is_active ? 'Aktif' : 'Tidak aktif' }}</x-ui.chip></td>
                                    <td class="px-5 py-3 text-right">
                                        @if ($canManage)
                                            <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="openCenter({{ $center->id }})" aria-label="Ubah pusat biaya {{ $center->code }}" />
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>
    @elseif ($tab === 'pemasangan')
        <div class="mb-4 rounded-2xl border border-primary-200 bg-primary-50 p-4 text-sm text-primary-800">
            <strong>Untuk apa pemasangan?</strong> Pesanan logistik dibebankan ke anggaran lewat <strong>pusat biaya gudang tujuan</strong> dan <strong>akun belanja barang</strong>.
            Akun pendapatan layanan dipakai untuk laporan penerimaan per akun, dan pusat biaya layanan menjadi saran di lembar biaya.
        </div>

        <div class="grid gap-6 xl:grid-cols-2">
            <x-ui.card padding="p-0" class="overflow-hidden xl:col-span-2">
                <div class="border-b border-line px-5 py-3"><h2 class="text-base font-extrabold text-primary-900">Jenis layanan → akun pendapatan & pusat biaya</h2></div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr><th class="px-5 py-2.5">Layanan</th><th class="px-5 py-2.5">Akun pendapatan</th><th class="px-5 py-2.5">Pusat biaya</th></tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($serviceTypes as $type)
                                <tr wire:key="link-service-{{ $type->id }}">
                                    <td class="min-w-52 px-5 py-2.5">
                                        <div class="font-medium text-ink">{{ $type->name }}</div>
                                        <div class="text-xs text-muted"><span class="font-mono">{{ $type->code }}</span> · {{ $type->category->label() }}</div>
                                    </td>
                                    @if ($canManage)
                                        <td class="px-5 py-2.5">
                                            <select class="{{ $selectClass }} min-w-56" aria-label="Akun pendapatan {{ $type->name }}" wire:change="linkServiceAccount({{ $type->id }}, $event.target.value)">
                                                <option value="">— belum dipasang —</option>
                                                @foreach ($revenueAccounts as $account)
                                                    <option value="{{ $account->id }}" @selected($type->sim_account_id === $account->id)>{{ $account->label() }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td class="px-5 py-2.5">
                                            <select class="{{ $selectClass }} min-w-52" aria-label="Pusat biaya {{ $type->name }}" wire:change="linkServiceCenter({{ $type->id }}, $event.target.value)">
                                                <option value="">— belum dipasang —</option>
                                                @foreach ($activeCenters as $center)
                                                    <option value="{{ $center->id }}" @selected($type->sim_cost_center_id === $center->id)>{{ $center->label() }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                    @else
                                        <td class="px-5 py-2.5 text-ink-2">{{ $type->account?->label() ?? '–' }}</td>
                                        <td class="px-5 py-2.5 text-ink-2">{{ $type->costCenter?->label() ?? '–' }}</td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-ui.card>

            <x-ui.card padding="p-0" class="overflow-hidden">
                <div class="border-b border-line px-5 py-3"><h2 class="text-base font-extrabold text-primary-900">Barang → akun belanja</h2></div>
                @if ($items->isEmpty())
                    <x-ui.empty-state title="Belum ada barang" description="Data barang dikelola di menu Logistik (U-05C)." />
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                                <tr><th class="px-5 py-2.5">Barang</th><th class="px-5 py-2.5">Akun belanja</th></tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($items as $item)
                                    <tr wire:key="link-item-{{ $item->id }}">
                                        <td class="min-w-44 px-5 py-2.5">
                                            <div class="font-medium text-ink">{{ $item->name }}</div>
                                            <div class="text-xs text-muted"><span class="font-mono">{{ $item->code }}</span> · {{ $item->category->label() }}</div>
                                        </td>
                                        <td class="px-5 py-2.5">
                                            @if ($canManage)
                                                <select class="{{ $selectClass }} min-w-48" aria-label="Akun belanja {{ $item->name }}" wire:change="linkItemAccount({{ $item->id }}, $event.target.value)">
                                                    <option value="">— belum dipasang —</option>
                                                    @foreach ($expenseAccounts as $account)
                                                        <option value="{{ $account->id }}" @selected($item->sim_account_id === $account->id)>{{ $account->label() }}</option>
                                                    @endforeach
                                                </select>
                                            @else
                                                <span class="text-ink-2">{{ $item->account?->label() ?? '–' }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-ui.card>

            <x-ui.card padding="p-0" class="overflow-hidden">
                <div class="border-b border-line px-5 py-3"><h2 class="text-base font-extrabold text-primary-900">Lokasi stok → pusat biaya</h2></div>
                @if ($locations->isEmpty())
                    <x-ui.empty-state title="Belum ada lokasi stok" description="Lokasi stok berasal dari paket data logistik." />
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                                <tr><th class="px-5 py-2.5">Lokasi</th><th class="px-5 py-2.5">Pusat biaya</th></tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($locations as $location)
                                    <tr wire:key="link-location-{{ $location->id }}">
                                        <td class="min-w-40 px-5 py-2.5">
                                            <div class="font-medium text-ink">{{ $location->name }}</div>
                                            <div class="text-xs text-muted">{{ $location->type->label() }}</div>
                                        </td>
                                        <td class="px-5 py-2.5">
                                            @if ($location->isQuarantine())
                                                <span class="text-xs text-muted">Tidak dipasang (tempat menahan stok)</span>
                                            @elseif ($canManage)
                                                <select class="{{ $selectClass }} min-w-48" aria-label="Pusat biaya {{ $location->name }}" wire:change="linkLocationCenter({{ $location->id }}, $event.target.value)">
                                                    <option value="">— belum dipasang —</option>
                                                    @foreach ($activeCenters as $center)
                                                        <option value="{{ $center->id }}" @selected($location->sim_cost_center_id === $center->id)>{{ $center->label() }}</option>
                                                    @endforeach
                                                </select>
                                            @else
                                                <span class="text-ink-2">{{ $location->costCenter?->label() ?? '–' }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-ui.card>
        </div>
    @elseif ($tab === 'pemetaan')
        <div class="mb-4 rounded-2xl border border-primary-200 bg-primary-50 p-4 text-sm text-primary-800">
            <strong>Untuk apa pemetaan jurnal?</strong> Saat dokumen sumber diusulkan menjadi jurnal, akun kas, bank, piutang, utang, aset tetap, dan beban tertentu diambil dari pemetaan ini.
            Akun pendapatan per jenis layanan dan akun belanja per barang tetap memakai tab <strong>Pemasangan</strong>. Perubahan hanya berlaku untuk usulan berikutnya; jurnal yang sudah ada tidak berubah.
        </div>
        <x-ui.card padding="p-0" class="overflow-hidden">
            <div class="border-b border-line px-5 py-3">
                <h2 class="text-base font-extrabold text-primary-900">Pemetaan akun jurnal</h2>
                <p class="text-xs text-muted">Setiap kunci hanya bisa dipasang ke akun aktif yang jenisnya sesuai.{{ $canManageMapping ? '' : ' Diubah oleh peran Bagian Keuangan.' }}</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr><th class="px-5 py-2.5">Kunci</th><th class="px-5 py-2.5">Dipakai untuk</th><th class="px-5 py-2.5">Jenis akun</th><th class="px-5 py-2.5">Akun</th></tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach (\App\Enums\JournalAccountKey::cases() as $key)
                            @php($mapping = $mappings->get($key->value))
                            <tr wire:key="mapping-{{ $key->value }}">
                                <td class="min-w-44 px-5 py-2.5 font-medium text-ink">{{ $key->label() }}</td>
                                <td class="min-w-60 px-5 py-2.5 text-xs text-ink-2">{{ $key->usage() }}</td>
                                <td class="px-5 py-2.5"><x-ui.chip :tone="$key->accountType()->color()">{{ $key->accountType()->label() }}</x-ui.chip></td>
                                <td class="px-5 py-2.5">
                                    @if ($canManageMapping)
                                        <select class="{{ $selectClass }} min-w-60" aria-label="Akun untuk {{ $key->label() }}" wire:change="saveMapping('{{ $key->value }}', $event.target.value)">
                                            @unless ($mapping)<option value="">— belum dipetakan —</option>@endunless
                                            @foreach ($accounts->filter(fn ($a) => $a->type === $key->accountType() && $a->is_active) as $option)
                                                <option value="{{ $option->id }}" @selected($mapping?->sim_account_id === $option->id)>{{ $option->label() }}</option>
                                            @endforeach
                                        </select>
                                    @elseif ($mapping)
                                        <span class="text-ink-2">{{ $mapping->account?->label() }}</span>
                                    @else
                                        <x-ui.chip tone="danger">Belum dipetakan</x-ui.chip>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    @else
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-primary-200 bg-primary-50 p-4 text-sm text-primary-800">
            <span>
                Tarif punya <strong>periode berlaku</strong> dan riwayat perubahan per penjamin (dan kelas kamar). Penetapan tarif baru dilakukan di
                <strong>Data Induk & Tarif › Layanan & Tarif</strong>{{ $canManageTariffs ? '' : ' oleh peran Bagian Keuangan' }}.
            </span>
            <flux:button size="sm" :variant="$canManageTariffs ? 'primary' : 'outline'" icon="arrow-top-right-on-square" :href="route('sim.master', [$workspace, 'tab' => 'tarif'])" wire:navigate>
                {{ $canManageTariffs ? 'Kelola tarif' : 'Lihat semua tarif' }}
            </flux:button>
        </div>
        <x-ui.card padding="p-0" class="overflow-hidden">
            <div class="border-b border-line px-5 py-3">
                <h2 class="text-base font-extrabold text-primary-900">Tarif umum yang berlaku hari ini</h2>
                <p class="text-xs text-muted">Penjamin Umum (bayar sendiri); kamar rawat inap memakai contoh kelas 3.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr><th class="px-5 py-2.5">Layanan</th><th class="px-5 py-2.5">Akun pendapatan</th><th class="px-5 py-2.5">Pusat biaya</th><th class="px-5 py-2.5 text-right">Tarif umum</th></tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($serviceTypes as $type)
                            <tr wire:key="tariff-row-{{ $type->id }}">
                                <td class="px-5 py-2.5"><div class="font-medium text-ink">{{ $type->name }}</div><div class="text-xs text-muted"><span class="font-mono">{{ $type->code }}</span> · {{ $type->category->label() }}</div></td>
                                <td class="px-5 py-2.5 text-ink-2">{{ $type->account?->label() ?? '–' }}</td>
                                <td class="px-5 py-2.5 text-ink-2">{{ $type->costCenter?->label() ?? '–' }}</td>
                                <td class="px-5 py-2.5 text-right font-semibold tabular-nums text-ink">{{ $generalTariffs[$type->id] !== null ? rupiah($generalTariffs[$type->id]) : '–' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    @endif

    @if ($canManage)
        <flux:modal name="account-form" class="w-full max-w-md">
            <form wire:submit="saveAccount" class="space-y-4">
                <h2 class="text-lg font-extrabold text-primary-900">{{ $accountId ? 'Ubah akun' : 'Tambah akun' }}</h2>
                <flux:input wire:model="accountCode" label="Kode akun" placeholder="mis. 5.2.04" />
                <flux:input wire:model="accountName" label="Nama akun" />
                <flux:select wire:model="accountType" label="Jenis akun">
                    @foreach (\App\Enums\AccountType::cases() as $option)
                        <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model="accountNormal" label="Saldo normal" description="Sisi bertambahnya saldo. Ubah hanya untuk akun pengurang, mis. akumulasi penyusutan (kredit).">
                    <flux:select.option value="">Sesuai jenis akun</flux:select.option>
                    @foreach (\App\Enums\BalanceSide::cases() as $option)
                        <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:switch wire:model="accountActive" label="Aktif (bisa dipilih di formulir)" align="left" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Simpan</flux:button>
                </div>
            </form>
        </flux:modal>

        <flux:modal name="center-form" class="w-full max-w-md">
            <form wire:submit="saveCenter" class="space-y-4">
                <h2 class="text-lg font-extrabold text-primary-900">{{ $centerId ? 'Ubah pusat biaya' : 'Tambah pusat biaya' }}</h2>
                <flux:input wire:model="centerCode" label="Kode pusat biaya" placeholder="mis. PB-13" />
                <flux:input wire:model="centerName" label="Nama pusat biaya" />
                <flux:select wire:model="centerType" label="Jenis">
                    @foreach (\App\Enums\CostCenterType::cases() as $option)
                        <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model="centerUnit" label="Unit layanan (opsional)">
                    <flux:select.option value="">— tidak ada —</flux:select.option>
                    @foreach ($units as $unit)
                        <flux:select.option value="{{ $unit->id }}">{{ $unit->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:switch wire:model="centerActive" label="Aktif (bisa dipilih di formulir)" align="left" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Simpan</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
