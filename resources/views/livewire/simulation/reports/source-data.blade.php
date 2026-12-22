@php
    use App\Simulation\Reports\OperationalStats;
@endphp

<div>
    <x-ui.page-header title="Data sumber" description="Baris-baris data yang membentuk angka di dasbor dan rekap, dengan saringan yang sama. Jumlah baris di sini sama dengan angka di dasbor.">
        <x-slot:actions>
            <flux:button icon="chart-bar" :href="route('sim.reports.dashboard', [$workspace, ...$this->filterParams()])" wire:navigate>Kembali ke dasbor</flux:button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-5 inline-flex flex-wrap rounded-xl border border-line bg-white p-1" role="tablist">
        @foreach ($tabs as $key => $label)
            <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $tab === $key, 'text-ink-2 hover:bg-primary-50' => $tab !== $key])>{{ $label }}</button>
        @endforeach
    </div>

    <x-sim.report-filters :units="$this->filterUnits" :payers="$this->filterPayers" :preset="$preset" :unit-and-payer="$tab !== 'rawat-inap'" />

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-5 py-3">
            <p class="text-sm text-ink-2">
                <strong class="text-ink">{{ number_format($rows->total(), 0, ',', '.') }}</strong> baris · {{ $filtersObject->periodLabel() }}
                @foreach ($totals as $label => $value)
                    · {{ $label }} <strong class="text-ink">{{ $value }}</strong>
                @endforeach
            </p>
            @if ($tab === 'rawat-inap')<p class="text-xs text-muted">Admisi yang dirawat di dalam periode (semua unit & penjamin).</p>@endif
        </div>
        <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>

        @if ($rows->isEmpty())
            <x-ui.empty-state title="Tidak ada data" description="Tidak ada baris yang cocok dengan saringan ini. Ubah periode, unit, atau penjamin." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    @if ($tab === 'kunjungan')
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr><th class="px-5 py-2.5">Kunjungan</th><th class="px-5 py-2.5">Pasien</th><th class="px-5 py-2.5">Unit · jenis</th><th class="px-5 py-2.5">Penjamin</th><th class="px-5 py-2.5">Daftar</th><th class="px-5 py-2.5 text-right">Tunggu</th><th class="px-5 py-2.5">Status</th></tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($rows as $visit)
                                <tr wire:key="v-{{ $visit->id }}">
                                    <td class="px-5 py-2.5 font-mono text-xs whitespace-nowrap">{{ $visit->visit_number }}</td>
                                    <td class="px-5 py-2.5"><x-sim.patient :patient="$visit->patient" /></td>
                                    <td class="px-5 py-2.5 text-ink-2">{{ $visit->serviceUnit->name }}<div class="text-xs text-muted">{{ $visit->visit_type->label() }}</div></td>
                                    <td class="px-5 py-2.5 text-ink-2">{{ $visit->payer->name }}</td>
                                    <td class="px-5 py-2.5 whitespace-nowrap text-xs text-muted">{{ $visit->registered_at->translatedFormat('d M Y H:i') }}</td>
                                    <td class="px-5 py-2.5 text-right tabular-nums whitespace-nowrap">{{ $visit->started_at ? OperationalStats::waitMinutes($visit).' menit' : '–' }}</td>
                                    <td class="px-5 py-2.5"><x-ui.chip :tone="$visit->status->color()">{{ $visit->status->label() }}</x-ui.chip></td>
                                </tr>
                            @endforeach
                        </tbody>
                    @elseif ($tab === 'rawat-inap')
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr><th class="px-5 py-2.5">Pasien</th><th class="px-5 py-2.5">Tempat tidur</th><th class="px-5 py-2.5">Masuk</th><th class="px-5 py-2.5">Pulang</th><th class="px-5 py-2.5 text-right">Lama dirawat</th><th class="px-5 py-2.5 text-right">Hari perawatan di periode</th><th class="px-5 py-2.5">Cara pulang</th></tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($rows as $admission)
                                <tr wire:key="a-{{ $admission->id }}">
                                    <td class="px-5 py-2.5"><x-sim.patient :patient="$admission->visit->patient" /><div class="font-mono text-xs whitespace-nowrap text-muted">{{ $admission->visit->visit_number }}</div></td>
                                    <td class="px-5 py-2.5 text-ink-2">{{ $admission->occupancies->map(fn ($o) => $o->bed?->code)->filter()->implode(' → ') }}</td>
                                    <td class="px-5 py-2.5 whitespace-nowrap text-xs text-muted">{{ $admission->admitted_at->translatedFormat('d M Y H:i') }}</td>
                                    <td class="px-5 py-2.5 whitespace-nowrap text-xs text-muted">{{ $admission->discharged_at?->translatedFormat('d M Y H:i') ?? 'Masih dirawat' }}</td>
                                    <td class="px-5 py-2.5 text-right tabular-nums">{{ $admission->discharged_at ? OperationalStats::lengthOfStay($admission->admitted_at, $admission->discharged_at).' hari' : '–' }}</td>
                                    <td class="px-5 py-2.5 text-right tabular-nums">{{ OperationalStats::patientDaysWithin($admission->admitted_at, $admission->discharged_at, $filtersObject) }}</td>
                                    <td class="px-5 py-2.5 text-ink-2">{{ $admission->discharge_status?->label() ?? '–' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    @elseif ($tab === 'pembayaran')
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr><th class="px-5 py-2.5">Kuitansi</th><th class="px-5 py-2.5">Pasien</th><th class="px-5 py-2.5">Penjamin</th><th class="px-5 py-2.5">Cara bayar</th><th class="px-5 py-2.5">Waktu</th><th class="px-5 py-2.5 text-right">Jumlah</th></tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($rows as $payment)
                                @php($isCorrection = (float) $payment->amount < 0)
                                <tr wire:key="p-{{ $payment->id }}" @class(['bg-danger-bg/40' => $isCorrection])>
                                    <td class="px-5 py-2.5"><span class="font-mono text-xs font-semibold">{{ $payment->receipt_number }}</span><div class="text-xs text-muted">{{ $payment->bill->bill_number }}@if ($isCorrection) · koreksi atas {{ $payment->correctedPayment?->receipt_number }}@endif</div></td>
                                    <td class="px-5 py-2.5"><x-sim.patient :patient="$payment->bill->visit->patient" /></td>
                                    <td class="px-5 py-2.5 text-ink-2">{{ $payment->bill->payer->name }}</td>
                                    <td class="px-5 py-2.5 text-ink-2">{{ $payment->method->label() }}</td>
                                    <td class="px-5 py-2.5 whitespace-nowrap text-xs text-muted">{{ $payment->paid_at->translatedFormat('d M Y H:i') }}</td>
                                    <td @class(['px-5 py-2.5 text-right font-semibold whitespace-nowrap', 'text-danger-text' => $isCorrection])>{{ rupiah($payment->amount) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    @else
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr><th class="px-5 py-2.5">Kunjungan</th><th class="px-5 py-2.5">Pasien</th><th class="px-5 py-2.5">Unit</th><th class="px-5 py-2.5">Status RME</th><th class="px-5 py-2.5">Cek pertama</th><th class="px-5 py-2.5 text-right">Jumlah cek</th></tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($rows as $visit)
                                @php($checks = $visit->medicalRecord?->completenessChecks ?? collect())
                                <tr wire:key="m-{{ $visit->id }}">
                                    <td class="px-5 py-2.5 font-mono text-xs whitespace-nowrap">{{ $visit->visit_number }}</td>
                                    <td class="px-5 py-2.5"><x-sim.patient :patient="$visit->patient" /></td>
                                    <td class="px-5 py-2.5 text-ink-2">{{ $visit->serviceUnit->name }}</td>
                                    <td class="px-5 py-2.5">@if ($visit->medicalRecord)<x-ui.chip :tone="$visit->medicalRecord->status->color()">{{ $visit->medicalRecord->status->label() }}</x-ui.chip>@else<span class="text-xs text-muted">Belum ada RME</span>@endif</td>
                                    <td class="px-5 py-2.5">
                                        @if ($checks->isEmpty())<span class="text-xs text-muted">Belum diperiksa</span>
                                        @elseif ($checks->first()->is_complete)<x-ui.chip tone="success">Lengkap</x-ui.chip>
                                        @else<x-ui.chip tone="warning">Belum lengkap</x-ui.chip>@endif
                                    </td>
                                    <td class="px-5 py-2.5 text-right tabular-nums">{{ $checks->count() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    @endif
                </table>
            </div>
            <div class="border-t border-line px-5 py-3">{{ $rows->links() }}</div>
        @endif
    </x-ui.card>
</div>
