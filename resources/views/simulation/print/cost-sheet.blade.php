{{-- Lembar biaya layanan (keluaran U-05B "biaya per unit layanan"). --}}
<x-sim.print :title="'Lembar Biaya '.$sheet->sheet_number" :facility="$facility" footer="Perhitungan latihan fasilitas fiktif, bukan dasar penetapan tarif sungguhan.">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-primary-900">Lembar Biaya Layanan</h1>
            <div class="mt-1 font-mono text-sm text-ink-2">{{ $sheet->sheet_number }} · {{ $sheet->status->label() }}</div>
        </div>
        <div class="text-right text-sm">
            <div class="font-semibold">{{ $sheet->serviceType->code }} · {{ $sheet->serviceType->name }}</div>
            <div class="text-muted">{{ $sheet->costCenter->label() }}</div>
            <div class="text-muted">{{ $sheet->period_start->translatedFormat('d M Y') }} – {{ $sheet->period_end->translatedFormat('d M Y') }}</div>
        </div>
    </div>

    <table class="mb-6 w-full border-collapse text-left text-xs">
        <thead>
            <tr class="border-b-2 border-line text-muted">
                <th class="py-1.5 pr-3">Jenis</th><th class="py-1.5 pr-3">Uraian</th><th class="py-1.5 pr-3">Akun</th><th class="py-1.5 pr-3">Dasar alokasi</th>
                <th class="py-1.5 pr-3 text-right">Biaya</th><th class="py-1.5 text-right">Dibebankan</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sheet->lines as $line)
                <tr class="border-b border-line align-top">
                    <td class="py-1.5 pr-3">{{ $line->kind->label() }}</td>
                    <td class="py-1.5 pr-3">{{ $line->description }}@if (! empty($line->source_meta['numbers']))<div class="font-mono text-[10px] text-muted">{{ implode(', ', (array) $line->source_meta['numbers']) }}</div>@endif</td>
                    <td class="py-1.5 pr-3">{{ $line->account?->label() ?? '–' }}</td>
                    <td class="py-1.5 pr-3">{{ $line->allocation_base ? $line->allocation_base.': '.(float) $line->base_value.' dari '.(float) $line->base_total : '–' }}</td>
                    <td class="whitespace-nowrap py-1.5 pr-3 text-right">{{ rupiah($line->amount) }}</td>
                    <td class="whitespace-nowrap py-1.5 text-right font-semibold">{{ rupiah($line->allocated_amount) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <dl class="mb-6 grid grid-cols-2 gap-x-8 gap-y-2 rounded-xl bg-surface p-4 text-sm">
        <div class="flex justify-between"><dt class="text-muted">Biaya langsung</dt><dd class="font-semibold">{{ rupiah($result->direct) }}</dd></div>
        <div class="flex justify-between"><dt class="text-muted">Volume layanan</dt><dd class="font-semibold">{{ $sheet->volume ?? '–' }} ({{ $sheet->volume_source?->label() ?? '–' }})</dd></div>
        <div class="flex justify-between"><dt class="text-muted">Alokasi biaya bersama</dt><dd class="font-semibold">{{ rupiah($result->allocated) }}</dd></div>
        <div class="flex justify-between"><dt class="text-muted">Biaya per layanan</dt><dd class="font-extrabold text-primary-800">{{ $result->unitCost() !== null ? rupiah($result->unitCost()) : '–' }}</dd></div>
        <div class="flex justify-between"><dt class="text-muted">Total biaya</dt><dd class="font-semibold">{{ rupiah($result->total()) }}</dd></div>
        <div class="flex justify-between"><dt class="text-muted">Tarif umum{{ $sheet->isDraft() ? '' : ' (dibekukan)' }}</dt><dd class="font-semibold">{{ $result->tariff !== null ? rupiah($result->tariff) : '–' }}</dd></div>
        <div class="col-span-2 flex justify-between border-t border-line pt-2"><dt class="font-semibold">Selisih tarif − biaya per layanan</dt><dd class="font-extrabold">{{ $result->difference() !== null ? rupiah($result->difference()) : '–' }}@if ($result->differencePercent() !== null) ({{ number_format($result->differencePercent(), 1, ',', '.') }}%)@endif</dd></div>
    </dl>
    @if ($sheet->volume_note)<p class="mb-2 text-xs text-muted">Keterangan volume: {{ $sheet->volume_note }}</p>@endif
    <p class="text-xs text-muted">Biaya per layanan = (biaya langsung + alokasi biaya bersama) ÷ volume. Alokasi = biaya bersama × nilai dasar unit ini ÷ total dasar.</p>

    <div class="mt-10 grid grid-cols-2 gap-8 text-center text-xs">
        <div>
            <div class="text-muted">Disusun oleh</div>
            <div class="mt-14 font-semibold">{{ $sheet->preparer?->name ?? '–' }}</div>
            <div class="text-muted">{{ $preparerRole ?? 'Bagian Keuangan' }} (peran simulasi)</div>
        </div>
        <div>
            <div class="text-muted">Mengetahui</div>
            <div class="mt-14 font-semibold">(.................................)</div>
            <div class="text-muted">Pemberi Persetujuan (peran simulasi)</div>
        </div>
    </div>
</x-sim.print>
