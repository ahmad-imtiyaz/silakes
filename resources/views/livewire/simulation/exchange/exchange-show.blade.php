<div>
    <x-ui.page-header :title="'Pemetaan '.$visit->visit_number" :back="route('sim.exchange.index', $workspace)" back-label="Pertukaran Data"
        :description="$visit->patient->name.' ('.$visit->patient->rm_number.') · '.($visit->serviceUnit?->name ?? '–').' · '.$visit->visit_type->label().' · '.$visit->status->label()">
        <x-slot:actions>
            <flux:button icon="printer" :href="route('sim.exchange.print', [$workspace, $visit->id])" target="_blank">Cetak / PDF</flux:button>
            @if ($canSend)
                <flux:button variant="primary" icon="paper-airplane" wire:click="send" wire:loading.attr="disabled" wire:target="send" :disabled="! $sendable || $sent !== null">
                    <span wire:loading.remove wire:target="send">Kirim (respons tiruan)</span>
                    <span wire:loading wire:target="send">Mengirim…</span>
                </flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    {{-- Status kirim --}}
    @if ($sent)
        <div class="mb-5 flex items-start gap-3 rounded-2xl border border-success/30 bg-success-bg p-4 text-sm text-success-text" role="status">
            <flux:icon.check-circle class="mt-0.5 size-5 shrink-0" />
            <div><strong>Terkirim</strong> {{ $sent->created_at?->translatedFormat('d M Y H:i') }} oleh {{ $sent->sender?->name ?? '–' }}. ID tiruan kunjungan: <span class="font-mono font-semibold">{{ \App\Simulation\Exchange\ExchangeLogExporter::encounterId($sent) }}</span>. Kunjungan yang sudah terkirim tidak dikirim lagi; pengiriman pembaruan tidak termasuk demo ini.</div>
        </div>
    @elseif (! $sendable)
        <div class="mb-5 flex items-start gap-3 rounded-2xl border border-warning/30 bg-warning-bg p-4 text-sm text-warning-text" role="status">
            <flux:icon.clock class="mt-0.5 size-5 shrink-0" />
            <div>Kunjungan ini berstatus <strong>{{ $visit->status->label() }}</strong>. Hanya kunjungan berstatus Selesai yang bisa dikirim.</div>
        </div>
    @elseif ($mapped->missingCount() > 0)
        <div class="mb-5 flex items-start gap-3 rounded-2xl border border-warning/30 bg-warning-bg p-4 text-sm text-warning-text" role="status">
            <flux:icon.exclamation-triangle class="mt-0.5 size-5 shrink-0" />
            <div><strong>{{ $mapped->missingCount() }} isian wajib masih kosong</strong> (ditandai merah di tabel pemetaan), jadi penerima tiruan akan menolak pesan ini. Lengkapi di menu sumbernya, lalu kirim. {{ $canSend ? '' : 'Pengiriman dilakukan oleh Operator Data.' }}</div>
        </div>
    @else
        <div class="mb-5 flex items-start gap-3 rounded-2xl border border-primary-200 bg-primary-50 p-4 text-sm text-primary-700" role="status">
            <flux:icon.paper-airplane class="mt-0.5 size-5 shrink-0" />
            <div>Isian wajib terlihat lengkap. {{ $canSend ? 'Periksa pemetaan di bawah, lalu klik “Kirim (respons tiruan)”.' : 'Pengiriman dilakukan oleh Operator Data.' }} Penerima tiruan tetap memeriksa aturannya sendiri, misalnya kode diagnosis yang belum diverifikasi.</div>
        </div>
    @endif

    {{-- Hasil percobaan terakhir, per bagian --}}
    @if ($latest)
        <section class="mb-6" aria-labelledby="hasil-kirim">
            <h2 id="hasil-kirim" class="mb-3 font-bold text-ink">Hasil {{ $sent ? 'pengiriman' : 'percobaan terakhir' }} <span class="text-sm font-normal text-muted">· {{ $latest->created_at?->translatedFormat('d M Y H:i:s') }}</span></h2>
            <div class="grid gap-4 md:grid-cols-3">
                @foreach (\App\Simulation\Exchange\VisitMessageMapper::SECTIONS as $part => $partLabel)
                    @php($result = $latest->response['parts'][$part] ?? ['ok' => false, 'errors' => []])
                    <x-ui.card padding="p-4" class="{{ $result['ok'] ? 'border-success/40' : 'border-danger/40' }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-ink">{{ $partLabel }}</span>
                            <x-ui.chip :tone="$result['ok'] ? 'success' : 'danger'" dot>{{ $result['ok'] ? 'Diterima' : 'Ditolak' }}</x-ui.chip>
                        </div>
                        @if ($result['ok'])
                            @if (isset($result['id']))
                                <div class="mt-2 font-mono text-xs text-success-text">{{ $result['id'] }}</div>
                            @elseif (! empty($result['ids']))
                                <div class="mt-2 space-y-0.5 font-mono text-xs text-success-text">@foreach ($result['ids'] as $id)<div>{{ $id }}</div>@endforeach</div>
                            @else
                                <p class="mt-2 text-xs text-muted">Tidak ada pelanggaran di bagian ini. ID tiruan hanya diberikan bila seluruh pesan diterima.</p>
                            @endif
                        @else
                            <ul class="mt-2 space-y-1 text-sm text-danger-text">
                                @foreach ($result['errors'] as $error)
                                    <li><span class="font-mono text-xs font-semibold">{{ $error['code'] }}</span> {{ $error['message'] }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </x-ui.card>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Pemetaan tiga bagian --}}
    <section class="mb-6 space-y-5" aria-labelledby="pemetaan">
        <h2 id="pemetaan" class="font-bold text-ink">Pemetaan data</h2>
        @foreach (\App\Simulation\Exchange\VisitMessageMapper::SECTIONS as $section => $sectionLabel)
            <x-ui.card padding="p-0" class="overflow-hidden">
                <div class="border-b border-line bg-surface px-5 py-2.5 text-sm font-bold text-primary-800">{{ $sectionLabel }}</div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[56rem] table-fixed text-left text-sm">
                        {{-- Lebar kolom sama di ketiga bagian agar mudah dibandingkan --}}
                        <colgroup><col class="w-[22%]"><col class="w-[20%]"><col class="w-[18%]"><col class="w-[20%]"><col class="w-[20%]"></colgroup>
                        <thead class="text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2">Data di SILAKES</th>
                                <th class="px-5 py-2">Nilai</th>
                                <th class="px-5 py-2">Elemen pesan</th>
                                <th class="px-5 py-2">Nilai dikirim</th>
                                <th class="px-5 py-2">Aturan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($mapped->sections[$section] as $row)
                                <tr @class(['bg-danger-bg/60' => $row['missing']])>
                                    <td class="px-5 py-2.5">
                                        <div class="font-semibold text-ink">{{ $row['label'] }} @if ($row['required'])<span class="text-xs font-normal text-muted">(wajib)</span>@endif</div>
                                        <div class="text-xs text-muted">{{ $row['source'] }}</div>
                                    </td>
                                    <td class="px-5 py-2.5 text-ink-2">{{ $row['value'] ?? '–' }}</td>
                                    <td class="px-5 py-2.5 font-mono text-xs break-words text-primary-800">{{ $row['element'] ?? '–' }}</td>
                                    <td class="px-5 py-2.5">
                                        @if ($row['missing'])
                                            <span class="font-semibold text-danger-text">Kosong</span>
                                        @else
                                            <span class="font-mono text-xs break-words text-ink">{{ $row['sent'] ?? '–' }}</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-2.5 text-xs text-muted">{{ $row['rule'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-ui.card>
        @endforeach
    </section>

    {{-- Contoh pesan (bisa dibuka-tutup) --}}
    @php($message = $sent?->request ?? $mapped->message)
    <details class="group mb-6 rounded-2xl border border-line bg-white">
        <summary class="flex min-h-9 cursor-pointer list-none items-center justify-between gap-3 px-5 py-3 font-bold text-ink">
            <span class="flex items-center gap-2"><flux:icon.code-bracket class="size-5 text-primary" /> Contoh pesan {{ $sent ? '(salinan yang terkirim)' : '(yang akan dikirim)' }}</span>
            <flux:icon.chevron-down class="size-5 text-muted transition group-open:rotate-180" />
        </summary>
        <div class="border-t border-line px-5 py-4">
            <p class="mb-3 text-sm text-muted">Pola FHIR yang disederhanakan untuk latihan: pengenal memakai sistem lokal <span class="font-mono">urn:silakes:…</span> dan kode latihan paket praktik, bukan alamat atau kode resmi lembaga mana pun.</p>
            <pre class="max-h-[28rem] overflow-auto rounded-xl bg-primary-900 p-4 font-mono text-xs leading-relaxed text-primary-50">{{ json_encode($message, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
        </div>
    </details>

    {{-- Riwayat percobaan kunjungan ini --}}
    <x-ui.card padding="p-0" class="overflow-hidden">
        <div class="border-b border-line px-5 py-3 font-bold text-ink">Riwayat percobaan <span class="text-sm font-normal text-muted">({{ $logs->count() }})</span></div>
        @if ($logs->isEmpty())
            <x-ui.empty-state title="Belum pernah dikirim" description="Setiap percobaan kirim, termasuk yang gagal, tercatat di sini dan di log pengiriman." />
        @else
            <ul class="divide-y divide-line">
                @foreach ($logs as $log)
                    <li wire:key="ex-history-{{ $log->id }}" class="px-5 py-3">
                        <div class="flex flex-wrap items-center gap-3 text-sm">
                            <x-ui.chip :tone="$log->status->color()" dot>{{ $log->status->label() }}</x-ui.chip>
                            <span class="text-xs text-muted">{{ $log->created_at?->translatedFormat('d M Y H:i:s') }} · {{ $log->sender?->name ?? '–' }} · {{ \App\Enums\SimRole::tryFrom((string) $log->sim_role)?->label() }}</span>
                        </div>
                        <p class="mt-1 text-sm text-ink-2">{{ $log->summary }}</p>
                        <details class="mt-1">
                            <summary class="cursor-pointer text-xs font-semibold text-primary">Lihat respons</summary>
                            <pre class="mt-2 max-h-72 overflow-auto rounded-xl bg-surface p-3 font-mono text-xs text-ink">{{ json_encode($log->response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                        </details>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.card>
</div>
