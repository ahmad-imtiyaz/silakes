<div>
    <x-ui.page-header title="Penggajian" description="Daftar gaji bulanan disusun dari data pegawai SDM (gaji pokok, tunjangan, mulai kerja, mutasi, akhir masa kerja) dan rekap lembur yang sudah diteruskan Bagian SDM. Alurnya: susun → ajukan → Pemberi Persetujuan menyetujui → bayar → setor potongan.">
        <x-slot:actions>
            <flux:button variant="ghost" icon="book-open" :href="route('sim.finance.journals', $workspace)" wire:navigate>Jurnal</flux:button>
            @if ($ready && $canManage)
                <flux:button variant="primary" icon="plus" wire:click="openPrepare">Susun daftar gaji</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @if (! $ready)
        <x-ui.card>
            <x-ui.empty-state title="Penggajian belum tersedia di ruang ini" image="kosong-data"
                description="Ruang simulasi ini dimuat sebelum fitur penggajian ada, atau bukan ruang rumah sakit. Minta dosen mengarsipkan lalu me-reset ruang ini." />
        </x-ui.card>
    @else
        <div class="mb-6 grid gap-4 sm:grid-cols-2 2xl:grid-cols-4">
            <x-ui.stat label="Daftar gaji" :value="$stats['active']" icon="document-text" hint="Tanpa yang dibatalkan" />
            <x-ui.stat label="Menunggu persetujuan" :value="$stats['waiting']" icon="clock" tone="warning" hint="Diputuskan Pemberi Persetujuan" />
            <x-ui.stat label="Disetujui, belum dibayar" :value="$stats['unpaid']" icon="banknotes" tone="sky" hint="Dibayar Bagian Keuangan (BKK-)" />
            <x-ui.stat label="Potongan belum disetor" :value="rupiah($stats['unremitted'])" icon="arrow-up-right" :tone="$stats['unremitted'] > 0 ? 'danger' : 'success'" hint="Iuran + pajak latihan dari gaji yang sudah dibayar" />
        </div>

        @if ($stats['waiting'] > 0 && $canApprove)
            <div class="mb-5 flex items-center gap-3 rounded-2xl border border-primary-200 bg-primary-50 p-4 text-sm text-primary-800">
                <flux:icon.bell-alert class="size-5 shrink-0" />
                <span>{{ $stats['waiting'] }} daftar gaji menunggu keputusan Anda. Buka daftar gaji berstatus <strong>Menunggu persetujuan</strong> untuk menyetujui atau mengembalikannya.</span>
            </div>
        @endif

        <div class="mb-6 grid gap-4 lg:grid-cols-3">
            <x-ui.card class="lg:col-span-2">
                <h2 class="text-base font-extrabold text-primary-900">Cara menghitung gaji satu pegawai</h2>
                <p class="mb-3 text-xs text-muted">Angka latihan dari paket data, bukan aturan pajak atau iuran resmi. Persentase dan batas dibekukan di daftar gaji saat dihitung.</p>
                <ol class="space-y-1.5 text-sm text-ink-2">
                    <li><span class="font-semibold text-ink">Hari dibayar</span> = hari kalender sejak mulai kerja sampai akhir masa kerja di bulan itu. Prorata = hari dibayar ÷ jumlah hari bulan itu.</li>
                    <li><span class="font-semibold text-ink">Gaji & tunjangan</span> = (gaji pokok + tunjangan tetap) × prorata, dibulatkan ke rupiah.</li>
                    <li><span class="font-semibold text-ink">Lembur</span> = lembur pegawai di rekap <span class="font-mono">RLB-</span> bulan itu yang sudah diteruskan Bagian SDM.</li>
                    <li><span class="font-semibold text-ink">Bruto</span> = gaji & tunjangan + lembur.</li>
                    <li><span class="font-semibold text-ink">Iuran latihan</span> = {{ angka($settings->contributionRate) }}% × gaji & tunjangan (hanya kelompok <em>Gaji</em>).</li>
                    <li><span class="font-semibold text-ink">Pajak latihan</span> = {{ angka($settings->taxRate) }}% × (bruto − {{ rupiah($settings->taxThreshold) }}) bila hasilnya positif.</li>
                    <li><span class="font-semibold text-ink">Neto</span> = bruto − iuran − pajak latihan.</li>
                </ol>
            </x-ui.card>
            <x-ui.card>
                <h2 class="text-base font-extrabold text-primary-900">Siapa yang digaji</h2>
                <ul class="mt-2 space-y-1.5 text-sm text-ink-2">
                    <li><x-ui.chip tone="info">Gaji</x-ui.chip> pegawai tetap & kontrak: gaji pokok + tunjangan, kena iuran.</li>
                    <li><x-ui.chip tone="teal">Honorarium</x-ui.chip> tenaga honorer: honor tetap, tanpa tunjangan dan iuran.</li>
                    <li><x-ui.chip tone="gray">Tidak digaji</x-ui.chip> dokter mitra: jasa medis tidak dihitung di latihan ini.</li>
                </ul>
                <p class="mt-3 text-xs text-muted">Gaji pokok, tunjangan, dan kelompok penggajian diubah Bagian SDM di menu Data Pegawai & Organisasi.</p>
            </x-ui.card>
        </div>

        <x-ui.card padding="p-0" class="overflow-hidden">
            <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-3">
                <div>
                    <h2 class="text-base font-extrabold text-primary-900">Daftar gaji</h2>
                    <p class="text-xs text-muted">Satu daftar gaji per bulan. Daftar yang dibatalkan tetap tersimpan; bulan itu bisa disusun ulang dengan nomor berikutnya.</p>
                    @unless ($canManage || $canApprove)
                        <p class="mt-1 text-xs font-semibold text-muted">Mode lihat. Daftar gaji disusun Bagian Keuangan dan disetujui Pemberi Persetujuan.</p>
                    @endunless
                </div>
                <div class="w-52">
                    <flux:select wire:model.live="status" size="sm" aria-label="Status daftar gaji">
                        <flux:select.option value="">Semua status</flux:select.option>
                        @foreach ($statuses as $option)
                            <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>
            </div>
            @if ($payrolls->isEmpty())
                <x-ui.empty-state title="Belum ada daftar gaji" image="kosong-data"
                    :description="$status !== '' ? 'Tidak ada daftar gaji dengan status ini.' : 'Bagian Keuangan menyusun daftar gaji bulan lalu lebih dulu. Pastikan rekap lembur bulan itu sudah diteruskan Bagian SDM agar lemburnya ikut dibayar.'">
                    @if ($canManage && $status === '')
                        <flux:button variant="primary" icon="plus" wire:click="openPrepare">Susun daftar gaji</flux:button>
                    @endif
                </x-ui.empty-state>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5">Nomor</th>
                                <th class="px-4 py-2.5">Bulan gaji</th>
                                <th class="px-4 py-2.5">Status</th>
                                <th class="px-4 py-2.5 text-right">Pegawai</th>
                                <th class="px-4 py-2.5 text-right">Bruto</th>
                                <th class="px-4 py-2.5 text-right">Potongan</th>
                                <th class="px-4 py-2.5 text-right">Neto</th>
                                <th class="px-5 py-2.5">Bukti kas keluar</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($payrolls as $payroll)
                                <tr wire:key="payroll-{{ $payroll->id }}" @class(['text-muted' => $payroll->status === \App\Enums\PayrollStatus::Cancelled])>
                                    <td class="whitespace-nowrap px-5 py-3"><a href="{{ route('sim.finance.payroll', [$workspace, $payroll->id]) }}" wire:navigate class="font-mono font-semibold text-primary hover:underline">{{ $payroll->payroll_number }}</a></td>
                                    <td class="whitespace-nowrap px-4 py-3 text-ink">{{ $payroll->period->translatedFormat('F Y') }}</td>
                                    <td class="px-4 py-3"><x-ui.chip :tone="$payroll->status->color()" dot>{{ $payroll->status->label() }}</x-ui.chip></td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ $payroll->employee_count }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">{{ rupiah($payroll->total_gross) }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">{{ rupiah($payroll->deductions()) }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums text-ink">{{ rupiah($payroll->total_net) }}</td>
                                    <td class="whitespace-nowrap px-5 py-3 text-xs">
                                        @if ($payroll->payment_number)
                                            <div><span class="text-muted">Gaji</span> <span class="font-mono text-ink">{{ $payroll->payment_number }}</span></div>
                                        @endif
                                        @if ($payroll->remittance_number)
                                            <div><span class="text-muted">Setoran</span> <span class="font-mono text-ink">{{ $payroll->remittance_number }}</span></div>
                                        @elseif ($payroll->status === \App\Enums\PayrollStatus::Paid && $payroll->deductions() > 0)
                                            <div class="text-danger-text">Potongan belum disetor</div>
                                        @endif
                                        @if (! $payroll->payment_number)<span class="text-muted">–</span>@endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>

        @if ($canManage)
            <flux:modal name="prepare-payroll" class="w-full max-w-md">
                <form wire:submit="prepare" class="space-y-4">
                    <div>
                        <h2 class="text-lg font-extrabold text-primary-900">Susun daftar gaji</h2>
                        <p class="text-sm text-muted">Aplikasi langsung menghitung gaji setiap pegawai untuk bulan yang dipilih. Selama masih draf, angkanya bisa dihitung ulang (mis. setelah rekap lembur diteruskan).</p>
                    </div>
                    <flux:select wire:model="period" label="Bulan gaji">
                        @foreach ($months as $value => $label)
                            <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:textarea wire:model="notes" label="Catatan (boleh dikosongkan)" rows="2" />
                    <div class="flex justify-end gap-2">
                        <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                        <flux:button type="submit" variant="primary">Susun</flux:button>
                    </div>
                </form>
            </flux:modal>
        @endif
    @endif
</div>
