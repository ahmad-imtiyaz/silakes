<div>
    <x-ui.page-header :title="'Daftar Gaji '.$payroll->payroll_number" :back="route('sim.finance.payrolls', $workspace)" back-label="Kembali ke Penggajian"
        :description="'Bulan gaji '.$payroll->period->translatedFormat('F Y').' · '.$payroll->employee_count.' pegawai'">
        <x-slot:actions>
            <flux:button icon="printer" :href="route('sim.finance.payroll.print', [$workspace, $payroll->id])" target="_blank">Cetak daftar gaji</flux:button>
            @if ($canPrintSlips)
                <flux:button icon="document-duplicate" :href="route('sim.finance.payroll.slips', [$workspace, $payroll->id])" target="_blank">Cetak semua slip</flux:button>
            @endif
            @if ($canManage)
                <flux:button variant="ghost" icon="x-mark" wire:click="openDialog('cancel-payroll')">Batalkan</flux:button>
                <flux:button icon="arrow-path" wire:click="recalculate">Hitung ulang</flux:button>
                <flux:button variant="primary" icon="paper-airplane" wire:click="submit" wire:confirm="Ajukan daftar gaji {{ $payroll->payroll_number }} ke Pemberi Persetujuan? Angkanya akan dihitung ulang sekali lagi lalu dibekukan.">Ajukan</flux:button>
            @endif
            @if ($canDecide)
                <flux:button variant="danger" icon="arrow-uturn-left" wire:click="openDialog('return-payroll')">Kembalikan</flux:button>
                <flux:button variant="primary" icon="check-badge" wire:click="openDialog('approve-payroll')">Setujui</flux:button>
            @endif
            @if ($canPay)
                <flux:button variant="primary" icon="banknotes" wire:click="pay" wire:confirm="Bayar gaji neto {{ rupiah($payroll->total_net) }} lewat bank (simulasi)? Satu bukti kas keluar dibuat untuk seluruh pegawai.">Bayar gaji</flux:button>
            @endif
            @if ($canRemit)
                <flux:button variant="primary" icon="building-library" wire:click="remit" wire:confirm="Setor potongan {{ rupiah($payroll->deductions()) }} (iuran + pajak latihan) lewat bank (simulasi)?">Setor potongan</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-primary-200 bg-primary-50 p-4 text-sm text-primary-700">
        <x-ui.chip :tone="$payroll->status->color()" dot>{{ $payroll->status->label() }}</x-ui.chip>
        <span>{{ $nextStep }}</span>
    </div>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 2xl:grid-cols-4">
        <x-ui.stat label="Gaji & tunjangan" :value="rupiah($payroll->total_salary)" icon="user-group" :hint="$payroll->employee_count.' pegawai'.($proratedCount > 0 ? ' · '.$proratedCount.' prorata' : '')" />
        <x-ui.stat label="Lembur" :value="rupiah($payroll->total_overtime)" icon="clock" tone="teal" hint="Dari rekap RLB- yang diteruskan" />
        <x-ui.stat label="Potongan" :value="rupiah($payroll->deductions())" icon="minus-circle" tone="warning" :hint="'Iuran '.rupiah($payroll->total_contribution).' · pajak '.rupiah($payroll->total_tax)" />
        <x-ui.stat label="Gaji neto" :value="rupiah($payroll->total_net)" icon="banknotes" tone="success" :hint="'Bruto '.rupiah($payroll->total_gross)" />
    </div>

    <div class="mb-6 grid gap-4 lg:grid-cols-3">
        <x-ui.card padding="p-0" class="overflow-hidden lg:col-span-2">
            <div class="border-b border-line px-5 py-3">
                <h2 class="text-base font-extrabold text-primary-900">Pemeriksaan daftar gaji</h2>
                <p class="text-xs text-muted">PG-2 dan PG-4 memblokir pengajuan. PG-1 hanya peringatan: lembur yang belum diteruskan Bagian SDM tidak ikut dibayar bulan ini. PG-3 informasi prorata.</p>
            </div>
            @if ($checks === [])
                <p class="px-5 py-4 text-sm text-muted">Belum dihitung.</p>
            @else
                <x-finance.checks :checks="$checks" :notes="false" />
            @endif
        </x-ui.card>
        <x-ui.card>
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between gap-3"><dt class="text-muted">Disusun</dt><dd class="text-right text-ink-2">{{ $payroll->preparer?->name ?? '–' }}@if ($roles['preparer'])<br><span class="text-xs text-muted">{{ $roles['preparer'] }}</span>@endif</dd></div>
                @if ($payroll->calculated_at)
                    <div class="flex justify-between gap-3"><dt class="text-muted">Dihitung</dt><dd class="text-ink-2">{{ $payroll->calculated_at->translatedFormat('d M Y H:i') }}</dd></div>
                @endif
                @if ($payroll->submitted_at)
                    <div class="flex justify-between gap-3"><dt class="text-muted">Diajukan</dt><dd class="text-ink-2">{{ $payroll->submitted_at->translatedFormat('d M Y H:i') }}</dd></div>
                @endif
                @if ($payroll->decided_at)
                    <div class="flex justify-between gap-3"><dt class="text-muted">Diputuskan</dt><dd class="text-right text-ink-2">{{ $payroll->decider?->name ?? '–' }}@if ($roles['decider'])<br><span class="text-xs text-muted">{{ $roles['decider'] }}</span>@endif<br><span class="text-xs text-muted">{{ $payroll->decided_at->translatedFormat('d M Y H:i') }}</span></dd></div>
                @endif
                @if ($payroll->decision_note)
                    <div @class(['rounded-lg p-2 text-xs', 'bg-danger-bg text-danger-text' => in_array($payroll->status, [\App\Enums\PayrollStatus::Returned, \App\Enums\PayrollStatus::Cancelled], true), 'bg-surface text-ink-2' => ! in_array($payroll->status, [\App\Enums\PayrollStatus::Returned, \App\Enums\PayrollStatus::Cancelled], true)])>
                        {{ $payroll->status === \App\Enums\PayrollStatus::Cancelled ? 'Alasan pembatalan' : 'Catatan keputusan' }}: {{ $payroll->decision_note }}
                    </div>
                @endif
                @if ($payroll->payment_number)
                    <div class="rounded-lg bg-success-bg p-3 text-success-text">
                        <div class="flex items-center justify-between gap-2"><span class="font-mono font-semibold">{{ $payroll->payment_number }}</span>
                            <a href="{{ route('sim.finance.payroll.voucher', [$workspace, $payroll->id, 'gaji']) }}" target="_blank" class="text-xs font-semibold underline">Cetak</a></div>
                        <div class="text-xs">Gaji neto {{ rupiah($payroll->total_net) }} · {{ $payroll->paid_at?->translatedFormat('d M Y H:i') }}</div>
                    </div>
                @endif
                @if ($payroll->remittance_number)
                    <div class="rounded-lg bg-success-bg p-3 text-success-text">
                        <div class="flex items-center justify-between gap-2"><span class="font-mono font-semibold">{{ $payroll->remittance_number }}</span>
                            <a href="{{ route('sim.finance.payroll.voucher', [$workspace, $payroll->id, 'setoran']) }}" target="_blank" class="text-xs font-semibold underline">Cetak</a></div>
                        <div class="text-xs">Setoran potongan {{ rupiah($payroll->deductions()) }} · {{ $payroll->remitted_at?->translatedFormat('d M Y H:i') }}</div>
                    </div>
                @endif
                <div class="border-t border-line pt-2 text-xs text-muted">Angka latihan dibekukan: iuran {{ angka($settings->contributionRate) }}%, pajak {{ angka($settings->taxRate) }}% di atas {{ rupiah($settings->taxThreshold) }}.</div>
                @if ($payroll->notes)<div class="text-xs text-ink-2">Catatan: {{ $payroll->notes }}</div>@endif
            </dl>
        </x-ui.card>
    </div>

    <x-ui.card padding="p-0" class="mb-6 overflow-hidden">
        <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-3">
            <div>
                <h2 class="text-base font-extrabold text-primary-900">Gaji per pegawai</h2>
                <p class="text-xs text-muted">Data pegawai dibekukan di setiap baris. Baris berlatar kuning dibayar prorata. Slip gaji bisa dicetak setelah daftar gaji disetujui.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <flux:button size="sm" icon="arrow-down-tray" :href="route('sim.finance.payroll.export', [$workspace, $payroll->id, 'xlsx'])">Excel</flux:button>
                <flux:button size="sm" variant="ghost" icon="arrow-down-tray" :href="route('sim.finance.payroll.export', [$workspace, $payroll->id, 'csv'])">CSV</flux:button>
            </div>
        </div>
        @if ($lines->isEmpty())
            <x-ui.empty-state title="Tidak ada pegawai yang digaji" description="Tidak ada pegawai berkelompok gaji atau honorarium yang bekerja di bulan ini." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-[13px]">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-3 py-2.5 pl-5">Pegawai</th>
                            <th class="px-3 py-2.5">Pusat biaya</th>
                            <th class="px-3 py-2.5 text-right">Hari</th>
                            <th class="px-3 py-2.5 text-right">Gaji pokok</th>
                            <th class="px-3 py-2.5 text-right">Tunjangan</th>
                            <th class="px-3 py-2.5 text-right">Gaji & tunj.</th>
                            <th class="px-3 py-2.5 text-right">Lembur</th>
                            <th class="px-3 py-2.5 text-right">Bruto</th>
                            <th class="px-3 py-2.5 text-right">Iuran</th>
                            <th class="px-3 py-2.5 text-right">Pajak</th>
                            <th class="px-3 py-2.5 text-right">Neto</th>
                            @if ($canPrintSlips)<th class="px-3 py-2.5 pr-5"><span class="sr-only">Slip</span></th>@endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($lines as $line)
                            <tr wire:key="payroll-line-{{ $line->id }}" @class(['bg-warning-bg/40' => $line->isProrated()])>
                                <td class="min-w-56 px-3 py-2.5 pl-5">
                                    <div class="font-medium text-ink">{{ $line->employee_name }}</div>
                                    <div class="text-xs text-muted"><span class="font-mono">{{ $line->employee_number }}</span> · {{ $line->profession }}{{ $line->position ? ' · '.$line->position : '' }}</div>
                                    @if ($line->payroll_group !== \App\Enums\PayrollGroup::Salary)
                                        <x-ui.chip :tone="$line->payroll_group->color()" class="mt-1">{{ $line->payroll_group->label() }}</x-ui.chip>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-ink-2">
                                    @foreach ((array) $line->cost_split as $part)
                                        <div>{{ $part['code'] ?? '–' }}@if (count((array) $line->cost_split) > 1) <span class="text-xs text-muted">({{ $part['days'] ?? 0 }} hari)</span>@endif</div>
                                    @endforeach
                                </td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-right tabular-nums">{{ $line->days_paid }}/{{ $line->days_in_month }}</td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-right tabular-nums text-ink-2">{{ rupiah($line->base_salary) }}</td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-right tabular-nums text-ink-2">{{ (float) $line->allowance > 0 ? rupiah($line->allowance) : '–' }}</td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-right tabular-nums">{{ rupiah($line->salary_amount) }}</td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-right tabular-nums">
                                    @if ((float) $line->overtime > 0)
                                        {{ rupiah($line->overtime) }}
                                        <div class="font-mono text-[11px] text-muted">{{ implode(', ', $line->overtimeRecaps()) }}</div>
                                    @else
                                        <span class="text-muted">–</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-right tabular-nums">{{ rupiah($line->gross) }}</td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-right tabular-nums text-ink-2">{{ (float) $line->contribution > 0 ? rupiah($line->contribution) : '–' }}</td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-right tabular-nums text-ink-2">{{ (float) $line->tax > 0 ? rupiah($line->tax) : '–' }}</td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-right font-semibold tabular-nums text-ink">{{ rupiah($line->net) }}</td>
                                @if ($canPrintSlips)
                                    <td class="whitespace-nowrap px-3 py-2.5 pr-5 text-right"><flux:button size="xs" variant="ghost" icon="printer" :href="route('sim.finance.payroll.slips', [$workspace, $payroll->id, 'baris' => $line->id])" target="_blank">Slip</flux:button></td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t-2 border-line bg-surface font-semibold">
                        <tr>
                            <td colspan="5" class="px-3 py-2.5 pl-5 text-right">Jumlah</td>
                            <td class="whitespace-nowrap px-3 py-2.5 text-right tabular-nums">{{ rupiah($payroll->total_salary) }}</td>
                            <td class="whitespace-nowrap px-3 py-2.5 text-right tabular-nums">{{ rupiah($payroll->total_overtime) }}</td>
                            <td class="whitespace-nowrap px-3 py-2.5 text-right tabular-nums">{{ rupiah($payroll->total_gross) }}</td>
                            <td class="whitespace-nowrap px-3 py-2.5 text-right tabular-nums">{{ rupiah($payroll->total_contribution) }}</td>
                            <td class="whitespace-nowrap px-3 py-2.5 text-right tabular-nums">{{ rupiah($payroll->total_tax) }}</td>
                            <td class="whitespace-nowrap px-3 py-2.5 text-right tabular-nums">{{ rupiah($payroll->total_net) }}</td>
                            @if ($canPrintSlips)<td></td>@endif
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </x-ui.card>

    <div class="grid gap-4 lg:grid-cols-3">
        <x-ui.card padding="p-0" class="overflow-hidden lg:col-span-2">
            <div class="border-b border-line px-5 py-3">
                <h2 class="text-base font-extrabold text-primary-900">Beban per pusat biaya</h2>
                <p class="text-xs text-muted">Gaji dibagi menurut hari di setiap pusat biaya (ikut mutasi); lembur ke pusat biaya rekapnya. Lembar biaya U-05B menarik bagian gaji & tunjangan saja, lembur ditarik terpisah dari rekap RLB-.</p>
            </div>
            @if ($recap === [])
                <p class="px-5 py-4 text-sm text-muted">Belum ada beban.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr><th class="px-5 py-2.5">Pusat biaya</th><th class="px-4 py-2.5 text-right">Pegawai</th><th class="px-4 py-2.5 text-right">Gaji & tunjangan</th><th class="px-4 py-2.5 text-right">Lembur</th><th class="px-5 py-2.5 text-right">Jumlah beban</th></tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($recap as $row)
                                <tr>
                                    <td class="px-5 py-2.5 text-ink"><span class="font-mono text-xs text-muted">{{ $row['code'] ?? '–' }}</span> {{ $row['name'] }}</td>
                                    <td class="px-4 py-2.5 text-right tabular-nums">{{ $row['employees'] }}</td>
                                    <td class="whitespace-nowrap px-4 py-2.5 text-right tabular-nums">{{ rupiah($row['salary']) }}</td>
                                    <td class="whitespace-nowrap px-4 py-2.5 text-right tabular-nums">{{ $row['overtime'] > 0 ? rupiah($row['overtime']) : '–' }}</td>
                                    <td class="whitespace-nowrap px-5 py-2.5 text-right font-semibold tabular-nums">{{ rupiah($row['total']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="border-t-2 border-line bg-surface font-semibold">
                            <tr><td colspan="2" class="px-5 py-2.5 text-right">Jumlah</td><td class="px-4 py-2.5 text-right tabular-nums">{{ rupiah($payroll->total_salary) }}</td><td class="px-4 py-2.5 text-right tabular-nums">{{ rupiah($payroll->total_overtime) }}</td><td class="px-5 py-2.5 text-right tabular-nums">{{ rupiah($payroll->total_gross) }}</td></tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </x-ui.card>
        @if ($canSeeJournals)
            <x-ui.card>
                <h2 class="text-base font-extrabold text-primary-900">Jurnal</h2>
                <p class="mb-3 text-xs text-muted">Beban gaji dijurnal setelah disetujui, pembayaran dan setoran setelah dicatat. Usulkan dan posting di menu Jurnal.</p>
                @forelse ($journals as $journal)
                    <a href="{{ route('sim.finance.journal', [$workspace, $journal->id]) }}" wire:navigate class="mb-2 flex items-center justify-between gap-2 rounded-lg border border-line px-3 py-2 text-sm hover:bg-primary-50">
                        <span><span class="font-mono font-semibold text-primary">{{ $journal->label() }}</span> <span class="text-xs text-muted">{{ $journal->source_type?->label() }}</span></span>
                        <x-ui.chip :tone="$journal->status->color()">{{ $journal->status->label() }}</x-ui.chip>
                    </a>
                @empty
                    <p class="text-sm text-muted">Belum ada jurnal untuk daftar gaji ini.</p>
                @endforelse
            </x-ui.card>
        @endif
    </div>

    @if ($canManage)
        <flux:modal name="cancel-payroll" class="w-full max-w-md">
            <form wire:submit="cancel" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Batalkan daftar gaji</h2>
                    <p class="text-sm text-muted">{{ $payroll->payroll_number }} tetap tersimpan sebagai jejak. Bulan {{ $payroll->period->translatedFormat('F Y') }} bisa disusun ulang dengan nomor berikutnya.</p>
                </div>
                <flux:textarea wire:model="reason" label="Alasan pembatalan" rows="3" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="danger">Batalkan daftar gaji</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif

    @if ($canDecide)
        <flux:modal name="approve-payroll" class="w-full max-w-md">
            <form wire:submit="approve" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Setujui daftar gaji</h2>
                    <p class="text-sm text-muted">Beban gaji {{ rupiah($payroll->total_gross) }} diakui dan Bagian Keuangan bisa membayar gaji neto {{ rupiah($payroll->total_net) }}.</p>
                </div>
                <flux:textarea wire:model="reason" label="Catatan (boleh dikosongkan)" rows="2" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Setujui</flux:button>
                </div>
            </form>
        </flux:modal>
        <flux:modal name="return-payroll" class="w-full max-w-md">
            <form wire:submit="returnPayroll" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Kembalikan daftar gaji</h2>
                    <p class="text-sm text-muted">Bagian Keuangan memperbaiki penyebabnya, menghitung ulang, lalu mengajukan lagi.</p>
                </div>
                <flux:textarea wire:model="reason" label="Alasan pengembalian" rows="3" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="danger">Kembalikan</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
