<div>
    <x-ui.page-header title="Klaim Penjamin" description="Bagian penjamin dari tagihan pasien JKN tiruan dan asuransi diklaim per penjamin + bulan pelayanan. Verifikator tiruan memeriksa VK-1–VK-5 per kunjungan, lalu pembayaran klaim (BKM-) melunasi piutang penjamin. Tarif paket hanyalah tabel latihan, bukan INA-CBG, dan tidak ada sambungan ke BPJS atau asuransi sungguhan.">
        <x-slot:actions>
            <flux:button variant="ghost" icon="book-open" :href="route('sim.finance.journals', $workspace)" wire:navigate>Jurnal</flux:button>
        </x-slot:actions>
    </x-ui.page-header>

    @if (! $ready)
        <x-ui.card>
            <x-ui.empty-state title="Klaim penjamin belum tersedia di ruang ini" image="kosong-data"
                description="Ruang simulasi ini dimuat sebelum fitur klaim ada, atau bukan ruang rumah sakit. Minta dosen mengarsipkan lalu me-reset ruang ini." />
        </x-ui.card>
    @else
        <div class="mb-6 grid gap-4 sm:grid-cols-2 2xl:grid-cols-4">
            <x-ui.stat label="Draf berkas" :value="$stats['drafts']" icon="document-text" hint="Belum diajukan ke verifikator" />
            <x-ui.stat label="Disetujui, belum dibayar" :value="rupiah($stats['unpaid'])" icon="clock" tone="warning" hint="Menunggu pembayaran penjamin (BKM-)" />
            <x-ui.stat label="Klaim diterima" :value="rupiah($stats['paid'])" icon="banknotes" tone="success" hint="Sudah dicatat dengan BKM-" />
            <x-ui.stat label="Perlu tindak lanjut" :value="$stats['follow_up']" icon="exclamation-triangle" :tone="$stats['follow_up'] > 0 ? 'danger' : 'success'" hint="Pending → berkas susulan · tidak layak → pasien" />
        </div>

        <div class="mb-5 flex flex-wrap items-center gap-3">
            <div class="inline-flex flex-wrap rounded-xl border border-line bg-white p-1" role="tablist">
                @foreach (\App\Livewire\Simulation\Finance\ClaimIndex::TABS as $key => $label)
                    <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                        @class(['inline-flex min-h-9 items-center gap-2 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $tab === $key, 'text-ink-2 hover:bg-primary-50' => $tab !== $key])>
                        {{ $label }}
                    </button>
                @endforeach
            </div>
            @unless ($canManage)
                <span class="text-xs text-muted">Mode lihat. Berkas klaim disusun dan diajukan Bagian Keuangan{{ $canTransfer ? '; Anda memutuskan pengalihan kunjungan tidak layak ke tanggungan pasien' : '' }}.</span>
            @endunless
        </div>

        <div wire:loading.delay class="mb-3 h-1 w-full animate-pulse rounded bg-primary-200"></div>

        @if ($tab === 'siap')
            <div class="mb-4 grid gap-4 lg:grid-cols-3">
                <x-ui.card class="lg:col-span-2">
                    <h2 class="text-base font-extrabold text-primary-900">Pemeriksaan verifikator tiruan</h2>
                    <ul class="mt-2 space-y-1.5 text-sm text-ink-2">
                        <li><span class="font-mono font-semibold text-ink">VK-1</span> kepesertaan aktif (kartu tidak aktif → <strong>tidak layak</strong>, dialihkan ke pasien)</li>
                        <li><span class="font-mono font-semibold text-ink">VK-2</span> kunjungan belum pernah diklaim (klaim ganda → <strong>tidak layak</strong>)</li>
                        <li><span class="font-mono font-semibold text-ink">VK-3</span> RME kunjungan sudah final (belum → <strong>pending</strong>, ajukan di berkas susulan)</li>
                        <li><span class="font-mono font-semibold text-ink">VK-4</span> kode diagnosis utama ada dan masuk kelompok kasus latihan (belum → <strong>pending</strong>)</li>
                        <li><span class="font-mono font-semibold text-ink">VK-5</span> pasien rawat inap sudah pulang (belum → <strong>pending</strong>)</li>
                    </ul>
                </x-ui.card>
                <x-ui.card>
                    <h2 class="text-base font-extrabold text-primary-900">Jumlah yang disetujui</h2>
                    <p class="mt-2 text-sm text-ink-2">JKN tiruan dibayar sebesar <strong>tarif paket latihan</strong> kelompok kasusnya; asuransi dibayar sebesar bagian penjamin di tagihan.</p>
                    <p class="mt-2 text-sm text-ink-2"><strong>Selisih</strong> = disetujui − bagian penjamin. Selisih masuk akun selisih klaim saat pembayaran dijurnal.</p>
                </x-ui.card>
            </div>

            <x-ui.card padding="p-0" class="overflow-hidden">
                <div class="border-b border-line px-5 py-3">
                    <h2 class="text-base font-extrabold text-primary-900">Siap diklaim per penjamin + bulan pelayanan</h2>
                    <p class="text-xs text-muted">Tagihan final/lunas dengan pembayaran cara penjamin. Bulan pelayanan = bulan kunjungan. Berkas susulan memuat kunjungan pending yang belum ditindaklanjuti.</p>
                </div>
                @if ($summary === [])
                    <x-ui.empty-state title="Tidak ada tagihan yang menunggu diklaim" image="kosong-data"
                        description="Tagihan pasien JKN/asuransi muncul di sini setelah difinalkan dan bagian penjaminnya dicatat Kasir dengan cara bayar penjamin." />
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-surface text-left text-xs uppercase tracking-wide text-muted">
                                <tr>
                                    <th class="px-5 py-2.5">Penjamin</th>
                                    <th class="px-3 py-2.5">Bulan pelayanan</th>
                                    <th class="px-3 py-2.5 text-right">Reguler</th>
                                    <th class="px-3 py-2.5 text-right">Susulan</th>
                                    <th class="px-3 py-2.5 text-right">Bagian penjamin</th>
                                    <th class="px-5 py-2.5 text-right">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($summary as $row)
                                    <tr wire:key="ready-{{ $row['payer']->id }}-{{ $row['month']->format('Y-m') }}">
                                        <td class="px-5 py-3 font-semibold text-ink">{{ $row['payer']->name }}</td>
                                        <td class="px-3 py-3">{{ $row['month']->translatedFormat('F Y') }}</td>
                                        <td class="px-3 py-3 text-right tabular-nums">{{ $row['regular'] }}</td>
                                        <td class="px-3 py-3 text-right tabular-nums">{{ $row['resubmission'] }}</td>
                                        <td class="px-3 py-3 text-right tabular-nums">{{ rupiah($row['share']) }}</td>
                                        <td class="px-5 py-3 text-right">
                                            @if ($canManage)
                                                <div class="flex flex-wrap justify-end gap-2">
                                                    @if ($row['regular'] > 0)
                                                        <flux:button size="sm" variant="primary" icon="plus" wire:click="prepare({{ $row['payer']->id }}, '{{ $row['month']->format('Y-m') }}', 'regular')">Susun berkas reguler</flux:button>
                                                    @endif
                                                    @if ($row['resubmission'] > 0)
                                                        <flux:button size="sm" icon="arrow-path" wire:click="prepare({{ $row['payer']->id }}, '{{ $row['month']->format('Y-m') }}', 'resubmission')">Susun berkas susulan</flux:button>
                                                    @endif
                                                </div>
                                            @else
                                                <span class="text-xs text-muted">Disusun Bagian Keuangan</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-ui.card>
        @elseif ($tab === 'berkas')
            <x-ui.card padding="p-0" class="overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-3">
                    <h2 class="text-base font-extrabold text-primary-900">Berkas klaim</h2>
                    <flux:select wire:model.live="status" size="sm" class="max-w-52" aria-label="Saring status">
                        <flux:select.option value="">Semua status</flux:select.option>
                        @foreach ($statuses as $option)
                            <flux:select.option :value="$option->value">{{ $option->label() }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>
                @if ($claims->isEmpty())
                    <x-ui.empty-state title="Belum ada berkas klaim" image="kosong-data"
                        description="Susun berkas dari tab Siap diklaim." />
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-surface text-left text-xs uppercase tracking-wide text-muted">
                                <tr>
                                    <th class="px-5 py-2.5">Nomor</th>
                                    <th class="px-3 py-2.5">Penjamin</th>
                                    <th class="px-3 py-2.5">Bulan</th>
                                    <th class="px-3 py-2.5">Jenis</th>
                                    <th class="px-3 py-2.5">Status</th>
                                    <th class="px-3 py-2.5 text-right">Kunjungan</th>
                                    <th class="px-3 py-2.5 text-right">Bagian penjamin</th>
                                    <th class="px-3 py-2.5 text-right">Disetujui</th>
                                    <th class="px-5 py-2.5">BKM</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($claims as $claim)
                                    <tr wire:key="claim-{{ $claim->id }}" class="hover:bg-surface">
                                        <td class="px-5 py-3"><a href="{{ route('sim.finance.claim', [$workspace, $claim->id]) }}" wire:navigate class="font-mono font-semibold text-primary hover:underline">{{ $claim->claim_number }}</a></td>
                                        <td class="px-3 py-3">{{ $claim->payer?->name }}</td>
                                        <td class="px-3 py-3 whitespace-nowrap">{{ $claim->service_month->translatedFormat('F Y') }}</td>
                                        <td class="px-3 py-3">{{ $claim->kind->label() }}</td>
                                        <td class="px-3 py-3"><x-ui.chip :tone="$claim->status->color()">{{ $claim->status->label() }}</x-ui.chip></td>
                                        <td class="px-3 py-3 text-right tabular-nums">{{ $claim->items_count }}</td>
                                        <td class="px-3 py-3 text-right tabular-nums">{{ rupiah($claim->guarantor_amount) }}</td>
                                        <td class="px-3 py-3 text-right tabular-nums">{{ $claim->isDraft() ? '–' : rupiah($claim->approved_amount) }}</td>
                                        <td class="px-5 py-3 font-mono text-xs">{{ $claim->receipt_number ?? '–' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-ui.card>
        @else
            <x-ui.card padding="p-0" class="overflow-hidden">
                <div class="border-b border-line px-5 py-3">
                    <h2 class="text-base font-extrabold text-primary-900">Tarif paket latihan JKN tiruan</h2>
                    <p class="text-xs text-muted">Tabel latihan dari paket data, bukan tarif INA-CBG. Kelompok kasus dicari dari kode diagnosis utama + jenis rawat; rawat inap memakai kelas tempat tidur terakhir (VIP dihitung Kelas 1, tanpa kelas → Kelas 3).</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-surface text-left text-xs uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5">Kode</th>
                                <th class="px-3 py-2.5">Kelompok kasus</th>
                                <th class="px-3 py-2.5">Jenis rawat</th>
                                <th class="px-3 py-2.5">Kelas</th>
                                <th class="px-3 py-2.5">Kode diagnosis</th>
                                <th class="px-5 py-2.5 text-right">Tarif paket</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($tariffs as $tariff)
                                <tr wire:key="tariff-{{ $tariff->id }}">
                                    <td class="px-5 py-2.5 font-mono font-semibold">{{ $tariff->code }}</td>
                                    <td class="px-3 py-2.5">{{ $tariff->name }}</td>
                                    <td class="px-3 py-2.5">{{ $tariff->care_type->label() }}</td>
                                    <td class="px-3 py-2.5">{{ $tariff->bed_class?->label() ?? '–' }}</td>
                                    <td class="px-3 py-2.5 font-mono text-xs">{{ implode(', ', (array) $tariff->diagnosis_codes) }}</td>
                                    <td class="px-5 py-2.5 text-right tabular-nums">{{ rupiah($tariff->amount) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-ui.card>
        @endif
    @endif
</div>
