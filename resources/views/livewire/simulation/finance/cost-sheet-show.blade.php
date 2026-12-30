<div>
    <x-ui.page-header :title="$sheet ? 'Lembar Biaya '.$sheet->sheet_number : 'Susun Lembar Biaya'" :back="route('sim.finance.costs', $workspace)" back-label="Kembali ke Biaya Layanan & Unit"
        :description="$sheet ? $sheet->serviceType->name.' · '.$sheet->costCenter->name.' · '.$sheet->period_start->translatedFormat('F Y') : 'Biaya per layanan = (biaya langsung + alokasi biaya bersama) ÷ volume layanan, dibandingkan dengan tarif.'">
        <x-slot:actions>
            @if ($sheet)
                <flux:button icon="printer" :href="route('sim.finance.cost.print', [$workspace, $sheet->id])" target="_blank">Cetak lembar biaya</flux:button>
            @endif
            @if ($canEdit)
                @if ($sheet)
                    <flux:button variant="ghost" icon="trash" wire:click="delete" wire:confirm="Hapus draf {{ $sheet->sheet_number }}?">Hapus draf</flux:button>
                @endif
                <flux:button icon="check" wire:click="save">Simpan draf</flux:button>
                <flux:button variant="primary" icon="lock-closed" wire:click="finalize" wire:confirm="Finalisasi lembar biaya ini? Baris, volume, dan tarif pembanding akan dikunci.">Finalisasi</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-primary-200 bg-primary-50 p-4 text-sm text-primary-700">
        @if ($sheet)
            <x-ui.chip :tone="$sheet->status->color()" dot>{{ $sheet->status->label() }}</x-ui.chip>
        @else
            <x-ui.chip tone="gray" dot>Baru</x-ui.chip>
        @endif
        <span>{{ $nextStep }}</span>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            {{-- Identitas lembar --}}
            <x-ui.card>
                @if ($canEdit)
                    <div class="grid gap-4 sm:grid-cols-3">
                        <flux:select wire:model.live="costCenter" label="Pusat biaya">
                            <flux:select.option value="">— pilih pusat biaya —</flux:select.option>
                            @foreach ($centers as $option)
                                <flux:select.option value="{{ $option->id }}">{{ $option->label() }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:select wire:model.live="serviceType" label="Jenis layanan">
                            <flux:select.option value="">— pilih layanan —</flux:select.option>
                            @foreach ($serviceTypes as $option)
                                <flux:select.option value="{{ $option->id }}">{{ $option->code }} · {{ $option->name }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:input wire:model.live.debounce.500ms="period" type="month" label="Periode (bulan)" :max="now()->format('Y-m')" />
                    </div>
                    <div class="mt-4"><flux:textarea wire:model="notes" label="Catatan (opsional)" rows="2" /></div>
                @else
                    <dl class="grid gap-4 text-sm sm:grid-cols-3">
                        <div><dt class="text-xs text-muted">Pusat biaya</dt><dd class="font-semibold text-ink">{{ $sheet->costCenter->label() }}</dd></div>
                        <div><dt class="text-xs text-muted">Jenis layanan</dt><dd class="font-semibold text-ink">{{ $sheet->serviceType->code }} · {{ $sheet->serviceType->name }}</dd></div>
                        <div><dt class="text-xs text-muted">Periode</dt><dd class="font-semibold text-ink">{{ $sheet->period_start->translatedFormat('d M Y') }} – {{ $sheet->period_end->translatedFormat('d M Y') }}</dd></div>
                    </dl>
                    @if ($sheet->notes)<p class="mt-3 text-sm text-ink-2">Catatan: {{ $sheet->notes }}</p>@endif
                @endif
            </x-ui.card>

            {{-- Baris biaya --}}
            <x-ui.card padding="p-0" class="overflow-hidden">
                <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-3">
                    <div>
                        <h2 class="text-base font-extrabold text-primary-900">Baris biaya</h2>
                        <p class="text-xs text-muted">Biaya langsung dihitung penuh. Biaya bersama dialokasikan: biaya × nilai dasar unit ini ÷ total dasar.</p>
                    </div>
                    @if ($canEdit)
                        <div class="flex flex-wrap gap-2">
                            <flux:button size="sm" icon="plus" wire:click="addDirect">Biaya langsung</flux:button>
                            <flux:button size="sm" icon="plus" wire:click="addShared">Biaya bersama</flux:button>
                            <flux:button size="sm" icon="cube" wire:click="addUsage">Tarik pemakaian barang (U-05C)</flux:button>
                            <flux:button size="sm" icon="clock" wire:click="addOvertime">Tarik lembur disetujui (U-05A)</flux:button>
                            <flux:button size="sm" icon="building-office" wire:click="addDepreciation">Tarik penyusutan (U-05C)</flux:button>
                            <flux:button size="sm" icon="wallet" wire:click="addPayroll">Tarik gaji & tunjangan (penggajian)</flux:button>
                        </div>
                    @endif
                </div>

                @if ($canEdit)
                    @if ($lines === [])
                        <p class="px-5 py-6 text-center text-sm text-muted">Belum ada baris biaya. Tambahkan biaya langsung, biaya bersama, tarik pemakaian barang, tarik lembur disetujui, atau tarik penyusutan aset.</p>
                    @endif
                    <div class="divide-y divide-line">
                        @foreach ($lines as $index => $line)
                            @php($shared = $line['kind'] === 'shared')
                            @php($isUsage = $line['source'] === 'stock_usage')
                            @php($isOvertime = $line['source'] === 'overtime')
                            @php($isDepreciation = $line['source'] === 'depreciation')
                            @php($isPayroll = $line['source'] === 'payroll')
                            <div wire:key="cost-line-{{ $index }}" class="grid gap-3 px-5 py-4 md:grid-cols-12">
                                <div class="flex items-center gap-2 md:col-span-12">
                                    <x-ui.chip :tone="$shared ? 'warning' : ($isUsage || $isOvertime || $isDepreciation || $isPayroll ? 'info' : 'success')">{{ $isUsage || $isOvertime || $isDepreciation || $isPayroll ? \App\Enums\CostLineSource::from($line['source'])->label() : ($shared ? 'Biaya bersama' : 'Biaya langsung') }}</x-ui.chip>
                                    <span class="text-xs text-muted">Baris {{ $index + 1 }}</span>
                                </div>
                                @if ($isDepreciation)
                                    <div class="md:col-span-8">
                                        <flux:input wire:model="lines.{{ $index }}.description" size="sm" label="Uraian" />
                                        <p class="mt-1 text-xs text-muted">
                                            @if ($depreciation === null)
                                                Pilih pusat biaya dan periode dulu.
                                            @elseif ($depreciation->isEmpty())
                                                Belum ada penyusutan aset yang ditetapkan untuk pusat biaya ini pada periode tersebut.
                                            @else
                                                Dari penetapan penyusutan {{ $depreciation->runNumber }}: {{ count($depreciation->assets) }} aset ({{ implode(', ', array_slice($depreciation->assets, 0, 4)) }}{{ count($depreciation->assets) > 4 ? ', …' : '' }}).
                                            @endif
                                        </p>
                                    </div>
                                    <div class="flex items-end justify-between gap-3 md:col-span-4">
                                        <div>
                                            <div class="text-xs text-muted">Penyusutan bulan ini (garis lurus)</div>
                                            <div class="text-base font-semibold tabular-nums text-ink">{{ rupiah($allocations[$index] ?? 0) }}</div>
                                        </div>
                                        <flux:button size="sm" variant="ghost" icon="trash" wire:click="removeLine({{ $index }})">Hapus</flux:button>
                                    </div>
                                @elseif ($isPayroll)
                                    <div class="md:col-span-8">
                                        <flux:input wire:model="lines.{{ $index }}.description" size="sm" label="Uraian" />
                                        <p class="mt-1 text-xs text-muted">
                                            @if ($payroll === null)
                                                Pilih pusat biaya dan periode dulu.
                                            @elseif ($payroll->isEmpty())
                                                Belum ada daftar gaji disetujui yang membebani pusat biaya ini pada periode tersebut.
                                            @else
                                                Dari daftar gaji {{ implode(', ', $payroll->numbers) }}: bagian gaji & tunjangan {{ $payroll->employees }} pegawai (tanpa lembur; lembur ditarik dari rekap RLB-).
                                            @endif
                                        </p>
                                    </div>
                                    <div class="flex items-end justify-between gap-3 md:col-span-4">
                                        <div>
                                            <div class="text-xs text-muted">Gaji & tunjangan bulan ini</div>
                                            <div class="text-base font-semibold tabular-nums text-ink">{{ rupiah($allocations[$index] ?? 0) }}</div>
                                        </div>
                                        <flux:button size="sm" variant="ghost" icon="trash" wire:click="removeLine({{ $index }})">Hapus</flux:button>
                                    </div>
                                @elseif ($isOvertime)
                                    <div class="md:col-span-8">
                                        <flux:input wire:model="lines.{{ $index }}.description" size="sm" label="Uraian" />
                                        <p class="mt-1 text-xs text-muted">
                                            @if ($overtime === null)
                                                Pilih pusat biaya dan periode dulu.
                                            @elseif ($overtime->isEmpty())
                                                Tidak ada rekap lembur yang diteruskan Bagian SDM untuk pusat biaya ini pada periode tersebut.
                                            @else
                                                Dari rekap lembur Bagian SDM {{ implode(', ', $overtime->numbers) }}: {{ $overtime->requests }} lembur, {{ angka($overtime->hours) }} jam.
                                            @endif
                                        </p>
                                    </div>
                                    <div class="flex items-end justify-between gap-3 md:col-span-4">
                                        <div>
                                            <div class="text-xs text-muted">Biaya lembur (jam × tarif)</div>
                                            <div class="text-base font-semibold tabular-nums text-ink">{{ rupiah($allocations[$index] ?? 0) }}</div>
                                        </div>
                                        <flux:button size="sm" variant="ghost" icon="trash" wire:click="removeLine({{ $index }})">Hapus</flux:button>
                                    </div>
                                @elseif ($isUsage)
                                    <div class="md:col-span-8">
                                        <flux:input wire:model="lines.{{ $index }}.description" size="sm" label="Uraian" />
                                        <p class="mt-1 text-xs text-muted">
                                            @if ($usage === null)
                                                Pilih pusat biaya dan periode dulu.
                                            @elseif ($usage->count() === 0)
                                                Tidak ada pemakaian barang di lokasi milik pusat biaya ini pada periode tersebut.
                                            @else
                                                Dihitung ulang dari kartu stok: {{ $usage->count() }} transaksi pemakaian ({{ implode(', ', array_slice($usage->numbers, 0, 4)) }}{{ $usage->count() > 4 ? ', …' : '' }}) di {{ implode(', ', $usage->locations) }}.
                                            @endif
                                        </p>
                                    </div>
                                    <div class="flex items-end justify-between gap-3 md:col-span-4">
                                        <div>
                                            <div class="text-xs text-muted">Nilai pemakaian (jumlah × harga bets)</div>
                                            <div class="text-base font-semibold tabular-nums text-ink">{{ rupiah($allocations[$index] ?? 0) }}</div>
                                        </div>
                                        <flux:button size="sm" variant="ghost" icon="trash" wire:click="removeLine({{ $index }})">Hapus</flux:button>
                                    </div>
                                @else
                                    <div class="md:col-span-4">
                                        <flux:select wire:model="lines.{{ $index }}.sim_account_id" size="sm" label="Akun biaya (opsional)">
                                            <flux:select.option value="">— tanpa akun —</flux:select.option>
                                            @foreach ($accounts as $option)
                                                <flux:select.option value="{{ $option->id }}">{{ $option->label() }}</flux:select.option>
                                            @endforeach
                                        </flux:select>
                                    </div>
                                    <div class="md:col-span-5"><flux:input wire:model="lines.{{ $index }}.description" size="sm" label="Uraian" :placeholder="$shared ? 'mis. Listrik, air & kebersihan gedung' : 'mis. Reagen & BMHP pemeriksaan'" /></div>
                                    <div class="md:col-span-3"><flux:input wire:model.live.debounce.500ms="lines.{{ $index }}.amount" type="number" min="0" step="1" size="sm" :label="$shared ? 'Biaya bersama (Rp)' : 'Nilai (Rp)'" /></div>
                                    @if ($shared)
                                        <div class="md:col-span-4"><flux:input wire:model="lines.{{ $index }}.allocation_base" size="sm" label="Dasar alokasi" placeholder="mis. Luas ruangan (m²)" /></div>
                                        <div class="md:col-span-2"><flux:input wire:model.live.debounce.500ms="lines.{{ $index }}.base_value" type="number" min="0" step="0.01" size="sm" label="Unit ini" /></div>
                                        <div class="md:col-span-2"><flux:input wire:model.live.debounce.500ms="lines.{{ $index }}.base_total" type="number" min="0" step="0.01" size="sm" label="Total dasar" /></div>
                                    @endif
                                    <div @class(['flex items-end justify-between gap-3', 'md:col-span-4' => $shared, 'md:col-span-12' => ! $shared])>
                                        <div>
                                            <div class="text-xs text-muted">{{ $shared ? 'Alokasi ke unit ini' : 'Dibebankan penuh' }}</div>
                                            <div class="text-base font-semibold tabular-nums text-ink">{{ rupiah($allocations[$index] ?? 0) }}</div>
                                        </div>
                                        <flux:button size="sm" variant="ghost" icon="trash" wire:click="removeLine({{ $index }})">Hapus</flux:button>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                                <tr><th class="px-5 py-2.5">Jenis</th><th class="px-4 py-2.5">Uraian &amp; akun</th><th class="px-4 py-2.5">Dasar alokasi</th><th class="px-4 py-2.5 text-right">Biaya</th><th class="px-5 py-2.5 text-right">Dibebankan</th></tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($sheet->lines as $line)
                                    <tr wire:key="cost-line-ro-{{ $line->id }}" class="align-top">
                                        <td class="px-5 py-3"><x-ui.chip :tone="$line->kind === \App\Enums\CostLineKind::Shared ? 'warning' : 'success'">{{ $line->kind->label() }}</x-ui.chip></td>
                                        <td class="px-4 py-3">
                                            <div class="text-ink">{{ $line->description }}</div>
                                            <div class="text-xs text-muted">{{ $line->account?->label() ?? 'Tanpa akun' }} · {{ $line->source->label() }}</div>
                                            @if (! empty($line->source_meta['numbers']))
                                                <div class="font-mono text-[11px] text-muted">{{ implode(', ', (array) $line->source_meta['numbers']) }}</div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-ink-2">
                                            @if ($line->allocation_base)
                                                {{ $line->allocation_base }}: {{ (float) $line->base_value }} dari {{ (float) $line->base_total }}
                                            @else
                                                –
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">{{ rupiah($line->amount) }}</td>
                                        <td class="whitespace-nowrap px-5 py-3 text-right font-semibold tabular-nums text-ink">{{ rupiah($line->allocated_amount) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-ui.card>

            {{-- Volume --}}
            <x-ui.card>
                <h2 class="text-base font-extrabold text-primary-900">Volume layanan</h2>
                @if ($canEdit)
                    <div class="mt-3 grid gap-4 md:grid-cols-2">
                        <flux:radio.group wire:model.live="volumeSource" label="Sumber volume" variant="segmented">
                            <flux:radio value="services" label="Ambil dari U-01" />
                            <flux:radio value="manual" label="Isi manual" />
                        </flux:radio.group>
                        @if ($volumeSource === 'services')
                            <div class="rounded-xl bg-surface p-3 text-sm text-ink-2">
                                @if ($serviceVolume === null)
                                    Pilih jenis layanan dan periode dulu.
                                @else
                                    <strong class="text-ink">{{ $serviceVolume }}</strong> layanan selesai pada bulan ini, dihitung dari kunjungan U-01.
                                @endif
                            </div>
                        @else
                            <div class="grid gap-3 sm:grid-cols-3">
                                <flux:input wire:model.live.debounce.500ms="volume" type="number" min="1" step="1" label="Volume" />
                                <div class="sm:col-span-2"><flux:input wire:model="volumeNote" label="Keterangan sumber" placeholder="mis. Kasus latihan dosen" /></div>
                            </div>
                        @endif
                    </div>
                @else
                    <p class="mt-2 text-sm text-ink-2"><strong class="text-ink">{{ $sheet->volume ?? '–' }}</strong> layanan · {{ $sheet->volume_source?->label() ?? '–' }}@if ($sheet->volume_note) · {{ $sheet->volume_note }}@endif</p>
                @endif
            </x-ui.card>
        </div>

        {{-- Hasil hitung --}}
        <div class="space-y-6">
            <x-ui.card class="xl:sticky xl:top-6">
                <h2 class="text-base font-extrabold text-primary-900">Hasil hitung</h2>
                <dl class="mt-4 space-y-2.5 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-muted">Biaya langsung</dt><dd class="font-semibold tabular-nums text-ink">{{ rupiah($result->direct) }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Alokasi biaya bersama</dt><dd class="font-semibold tabular-nums text-ink">{{ rupiah($result->allocated) }}</dd></div>
                    @if ($result->sharedPool > 0)
                        <div class="-mt-1 text-right text-xs text-muted">dari biaya bersama {{ rupiah($result->sharedPool) }}</div>
                    @endif
                    <div class="flex justify-between gap-3 border-t border-line pt-2.5"><dt class="font-semibold text-ink">Total biaya</dt><dd class="font-semibold tabular-nums text-ink">{{ rupiah($result->total()) }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Volume layanan</dt><dd class="font-semibold tabular-nums text-ink">{{ $result->volume ?? '–' }}</dd></div>
                </dl>
                <div class="mt-4 rounded-xl bg-primary-50 p-4">
                    <div class="text-xs font-semibold uppercase tracking-wide text-primary-700">Biaya per layanan</div>
                    <div class="mt-1 text-2xl font-extrabold tabular-nums text-primary-800">{{ $result->unitCost() !== null ? rupiah($result->unitCost()) : '–' }}</div>
                    <div class="text-xs text-primary-700">(biaya langsung + alokasi) ÷ volume</div>
                </div>
                <dl class="mt-4 space-y-2.5 text-sm">
                    <div class="flex justify-between gap-3">
                        <dt class="text-muted">Tarif umum {{ $sheet !== null && ! $sheet->isDraft() ? '(dibekukan)' : '(berlaku akhir bulan)' }}</dt>
                        <dd class="font-semibold tabular-nums text-ink">{{ $result->tariff !== null ? rupiah($result->tariff) : 'Belum ada' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 border-t border-line pt-2.5">
                        <dt class="font-semibold text-ink">Selisih tarif − biaya</dt>
                        <dd @class(['font-extrabold tabular-nums', 'text-danger-text' => ($result->difference() ?? 0) < 0, 'text-success-text' => ($result->difference() ?? 0) >= 0])>
                            {{ $result->difference() !== null ? rupiah($result->difference()) : '–' }}
                            @if ($result->differencePercent() !== null)<span class="text-xs font-semibold">({{ number_format($result->differencePercent(), 1, ',', '.') }}%)</span>@endif
                        </dd>
                    </div>
                </dl>
                @if (($result->difference() ?? 0) < 0)
                    <p class="mt-3 rounded-xl bg-danger-bg p-3 text-xs text-danger-text">Tarif belum menutup biaya per layanan. Bahan diskusi: efisiensi biaya, volume, atau usulan penyesuaian tarif.</p>
                @endif
                @if ($sheet)
                    <dl class="mt-4 space-y-1 border-t border-line pt-3 text-xs text-muted">
                        <div>Disusun {{ $sheet->preparer?->name ?? '–' }}@if ($preparerRole) ({{ $preparerRole }})@endif</div>
                        @if ($sheet->finalized_at)<div>Final {{ $sheet->finalized_at->translatedFormat('d M Y H:i') }} oleh {{ $sheet->finalizer?->name ?? '–' }}</div>@endif
                    </dl>
                @endif
            </x-ui.card>
        </div>
    </div>
</div>
