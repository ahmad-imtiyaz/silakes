<div>
    <x-ui.page-header title="Laporan Keuangan" description="Empat laporan bulanan dihitung dari jurnal yang sudah diposting: neraca saldo, laba rugi, neraca, dan arus kas. Setelah pemeriksaan LK-1–LK-8 lolos, Bagian Keuangan mengajukan, lalu Pemberi Persetujuan menetapkan. Penetapan menutup buku bulan itu dan membekukan angkanya.">
        <x-slot:actions>
            <flux:button variant="ghost" icon="book-open" :href="route('sim.finance.ledger', $workspace)" wire:navigate>Buku Besar</flux:button>
            @if ($ready)
                <flux:button variant="ghost" icon="printer" :href="route('sim.finance.statements.print', [$workspace, $month])" target="_blank">Cetak</flux:button>
                <flux:button variant="ghost" icon="arrow-down-tray" :href="route('sim.finance.statements.export', [$workspace, $month, 'xlsx'])">Excel (4 lembar)</flux:button>
                <flux:button variant="ghost" icon="arrow-down-tray" :href="route('sim.finance.statements.export', [$workspace, $month, 'csv'])">CSV</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @if (! $ready)
        <x-ui.card>
            <x-ui.empty-state title="Laporan keuangan belum tersedia di ruang ini" image="kosong-data"
                description="Ruang simulasi ini dimuat sebelum fitur jurnal ada, atau bukan ruang rumah sakit. Minta dosen mengarsipkan lalu me-reset ruang ini." />
        </x-ui.card>
    @else
        <div class="mb-5 flex flex-wrap items-end gap-4">
            <flux:select wire:model.live="month" label="Bulan laporan" class="max-w-56">
                @foreach ($months as $value => $label)
                    <flux:select.option :value="$value">{{ $label }}</flux:select.option>
                @endforeach
            </flux:select>
            <div class="flex items-center gap-2 pb-1.5">
                <x-ui.chip :tone="$status->color()">{{ $statusLabel }}</x-ui.chip>
                @if ($row?->statement_number)
                    <span class="font-mono text-sm font-semibold text-ink">{{ $row->statement_number }}</span>
                @endif
            </div>
            @if ($canDecide)
                <div class="ml-auto flex gap-2">
                    <flux:button icon="arrow-uturn-left" wire:click="openDecision('return-statements')">Kembalikan</flux:button>
                    <flux:button variant="primary" icon="lock-closed" wire:click="openDecision('approve-statements')">Tetapkan & tutup buku</flux:button>
                </div>
            @endif
        </div>

        <div wire:loading.delay class="mb-3 h-1 w-full animate-pulse rounded bg-primary-200"></div>

        @if ($current)
            <div class="mb-5 flex items-start gap-3 rounded-2xl border border-warning/40 bg-warning-bg p-4 text-sm text-warning-text">
                <flux:icon.clock class="size-5 shrink-0" />
                <span><strong>Laporan sementara.</strong> Bulan berjalan belum berakhir; angkanya masih berubah setiap ada jurnal baru. Penetapan dilakukan setelah bulan berakhir.</span>
            </div>
        @elseif ($status === \App\Enums\AccountingPeriodStatus::Closed)
            <div class="mb-5 flex items-start gap-3 rounded-2xl border border-success/40 bg-success-bg p-4 text-sm text-success-text">
                <flux:icon.lock-closed class="size-5 shrink-0" />
                <span>Ditetapkan {{ $row->decided_at?->translatedFormat('d M Y H:i') }} oleh {{ $row->decider?->name ?? '–' }}{{ $roles['decider'] ? ' ('.$roles['decider'].')' : '' }}. Angka di bawah dibaca dari laporan yang dibekukan; jurnal sesudahnya masuk bulan terbuka berikutnya.{{ $row->decision_note ? ' Catatan: '.$row->decision_note : '' }}</span>
            </div>
        @elseif ($status === \App\Enums\AccountingPeriodStatus::Submitted)
            <div class="mb-5 flex items-start gap-3 rounded-2xl border border-primary-200 bg-primary-50 p-4 text-sm text-primary-800">
                <flux:icon.bell-alert class="size-5 shrink-0" />
                <span>Diajukan {{ $row->submitted_at?->translatedFormat('d M Y H:i') }}{{ $roles['submitter'] ? ' oleh '.$roles['submitter'] : '' }}. Menunggu Pemberi Persetujuan menetapkan atau mengembalikan. Selama diajukan, jurnal bulan ini ditahan.</span>
            </div>
        @elseif ($row?->decision_note)
            <div class="mb-5 flex items-start gap-3 rounded-2xl border border-danger/40 bg-danger-bg p-4 text-sm text-danger-text">
                <flux:icon.arrow-uturn-left class="size-5 shrink-0" />
                <span><strong>Dikembalikan Pemberi Persetujuan:</strong> {{ $row->decision_note }}</span>
            </div>
        @endif

        <div class="mb-6 grid gap-4 sm:grid-cols-2 2xl:grid-cols-4">
            <x-ui.stat label="Pendapatan bulan ini" :value="rupiah($set->income['total_revenue'] ?? 0)" icon="arrow-trending-up" tone="success" hint="Akun 4.x" />
            <x-ui.stat label="Beban bulan ini" :value="rupiah($set->income['total_expense'] ?? 0)" icon="arrow-trending-down" tone="danger" hint="Akun 5.x" />
            <x-ui.stat :label="$set->surplus() >= 0 ? 'Surplus' : 'Defisit'" :value="rupiah(abs($set->surplus()))" icon="scale" :tone="$set->surplus() >= 0 ? 'success' : 'warning'" hint="Pendapatan − beban" />
            <x-ui.stat label="Jumlah aset" :value="rupiah($set->balance['total_assets'] ?? 0)" icon="building-library" tone="sky" :hint="($set->balance['balanced'] ?? false) ? 'Neraca seimbang' : 'Neraca belum seimbang'" />
        </div>

        <div class="mb-6 grid gap-4 xl:grid-cols-3">
            <x-ui.card class="xl:col-span-2">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-extrabold text-primary-900">Pemeriksaan LK-1–LK-8</h2>
                        <p class="text-xs text-muted">{{ $status === \App\Enums\AccountingPeriodStatus::Open ? 'Dihitung langsung dari buku besar.' : 'Hasil yang dibekukan saat diajukan, beserta catatannya.' }} Yang memblokir harus dibereskan; peringatan wajib diberi catatan sebelum diajukan.</p>
                    </div>
                </div>
                <x-finance.checks :checks="$checks" />
                @if ($canSubmit)
                    @php($warnings = collect($checks)->filter(fn ($check) => $check->warns()))
                    @if ($warnings->isNotEmpty())
                        <div class="mt-4 space-y-3 border-t border-line pt-4">
                            @foreach ($warnings as $check)
                                <flux:textarea wire:model="notes.{{ $check->code }}" rows="2" :label="'Catatan untuk '.$check->code.' ('.$check->title.')'" placeholder="Jelaskan mengapa peringatan ini bisa diterima" />
                            @endforeach
                        </div>
                    @endif
                    <div class="mt-4 flex justify-end">
                        <flux:button variant="primary" icon="paper-airplane" wire:click="submit" :disabled="$blocking">Ajukan penetapan</flux:button>
                    </div>
                    @if ($blocking)
                        <p class="mt-2 text-right text-xs text-danger-text">Masih ada pemeriksaan yang memblokir. Bereskan dulu di menu Jurnal.</p>
                    @endif
                @endif
            </x-ui.card>
            <x-ui.card>
                <h2 class="text-base font-extrabold text-primary-900">Laba rugi ≠ realisasi anggaran</h2>
                <p class="mt-2 text-sm text-ink-2">Laba rugi memakai <strong>basis akrual sederhana</strong>: pendapatan diakui saat tagihan final, beban saat tagihan pemasok, daftar gaji, atau penyusutan ditetapkan.</p>
                <p class="mt-2 text-sm text-ink-2">Realisasi anggaran di menu Rencana Anggaran dicatat <strong>saat dibayar</strong>, jadi angkanya boleh berbeda.</p>
                <p class="mt-2 text-sm text-ink-2">Persediaan tidak dicatat di neraca (metode pembelian): belanja barang langsung menjadi beban.</p>
            </x-ui.card>
        </div>

        <div class="mb-4 inline-flex flex-wrap rounded-xl border border-line bg-white p-1" role="tablist">
            @foreach (\App\Simulation\Ledger\Statements\StatementReports::KEYS as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                    @class(['inline-flex min-h-9 items-center gap-2 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $tab === $key, 'text-ink-2 hover:bg-primary-50' => $tab !== $key])>
                    {{ $label }}
                </button>
            @endforeach
        </div>

        @foreach ($table->sections as $section)
            <x-ui.card padding="p-0" class="mb-5 overflow-hidden">
                <x-finance.report-section :section="$section" />
            </x-ui.card>
        @endforeach

        @if ($tab === 'neraca')
            <p class="-mt-2 mb-5 text-xs {{ ($set->balance['balanced'] ?? false) ? 'text-success-text' : 'text-danger-text' }}">
                Aset {{ rupiah($set->balance['total_assets'] ?? 0) }} {{ ($set->balance['balanced'] ?? false) ? '=' : '≠' }} kewajiban + ekuitas {{ rupiah($set->balance['total_liabilities_equity'] ?? 0) }}.
            </p>
        @elseif ($tab === 'arus-kas')
            <p class="-mt-2 mb-5 text-xs {{ ($set->cashFlow['matches'] ?? false) ? 'text-success-text' : 'text-danger-text' }}">
                Saldo akhir arus kas {{ rupiah($set->cashFlow['closing'] ?? 0) }} {{ ($set->cashFlow['matches'] ?? false) ? 'sama dengan' : 'berbeda dari' }} kas & bank di neraca {{ rupiah($set->cashFlow['balance_sheet_cash'] ?? 0) }}.
            </p>
        @endif

        <x-ui.card padding="p-0" class="overflow-hidden">
            <div class="border-b border-line px-5 py-3">
                <h2 class="text-base font-extrabold text-primary-900">Laporan yang sudah ditetapkan</h2>
            </div>
            @if ($finals->isEmpty())
                <x-ui.empty-state title="Belum ada laporan yang ditetapkan" image="kosong-data" description="Tutup buku dilakukan berurutan, mulai dari bulan saldo awal." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-surface text-left text-xs uppercase tracking-wide text-muted">
                            <tr><th class="px-5 py-2.5">Nomor</th><th class="px-3 py-2.5">Bulan</th><th class="px-3 py-2.5">Ditetapkan</th><th class="px-3 py-2.5 text-right">Surplus/defisit</th><th class="px-5 py-2.5 text-right">Jumlah aset</th></tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($finals as $final)
                                <tr wire:key="final-{{ $final->id }}" class="hover:bg-surface">
                                    <td class="px-5 py-2.5"><button type="button" wire:click="$set('month', '{{ $final->period }}')" class="font-mono font-semibold text-primary hover:underline">{{ $final->statement_number }}</button></td>
                                    <td class="px-3 py-2.5">{{ \App\Simulation\Ledger\LedgerReports::monthLabel($final->period) }}</td>
                                    <td class="px-3 py-2.5">{{ $final->decided_at?->translatedFormat('d M Y H:i') }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ rupiah($final->statements['income']['surplus'] ?? 0) }}</td>
                                    <td class="px-5 py-2.5 text-right tabular-nums">{{ rupiah($final->statements['balance']['total_assets'] ?? 0) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>

        @if ($canDecide)
            <flux:modal name="approve-statements" class="w-full max-w-md">
                <form wire:submit="approve" class="space-y-4">
                    <div>
                        <flux:heading size="lg">Tetapkan laporan {{ $months[$month] ?? $month }}</flux:heading>
                        <flux:text class="mt-1">Angka dibekukan sebagai {{ 'LKB-'.$month }} dan buku bulan ini ditutup. Jurnal dokumen sesudahnya masuk awal bulan terbuka berikutnya (ditandai terlambat).</flux:text>
                    </div>
                    <flux:textarea wire:model="decisionNote" label="Catatan (opsional)" rows="2" />
                    <div class="flex justify-end gap-2">
                        <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                        <flux:button type="submit" variant="primary">Tetapkan</flux:button>
                    </div>
                </form>
            </flux:modal>
            <flux:modal name="return-statements" class="w-full max-w-md">
                <form wire:submit="returnStatements" class="space-y-4">
                    <div>
                        <flux:heading size="lg">Kembalikan laporan</flux:heading>
                        <flux:text class="mt-1">Bagian Keuangan memperbaiki jurnal atau catatannya, lalu mengajukan lagi.</flux:text>
                    </div>
                    <flux:textarea wire:model="decisionNote" label="Alasan pengembalian" rows="3" />
                    <div class="flex justify-end gap-2">
                        <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                        <flux:button type="submit" variant="danger">Kembalikan</flux:button>
                    </div>
                </form>
            </flux:modal>
        @endif
    @endif
</div>
