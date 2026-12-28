{{-- Cetak pemetaan satu kunjungan + hasil kirim (keluaran U-03: "Contoh pemetaan dan log pengiriman"). --}}
@php($sent = $logs->first(fn ($log) => $log->succeeded()))
@php($message = $sent?->request ?? $mapped->message)
<x-sim.print :title="'Pemetaan '.$visit->visit_number" :facility="$facility" wide footer="Demo pertukaran data dengan respons tiruan, tidak ada data yang dikirim keluar aplikasi.">
    <h1 class="font-display text-2xl font-extrabold text-primary-900">Pemetaan data kunjungan {{ $visit->visit_number }}</h1>
    <dl class="mb-6 mt-2 grid grid-cols-2 gap-x-6 gap-y-1 text-sm sm:grid-cols-3">
        <div><dt class="inline text-muted">Pasien:</dt> <dd class="inline">{{ $visit->patient->name }} ({{ $visit->patient->rm_number }})</dd></div>
        <div><dt class="inline text-muted">Unit:</dt> <dd class="inline">{{ $visit->serviceUnit?->name ?? '–' }}</dd></div>
        <div><dt class="inline text-muted">Jenis:</dt> <dd class="inline">{{ $visit->visit_type->label() }}</dd></div>
        <div><dt class="inline text-muted">Status kunjungan:</dt> <dd class="inline">{{ $visit->status->label() }}</dd></div>
        <div><dt class="inline text-muted">Status kirim:</dt> <dd class="inline font-semibold">{{ $state['label'] }}</dd></div>
        <div><dt class="inline text-muted">Penerima:</dt> <dd class="inline">penerima tiruan (di dalam aplikasi)</dd></div>
    </dl>

    @foreach (\App\Simulation\Exchange\VisitMessageMapper::SECTIONS as $section => $sectionLabel)
        <h2 class="mb-2 mt-5 text-base font-bold">{{ $sectionLabel }}</h2>
        <table class="w-full table-fixed border-collapse text-left text-xs">
            <colgroup><col class="w-[20%]"><col class="w-[20%]"><col class="w-[19%]"><col class="w-[20%]"><col class="w-[21%]"></colgroup>
            <thead>
                <tr class="border-b-2 border-line text-muted">
                    <th class="py-1.5 pr-3">Data di SILAKES</th>
                    <th class="py-1.5 pr-3">Nilai</th>
                    <th class="py-1.5 pr-3">Elemen pesan</th>
                    <th class="py-1.5 pr-3">Nilai dikirim</th>
                    <th class="py-1.5">Aturan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($mapped->sections[$section] as $row)
                    <tr class="border-b border-line align-top">
                        <td class="py-1.5 pr-3 font-semibold">{{ $row['label'] }}@if ($row['required']) <span class="font-normal text-muted">(wajib)</span>@endif</td>
                        <td class="py-1.5 pr-3">{{ $row['value'] ?? '–' }}</td>
                        <td class="py-1.5 pr-3 font-mono break-words">{{ $row['element'] ?? '–' }}</td>
                        <td class="py-1.5 pr-3 font-mono">{!! $row['missing'] ? '<strong class="text-danger-text">KOSONG</strong>' : e($row['sent'] ?? '–') !!}</td>
                        <td class="py-1.5 text-muted">{{ $row['rule'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endforeach

    <h2 class="mb-2 mt-6 text-base font-bold">Log pengiriman kunjungan ini</h2>
    @if ($logs->isEmpty())
        <p class="text-sm text-muted">Belum pernah dikirim.</p>
    @else
        <table class="w-full border-collapse text-left text-xs">
            <thead>
                <tr class="border-b-2 border-line text-muted">
                    <th class="py-1.5 pr-3">Waktu</th>
                    <th class="py-1.5 pr-3">Hasil</th>
                    <th class="py-1.5 pr-3">Ringkasan</th>
                    <th class="py-1.5 pr-3">ID tiruan</th>
                    <th class="py-1.5">Petugas</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($logs as $log)
                    <tr class="border-b border-line align-top">
                        <td class="py-1.5 pr-3 whitespace-nowrap">{{ $log->created_at?->translatedFormat('d M Y H:i:s') }}</td>
                        <td class="py-1.5 pr-3 font-semibold">{{ $log->status->label() }}</td>
                        <td class="py-1.5 pr-3">{{ $log->summary }}</td>
                        <td class="py-1.5 pr-3 font-mono">{{ \App\Simulation\Exchange\ExchangeLogExporter::encounterId($log) ?? '–' }}</td>
                        <td class="py-1.5">{{ $log->sender?->name ?? '–' }} · {{ \App\Enums\SimRole::tryFrom((string) $log->sim_role)?->label() }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2 class="mb-2 mt-6 text-base font-bold">Contoh pesan {{ $sent ? '(salinan yang terkirim)' : '(yang akan dikirim)' }}</h2>
    <p class="mb-2 text-xs text-muted">Pola FHIR yang disederhanakan; pengenal memakai sistem lokal urn:silakes:… dan kode latihan paket praktik.</p>
    <pre class="whitespace-pre-wrap break-all rounded-lg border border-line p-3 font-mono text-[10px] leading-snug">{{ json_encode($message, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
</x-sim.print>
