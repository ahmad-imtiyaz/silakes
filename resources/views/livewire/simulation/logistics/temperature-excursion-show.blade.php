<div>
    <x-ui.page-header :title="'Penyimpangan Suhu '.$excursion->excursion_number" :back="route('sim.logistics.temperature', [$workspace, 'tab' => 'penyimpangan'])" back-label="Kembali ke Pemantauan Suhu"
        :description="$point->name.' · '.$point->location->name.' · batas '.$point->rangeLabel()">
        <x-slot:actions>
            <flux:button icon="printer" :href="route('sim.logistics.excursion.print', [$workspace, $excursion->id])" target="_blank">Cetak laporan penyimpangan</flux:button>
            @if ($canVerify)
                <flux:modal.trigger name="verify-excursion">
                    <flux:button variant="primary" icon="check-badge">Verifikasi</flux:button>
                </flux:modal.trigger>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-primary-200 bg-primary-50 p-4 text-sm text-primary-700">
        <x-ui.chip :tone="$excursion->status->color()" dot>{{ $excursion->status->label() }}</x-ui.chip>
        @if ($excursion->isOngoing())<x-ui.chip tone="warning">Masih berlangsung</x-ui.chip>@endif
        <span>{{ $nextStep }}</span>
    </div>

    @if ($excursion->status === \App\Enums\TemperatureExcursionStatus::Open && $excursion->verification_note)
        <div class="mb-6 rounded-2xl border border-warning/30 bg-warning-bg p-4 text-sm text-warning-text">
            <div class="font-semibold">Dikembalikan Pemberi Persetujuan</div>
            <p>{{ $excursion->verification_note }}</p>
        </div>
    @endif

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat :label="$excursion->direction === \App\Enums\ExcursionDirection::Low ? 'Suhu terendah' : 'Suhu tertinggi'" :value="\App\Simulation\Logistics\TemperatureMonitor::format($excursion->peak_temp)" icon="fire" tone="danger" :hint="'Batas '.$point->rangeLabel()" />
        <x-ui.stat label="Lama penyimpangan" :value="\App\Simulation\Logistics\TemperatureMonitor::duration($excursion->duration_minutes)" icon="clock" tone="warning" :hint="$excursion->reading_count.' bacaan di luar batas'" />
        <x-ui.stat label="Mulai" :value="$excursion->started_at->translatedFormat('d M H.i')" icon="play" :hint="$excursion->ended_at ? 'Kembali normal '.$excursion->ended_at->translatedFormat('d M H.i') : 'Belum kembali normal'" />
        <x-ui.stat label="Bets terdampak" :value="count($batches)" icon="beaker" tone="sky" :hint="'Terdeteksi '.$excursion->detected_at?->translatedFormat('d M Y H.i')" />
    </div>

    <x-ui.card class="mb-6">
        <h2 class="mb-1 text-base font-extrabold text-primary-900">Bacaan sekitar kejadian</h2>
        <p class="mb-4 text-xs text-muted">{{ $from->translatedFormat('d M H.i') }} – {{ $to->translatedFormat('d M H.i') }} (6 jam sebelum mulai sampai 6 jam sesudah selesai).</p>
        <x-chart.temperature :points="$chartPoints" :min="$point->min_temp" :max="$point->max_temp" :from="$from" :to="$to" />
    </x-ui.card>

    <form wire:submit="handle">
        <x-ui.card padding="p-0" class="mb-6 overflow-hidden">
            <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
            <div class="border-b border-line px-5 py-3">
                <h2 class="text-base font-extrabold text-primary-900">Bets terdampak</h2>
                <p class="text-xs text-muted">Bets bersaldo di {{ $point->location->name }} dengan kondisi simpan "{{ $point->storage_condition->label() }}", dibekukan saat penyimpangan terdeteksi. Baca catatan stabilitas fiktif, lalu putuskan per bets.</p>
            </div>
            @if ($batches === [])
                <p class="px-5 py-6 text-center text-sm text-muted">Tidak ada bets yang tersimpan di titik ini saat penyimpangan terdeteksi.</p>
            @else
                <div class="divide-y divide-line">
                    @foreach ($batches as $batch)
                        @php($locked = ($batch['decision']['hold_number'] ?? null) !== null)
                        <div wire:key="batch-{{ $batch['batch_id'] }}" class="grid gap-4 px-5 py-4 lg:grid-cols-12">
                            <div class="lg:col-span-5">
                                <div class="font-semibold text-ink">{{ $batch['item_name'] }}</div>
                                <div class="text-xs text-muted"><span class="font-mono">{{ $batch['item_code'] }}</span> · bets <span class="font-mono">{{ $batch['batch_number'] }}</span>@if ($batch['expires_on']) · ED {{ \Carbon\CarbonImmutable::parse($batch['expires_on'])->translatedFormat('d M Y') }}@endif</div>
                                <div class="mt-1 text-xs text-ink-2">Saat terdeteksi {{ angka($batch['quantity']) }} {{ $batch['base_unit'] }} · sekarang {{ angka($batch['current']) }} {{ $batch['base_unit'] }}</div>
                                @if ($batch['stability_note'])
                                    <div class="mt-2 rounded-lg bg-sky-bg px-3 py-2 text-xs text-ink-2"><span class="font-semibold text-sky">Catatan stabilitas (fiktif):</span> {{ $batch['stability_note'] }}</div>
                                @endif
                            </div>
                            <div class="lg:col-span-7">
                                @if ($locked)
                                    <x-ui.chip tone="info">Tahan ke karantina</x-ui.chip>
                                    <p class="mt-1 text-sm text-ink-2">Sudah ditahan: <span class="font-mono font-semibold">{{ $batch['decision']['hold_number'] }}</span> ({{ angka($batch['decision']['quantity']) }} {{ $batch['base_unit'] }}) dengan penyebab <em>Suhu menyimpang</em>. <a class="font-semibold text-primary-700 underline" href="{{ route('sim.logistics.holds', $workspace) }}" wire:navigate>Lihat di Retur & Penarikan</a></p>
                                    @if ($batch['decision']['reason'])<p class="text-xs text-muted">{{ $batch['decision']['reason'] }}</p>@endif
                                @elseif ($canHandle)
                                    <div class="grid gap-3 sm:grid-cols-5">
                                        <div class="sm:col-span-2">
                                            <flux:select wire:model="decisions.{{ $batch['batch_id'] }}.decision" label="Keputusan" size="sm">
                                                <flux:select.option value="">Pilih…</flux:select.option>
                                                @foreach ($decisionOptions as $option)
                                                    <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                                                @endforeach
                                            </flux:select>
                                        </div>
                                        <div class="sm:col-span-3">
                                            <flux:input wire:model="decisions.{{ $batch['batch_id'] }}.reason" label="Alasan (wajib bila tetap dipakai)" size="sm" />
                                        </div>
                                    </div>
                                @elseif ($batch['decision'])
                                    <x-ui.chip :tone="\App\Enums\ExcursionBatchDecision::from($batch['decision']['decision'])->color()">{{ \App\Enums\ExcursionBatchDecision::from($batch['decision']['decision'])->label() }}</x-ui.chip>
                                    @if ($batch['decision']['reason'])<p class="mt-1 text-sm text-ink-2">{{ $batch['decision']['reason'] }}</p>@endif
                                @else
                                    <p class="text-sm text-muted">Belum diputuskan.</p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.card>

        <x-ui.card class="mb-6">
            <h2 class="mb-4 text-base font-extrabold text-primary-900">Tindak lanjut</h2>
            @if ($canHandle)
                <div class="grid gap-4 md:grid-cols-2">
                    <flux:textarea wire:model="cause" label="Dugaan penyebab" rows="3" placeholder="mis. pintu lemari pendingin tidak tertutup rapat setelah pengambilan malam" />
                    <flux:textarea wire:model="action" label="Tindakan segera" rows="3" placeholder="mis. pintu ditutup, suhu dipantau tiap 30 menit sampai normal" />
                </div>
                <div class="mt-4 flex justify-end">
                    <flux:button type="submit" variant="primary" icon="check" wire:confirm="Simpan tindak lanjut? Bets yang dipilih tahan akan langsung dipindahkan ke Area Karantina.">Simpan tindak lanjut</flux:button>
                </div>
            @else
                <dl class="grid gap-4 text-sm md:grid-cols-2">
                    <div><dt class="text-xs text-muted">Dugaan penyebab</dt><dd class="text-ink">{{ $excursion->suspected_cause ?? '–' }}</dd></div>
                    <div><dt class="text-xs text-muted">Tindakan segera</dt><dd class="text-ink">{{ $excursion->immediate_action ?? '–' }}</dd></div>
                    <div><dt class="text-xs text-muted">Ditindaklanjuti</dt><dd class="text-ink-2">{{ $excursion->handler?->name ?? '–' }}@if ($handlerRole) <span class="text-xs text-muted">({{ $handlerRole }})</span>@endif @if ($excursion->handled_at)<span class="text-xs text-muted">· {{ $excursion->handled_at->translatedFormat('d M Y H.i') }}</span>@endif</dd></div>
                    <div><dt class="text-xs text-muted">Diverifikasi</dt><dd class="text-ink-2">{{ $excursion->verifier?->name ?? '–' }} @if ($excursion->verified_at)<span class="text-xs text-muted">· {{ $excursion->verified_at->translatedFormat('d M Y H.i') }}</span>@endif</dd>
                        @if ($excursion->verified_at && $excursion->verification_note)<dd class="text-xs text-ink-2">{{ $excursion->verification_note }}</dd>@endif
                    </div>
                </dl>
            @endif
        </x-ui.card>
    </form>

    @if ($canVerify)
        <flux:modal name="verify-excursion" class="w-full max-w-md">
            <div class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Verifikasi {{ $excursion->excursion_number }}</h2>
                    <p class="text-sm text-muted">Periksa dugaan penyebab, tindakan segera, dan keputusan setiap bets. Setujui bila sudah tepat, atau kembalikan dengan alasan.</p>
                </div>
                <flux:textarea wire:model="verifyNote" label="Catatan (wajib bila dikembalikan)" rows="3" />
                <div class="flex justify-end gap-2">
                    <flux:button variant="danger" icon="arrow-uturn-left" wire:click="sendBack">Kembalikan</flux:button>
                    <flux:button variant="primary" icon="check-badge" wire:click="approve">Setujui</flux:button>
                </div>
            </div>
        </flux:modal>
    @endif
</div>
