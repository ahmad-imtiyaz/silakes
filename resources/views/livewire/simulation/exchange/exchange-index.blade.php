<div>
    <x-ui.page-header title="Pertukaran Data" description="Lihat bagaimana data pasien, kunjungan, dan diagnosis dipetakan ke pesan pertukaran data, lalu kirim ke penerima tiruan. Hasilnya terkirim atau gagal beserta alasannya. Tidak ada data yang keluar dari aplikasi." />

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Kunjungan terkirim" :value="$counts['terkirim']" icon="check-circle" tone="success" :hint="'dari '.$counts['done'].' kunjungan selesai'" />
        <x-ui.stat label="Gagal, belum terkirim" :value="$counts['gagal']" icon="x-circle" tone="danger" hint="ditolak penerima tiruan" />
        <x-ui.stat label="Belum dikirim" :value="$counts['belum']" icon="clock" tone="warning" hint="kunjungan selesai tanpa percobaan" />
        <x-ui.stat label="Cek kepesertaan JKN" :value="$counts['eligibility']" icon="identification" tone="sky" hint="dari halaman Pendaftaran (U-01)" />
    </div>

    <div class="mb-6 flex items-start gap-3 rounded-2xl border border-primary-200 bg-primary-50 p-4 text-sm text-primary-700">
        <flux:icon.arrows-right-left class="mt-0.5 size-5 shrink-0" />
        <p>Penerima di sini adalah <strong>penerima tiruan</strong> di dalam aplikasi: aturannya tetap dan hasilnya sama setiap kali. Data yang salah atau belum lengkap di sumbernya (U-01/U-02) membuat pengiriman <strong>gagal</strong>; perbaiki di sumbernya, lalu kirim lagi.</p>
    </div>

    @if (! $details)
        <x-ui.card>
            <x-ui.empty-state title="Rincian hanya untuk Operator Data dan Analis"
                description="Pemetaan dan log pengiriman memuat data tingkat pasien. Sebagai Pimpinan, Anda cukup melihat jumlahnya di kartu di atas." />
        </x-ui.card>
    @else
        <div class="mb-5 inline-flex rounded-xl border border-line bg-white p-1" role="tablist">
            @foreach (\App\Livewire\Simulation\Exchange\ExchangeIndex::TABS as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                    @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $tab === $key, 'text-ink-2 hover:bg-primary-50' => $tab !== $key])>
                    {{ $label }}
                </button>
            @endforeach
        </div>

        @if ($tab === 'kunjungan')
            <x-ui.card padding="p-0" class="overflow-hidden">
                <div class="flex flex-wrap items-end gap-3 border-b border-line p-4">
                    <div class="w-full max-w-xs">
                        <flux:input wire:model.live.debounce.400ms="search" icon="magnifying-glass" placeholder="No. kunjungan, No. RM, atau nama" aria-label="Cari kunjungan" />
                    </div>
                    <div class="w-48">
                        <flux:select wire:model.live="state" aria-label="Status kirim">
                            <flux:select.option value="">Semua status kirim</flux:select.option>
                            @foreach (\App\Simulation\Exchange\ExchangeOverview::STATES as $key => $info)
                                <flux:select.option value="{{ $key }}">{{ $info['label'] }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    </div>
                </div>
                <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
                @if ($visits->isEmpty())
                    <x-ui.empty-state title="Tidak ada kunjungan selesai yang cocok"
                        description="Hanya kunjungan berstatus Selesai yang bisa dikirim. Selesaikan kunjungan di Antrean & Poli atau Rawat Inap, atau ubah saringan di atas." />
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                                <tr>
                                    <th class="px-5 py-2.5">No. kunjungan</th>
                                    <th class="px-5 py-2.5">Pasien</th>
                                    <th class="px-5 py-2.5">Unit</th>
                                    <th class="px-5 py-2.5">Selesai</th>
                                    <th class="px-5 py-2.5">Diagnosis</th>
                                    <th class="px-5 py-2.5">Status kirim</th>
                                    <th class="px-5 py-2.5"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($visits as $visit)
                                    @php($dx = \App\Simulation\Exchange\ExchangeOverview::diagnosisState($visit))
                                    @php($stateKey = $sendStates->get($visit->id, 'belum'))
                                    @php($sendState = \App\Simulation\Exchange\ExchangeOverview::STATES[$stateKey])
                                    <tr wire:key="ex-visit-{{ $visit->id }}">
                                        <td class="px-5 py-3 font-mono font-semibold text-primary-800">{{ $visit->visit_number }}</td>
                                        <td class="px-5 py-3">
                                            <div class="font-semibold text-ink">{{ $visit->patient->name }}</div>
                                            <div class="font-mono text-xs text-muted">{{ $visit->patient->rm_number }}</div>
                                        </td>
                                        <td class="px-5 py-3 text-ink-2">{{ $visit->serviceUnit?->name ?? '–' }}</td>
                                        <td class="px-5 py-3 whitespace-nowrap text-ink-2">{{ $visit->finished_at?->translatedFormat('d M Y H:i') ?? '–' }}</td>
                                        <td class="px-5 py-3">
                                            <x-ui.chip :tone="$dx['tone']">{{ $dx['label'] }}</x-ui.chip>
                                            @if ($dx['codes'] !== '')
                                                <div class="mt-1 font-mono text-xs text-muted">{{ $dx['codes'] }}</div>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3"><x-ui.chip :tone="$sendState['tone']" dot>{{ $sendState['label'] }}</x-ui.chip></td>
                                        <td class="px-5 py-3 text-right">
                                            <flux:button size="sm" variant="ghost" icon-trailing="chevron-right" :href="route('sim.exchange.show', [$workspace, $visit->id])" wire:navigate>{{ $canSend && $stateKey !== 'terkirim' ? 'Petakan & kirim' : 'Lihat pemetaan' }}</flux:button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="border-t border-line px-5 py-3">{{ $visits->links() }}</div>
                @endif
            </x-ui.card>
        @else
            <x-ui.card padding="p-0" class="overflow-hidden">
                <div class="flex flex-wrap items-end gap-3 border-b border-line p-4">
                    <div class="w-52">
                        <flux:select wire:model.live="logType" label="Jenis">
                            <flux:select.option value="">Semua jenis</flux:select.option>
                            @foreach ($types as $type)
                                <flux:select.option value="{{ $type->value }}">{{ $type->label() }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    </div>
                    <div class="w-40">
                        <flux:select wire:model.live="logStatus" label="Hasil">
                            <flux:select.option value="">Semua hasil</flux:select.option>
                            @foreach ($statuses as $status)
                                <flux:select.option value="{{ $status->value }}">{{ $status->label() }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    </div>
                    <div class="w-40"><flux:input type="date" wire:model.live="from" label="Dari tanggal" /></div>
                    <div class="w-40"><flux:input type="date" wire:model.live="to" label="Sampai tanggal" /></div>
                    <div class="ml-auto flex gap-2">
                        <flux:button size="sm" icon="arrow-down-tray" :href="route('sim.exchange.export', [$workspace, 'xlsx', 'jenis' => $logType, 'hasil' => $logStatus, 'dari' => $from, 'sampai' => $to])">Ekspor log (Excel)</flux:button>
                        <flux:button size="sm" variant="ghost" icon="arrow-down-tray" :href="route('sim.exchange.export', [$workspace, 'csv', 'jenis' => $logType, 'hasil' => $logStatus, 'dari' => $from, 'sampai' => $to])">CSV</flux:button>
                    </div>
                </div>
                <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
                @if ($logs->isEmpty())
                    <x-ui.empty-state title="Belum ada percobaan yang tercatat"
                        description="Setiap pengiriman data kunjungan dan setiap cek kepesertaan JKN di Pendaftaran tercatat di sini, termasuk yang gagal." />
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                                <tr>
                                    <th class="px-5 py-2.5">Waktu</th>
                                    <th class="px-5 py-2.5">Jenis &amp; rujukan</th>
                                    <th class="px-5 py-2.5">Pasien</th>
                                    <th class="px-5 py-2.5">Hasil</th>
                                    <th class="px-5 py-2.5">Ringkasan</th>
                                    <th class="px-5 py-2.5">Petugas</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($logs as $log)
                                    <tr wire:key="ex-log-{{ $log->id }}">
                                        <td class="px-5 py-3 whitespace-nowrap text-xs text-muted">{{ $log->created_at?->translatedFormat('d M Y H:i:s') }}</td>
                                        <td class="px-5 py-3">
                                            <div class="font-semibold text-ink">{{ $log->type->label() }}</div>
                                            @if ($log->type === \App\Enums\ExchangeType::VisitBundle && $log->sim_visit_id)
                                                <a href="{{ route('sim.exchange.show', [$workspace, $log->sim_visit_id]) }}" wire:navigate class="font-mono text-xs text-primary hover:underline">{{ $log->reference }}</a>
                                            @else
                                                <div class="font-mono text-xs text-muted">{{ $log->reference }}</div>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3">
                                            <div class="text-ink">{{ $log->patient?->name ?? '–' }}</div>
                                            <div class="font-mono text-xs text-muted">{{ $log->patient?->rm_number }}</div>
                                        </td>
                                        <td class="px-5 py-3">
                                            @if ($log->type === \App\Enums\ExchangeType::Eligibility && $log->succeeded())
                                                <x-ui.chip :tone="($log->response['active'] ?? false) ? 'success' : 'warning'" dot>{{ ($log->response['active'] ?? false) ? 'Aktif' : 'Tidak aktif' }}</x-ui.chip>
                                            @else
                                                <x-ui.chip :tone="$log->status->color()" dot>{{ $log->status->label() }}</x-ui.chip>
                                            @endif
                                        </td>
                                        <td class="max-w-md px-5 py-3 text-ink-2">{{ $log->summary }}</td>
                                        <td class="px-5 py-3 text-xs text-muted">{{ $log->sender?->name ?? '–' }}<br>{{ \App\Enums\SimRole::tryFrom((string) $log->sim_role)?->label() }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="border-t border-line px-5 py-3">{{ $logs->links() }}</div>
                @endif
            </x-ui.card>
        @endif
    @endif
</div>
