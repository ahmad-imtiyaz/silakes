{{-- Laporan keuangan bulanan U-05B (langkah 24-5c): empat laporan, satu per halaman. Angka = layar = ekspor. --}}
<x-sim.print :title="'Laporan Keuangan '.$monthLabel" :facility="$facility" wide footer="Laporan latihan fasilitas fiktif, bukan laporan keuangan resmi.">
    @foreach ($tables as $key => $table)
        <section @if (! $loop->first) style="break-before: page; margin-top: 2.5rem" @endif>
            <div class="mb-4">
                <h1 class="font-display text-2xl font-extrabold text-primary-900">{{ $table->title }}</h1>
                <p class="mt-1 text-xs text-muted">{{ $table->description }}</p>
            </div>
            @if ($loop->first)
                <dl class="mb-4 grid grid-cols-2 gap-3 rounded-xl bg-surface p-4 text-sm sm:grid-cols-3">
                    @foreach ($table->meta as $label => $value)
                        <div @class(['sm:col-span-3' => mb_strlen($value) > 60])><dt class="text-xs text-muted">{{ $label }}</dt><dd class="font-semibold">{{ $value }}</dd></div>
                    @endforeach
                </dl>
                @if ($checks !== [])
                    <h2 class="mb-2 mt-4 font-display text-base font-extrabold text-primary-900">Pemeriksaan LK-1–LK-8</h2>
                    <table class="mb-4 w-full border-collapse text-left text-xs">
                        <tbody>
                            @foreach ($checks as $check)
                                <tr class="border-b border-line align-top">
                                    <td class="py-1 pr-3 font-mono font-semibold">{{ $check->code }}</td>
                                    <td class="py-1 pr-3">{{ $check->title }}</td>
                                    <td class="py-1 pr-3 font-semibold">{{ $check->passed() ? 'Lolos' : ($check->blocks() ? 'Memblokir' : ($check->warns() ? 'Peringatan' : 'Info')) }}</td>
                                    <td class="py-1">{{ $check->note ?? implode(' ', array_slice($check->details, 0, 2)) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            @endif
            @foreach ($table->sections as $section)
                <x-finance.report-section :section="$section" print />
            @endforeach
        </section>
    @endforeach

    <div class="mt-10 grid grid-cols-2 gap-8 text-center text-xs">
        <div>
            <div class="text-muted">Disusun</div>
            <div class="mt-14 font-semibold">{{ $submitterName ?? '(.................................)' }}</div>
            <div class="text-muted">Bagian Keuangan (peran simulasi)</div>
        </div>
        <div>
            <div class="text-muted">Ditetapkan</div>
            <div class="mt-14 font-semibold">{{ $deciderName ?? '(.................................)' }}</div>
            <div class="text-muted">Pemberi Persetujuan (peran simulasi)</div>
        </div>
    </div>
</x-sim.print>
