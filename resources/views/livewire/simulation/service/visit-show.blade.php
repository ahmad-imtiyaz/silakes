<div>
    <x-ui.page-header :title="'Kunjungan '.$visit->visit_number" :back="route('sim.queue', [$workspace, 'unit' => $visit->sim_service_unit_id])" back-label="Antrean & poli">
        <x-slot:actions>
            <x-ui.chip :tone="$visit->status->color()" dot>{{ $visit->status->label() }}</x-ui.chip>
            @if ($can['record'])
                <flux:button variant="outline" icon="document-text" :href="route('sim.records.show', [$workspace, $visit->id])" wire:navigate>{{ $visit->medicalRecord ? 'Buka RME' : 'Isi RME' }}</flux:button>
            @endif
            @if ($can['bill'])
                <flux:button variant="outline" icon="banknotes" wire:navigate
                    :href="$visit->bill ? route('sim.billing.show', [$workspace, $visit->bill->id]) : route('sim.billing', [$workspace, 'tab' => 'siap', 'cari' => $visit->visit_number])">{{ $visit->bill ? 'Buka tagihan' : 'Buat tagihan' }}</flux:button>
            @endif
            @if ($can['admit'])
                <flux:button variant="outline" icon="home-modern" :href="route('sim.inpatient', [$workspace, 'kunjungan' => $visit->id])" wire:navigate>Rawat inap</flux:button>
            @endif
            @if ($can['serve'])
                <flux:button variant="primary" icon="check" wire:click="finish" wire:confirm="Selesaikan kunjungan ini? Layanan yang tercatat akan diteruskan ke kasir.">Selesai dilayani</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            {{-- Identitas & kunjungan --}}
            <x-ui.card>
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <x-sim.patient :patient="$visit->patient" />
                    <x-ui.chip tone="gray">{{ $visit->visit_type->label() }}</x-ui.chip>
                </div>
                <dl class="mt-5 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-3">
                    <div><dt class="text-xs text-muted">Unit</dt><dd class="font-semibold text-ink">{{ $visit->serviceUnit->name }}</dd></div>
                    <div><dt class="text-xs text-muted">Dokter (fiktif)</dt><dd class="text-ink">{{ $visit->doctor?->name ?? '–' }}</dd></div>
                    <div><dt class="text-xs text-muted">Penjamin</dt><dd class="text-ink">{{ $visit->payer->name }}</dd></div>
                </dl>

                {{-- Lini waktu --}}
                @php($timeline = [['Daftar', $visit->registered_at], ['Dipanggil', $visit->called_at], ['Mulai dilayani', $visit->started_at], ['Selesai', $visit->finished_at]])
                <ol class="mt-6 grid grid-cols-4 gap-2">
                    @foreach ($timeline as [$label, $time])
                        <li class="relative">
                            <div @class(['h-1.5 rounded-full', 'bg-primary' => $time, 'bg-zinc-200' => ! $time])></div>
                            <div class="mt-2 text-xs font-semibold {{ $time ? 'text-ink' : 'text-muted' }}">{{ $label }}</div>
                            <div class="text-xs text-muted">{{ $time?->translatedFormat('d M H:i') ?? '–' }}</div>
                        </li>
                    @endforeach
                </ol>
                @if ($visit->status === \App\Enums\VisitStatus::Cancelled)
                    <p class="mt-4 rounded-xl bg-danger-bg p-3 text-sm text-danger-text"><strong>Dibatalkan:</strong> {{ $visit->cancel_reason }}</p>
                @endif
            </x-ui.card>

            {{-- Rincian layanan --}}
            <x-ui.card padding="p-0" class="overflow-hidden">
                <div class="flex items-center justify-between px-5 pt-5">
                    <div>
                        <h2 class="text-lg font-extrabold text-primary-900">Layanan</h2>
                        <p class="text-xs text-muted">Harga dibekukan dari tarif saat layanan dicatat. Menjadi rincian tagihan di kasir.</p>
                    </div>
                </div>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr><th class="px-5 py-2.5">Layanan</th><th class="px-5 py-2.5">Waktu</th><th class="px-5 py-2.5 text-right">Jml</th><th class="px-5 py-2.5 text-right">Tarif</th><th class="px-5 py-2.5 text-right">Jumlah</th></tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($visit->services as $service)
                                <tr @class(['text-muted line-through' => $service->status === \App\Enums\VisitServiceStatus::Cancelled])>
                                    <td class="px-5 py-2.5"><span class="font-mono text-xs text-primary-700">{{ $service->serviceType->code }}</span> {{ $service->serviceType->name }}</td>
                                    <td class="px-5 py-2.5 text-xs whitespace-nowrap text-muted">{{ $service->performed_at?->translatedFormat('d M H:i') }}</td>
                                    <td class="px-5 py-2.5 text-right">{{ rtrim(rtrim(number_format((float) $service->qty, 2, ',', '.'), '0'), ',') }}</td>
                                    <td class="px-5 py-2.5 text-right">{{ rupiah($service->unit_price) }}</td>
                                    <td class="px-5 py-2.5 text-right font-semibold">{{ rupiah($service->amount) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-5 py-6 text-center text-muted">Belum ada layanan.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot><tr class="border-t-2 border-line"><td colspan="4" class="px-5 py-3 text-right font-bold text-ink">Total</td><td class="px-5 py-3 text-right font-display text-lg font-extrabold text-primary">{{ rupiah($total) }}</td></tr></tfoot>
                    </table>
                </div>
                @if ($can['serve'])
                    <form wire:submit="addService" class="flex flex-wrap items-end gap-3 border-t border-line bg-surface/60 px-5 py-4">
                        <flux:select wire:model="serviceTypeId" label="Tambah layanan" placeholder="Pilih layanan" class="min-w-60 flex-1">
                            @foreach ($this->manualServices as $type)
                                <flux:select.option :value="$type->id">{{ $type->code }} · {{ $type->name }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:input wire:model="qty" type="number" step="0.5" min="0.5" label="Jumlah" class="w-24" />
                        <flux:button type="submit" variant="primary" icon="plus">Catat</flux:button>
                    </form>
                @endif
            </x-ui.card>

            {{-- Penunjang --}}
            <x-ui.card>
                <h2 class="text-lg font-extrabold text-primary-900">Pemeriksaan penunjang</h2>
                @if ($visit->ancillaryOrders->isEmpty())
                    <p class="mt-2 text-sm text-muted">Belum ada permintaan laboratorium, radiologi, atau farmasi.</p>
                @else
                    <ul class="mt-4 space-y-3">
                        @foreach ($visit->ancillaryOrders as $order)
                            <li class="rounded-xl border border-line p-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="text-sm"><span class="font-semibold text-ink">{{ $order->serviceType->name }}</span> <span class="text-muted">· {{ $order->serviceUnit->name }}</span></div>
                                    <x-ui.chip :tone="$order->status->color()" dot>{{ $order->status->label() }}</x-ui.chip>
                                </div>
                                @if ($order->result_text)
                                    <p class="mt-2 rounded-lg bg-surface p-2 text-sm text-ink-2"><span class="text-xs font-semibold text-muted">Hasil (teks fiktif dari paket data):</span><br>{{ $order->result_text }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
                @if ($can['order'])
                    <form wire:submit="orderAncillary" class="mt-4 flex flex-wrap items-end gap-3 border-t border-line pt-4">
                        <flux:select wire:model.live="orderUnitId" label="Unit penunjang" placeholder="Pilih unit" class="min-w-44 flex-1">
                            @foreach ($this->ancillaryUnits as $unit)
                                <flux:select.option :value="$unit->id">{{ $unit->name }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:select wire:model="orderServiceTypeId" label="Pemeriksaan" placeholder="Pilih unit dulu" class="min-w-56 flex-1" :disabled="! $orderUnitId">
                            @foreach ($this->ancillaryServices as $type)
                                <flux:select.option :value="$type->id">{{ $type->name }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:button type="submit" variant="primary" icon="paper-airplane">Kirim permintaan</flux:button>
                    </form>
                @endif
            </x-ui.card>
        </div>

        {{-- Kolom kanan: tindakan lain & riwayat --}}
        <div class="space-y-6">
            @if ($can['transfer'] || $can['serve'] || $can['cancel'])
                <x-ui.card>
                    <h2 class="font-bold text-ink">Tindakan lain</h2>
                    <div class="mt-3 grid gap-2">
                        @if ($can['transfer'])
                            <flux:modal.trigger name="transfer"><flux:button variant="outline" icon="arrows-right-left" class="w-full justify-start">Alih poli</flux:button></flux:modal.trigger>
                        @endif
                        @if ($can['serve'] && $visit->visit_type !== \App\Enums\VisitType::Inpatient)
                            <flux:modal.trigger name="refer"><flux:button variant="outline" icon="arrow-top-right-on-square" class="w-full justify-start">Rujuk keluar</flux:button></flux:modal.trigger>
                        @endif
                        @if ($can['cancel'])
                            <flux:modal.trigger name="cancel"><flux:button variant="danger" icon="x-circle" class="w-full justify-start">Batalkan kunjungan</flux:button></flux:modal.trigger>
                        @endif
                    </div>
                </x-ui.card>
            @endif

            @if ($visit->admission)
                <x-ui.card>
                    <h2 class="font-bold text-ink">Rawat inap</h2>
                    <p class="mt-1 text-xs text-muted">Masuk {{ $visit->admission->admitted_at->translatedFormat('d M Y H:i') }}{{ $visit->admission->discharged_at ? ' · pulang '.$visit->admission->discharged_at->translatedFormat('d M Y H:i') : '' }}</p>
                    <ol class="mt-3 space-y-2 border-l-2 border-primary-200 pl-4">
                        @foreach ($visit->admission->occupancies->sortBy('from_at') as $occ)
                            <li class="text-sm">
                                <span class="font-semibold text-ink">{{ $occ->bed->code }}</span> <span class="text-muted">· {{ $occ->bed->ward->name }} · {{ $occ->bed->bed_class->label() }}</span>
                                <div class="text-xs text-muted">{{ $occ->from_at->translatedFormat('d M H:i') }} – {{ $occ->to_at?->translatedFormat('d M H:i') ?? 'sekarang' }}{{ $occ->move_reason ? ' · '.$occ->move_reason : '' }}</div>
                            </li>
                        @endforeach
                    </ol>
                </x-ui.card>
            @endif

            @if ($visit->transfers->isNotEmpty() || $visit->referrals->isNotEmpty())
                <x-ui.card>
                    <h2 class="font-bold text-ink">Riwayat alih & rujukan</h2>
                    <ul class="mt-3 space-y-2 text-sm">
                        @foreach ($visit->transfers as $t)
                            <li class="text-ink-2"><flux:icon.arrows-right-left variant="micro" class="inline text-primary-500" /> Alih poli {{ $t->transferred_at?->translatedFormat('d M H:i') }}{{ $t->reason ? ': '.$t->reason : '' }}</li>
                        @endforeach
                        @foreach ($visit->referrals as $r)
                            <li class="text-ink-2"><flux:icon.arrow-top-right-on-square variant="micro" class="inline text-primary-500" /> Dirujuk ke {{ $r->destination }}{{ $r->reason ? ': '.$r->reason : '' }}</li>
                        @endforeach
                    </ul>
                </x-ui.card>
            @endif
        </div>
    </div>

    <flux:modal name="transfer" class="w-full max-w-md">
        <form wire:submit="transfer" class="space-y-4">
            <h2 class="text-lg font-extrabold text-primary-900">Alih poli</h2>
            <flux:select wire:model="transferUnitId" label="Poli tujuan" placeholder="Pilih poli">
                @foreach ($this->clinics as $clinic)
                    <flux:select.option :value="$clinic->id">{{ $clinic->name }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:input wire:model="transferReason" label="Alasan (opsional)" />
            <div class="flex justify-end gap-2"><flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close><flux:button type="submit" variant="primary">Alihkan</flux:button></div>
        </form>
    </flux:modal>

    <flux:modal name="refer" class="w-full max-w-md">
        <form wire:submit="refer" class="space-y-4">
            <h2 class="text-lg font-extrabold text-primary-900">Rujuk keluar</h2>
            <flux:input wire:model="referDestination" label="Fasilitas tujuan (fiktif)" placeholder="mis. RS Rujukan Simulasi" />
            <flux:input wire:model="referReason" label="Alasan administrasi (opsional)" />
            <div class="flex justify-end gap-2"><flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close><flux:button type="submit" variant="primary">Catat rujukan</flux:button></div>
        </form>
    </flux:modal>

    <flux:modal name="cancel" class="w-full max-w-md">
        <form wire:submit="cancel" class="space-y-4">
            <h2 class="text-lg font-extrabold text-primary-900">Batalkan kunjungan?</h2>
            <p class="text-sm text-muted">Pembatalan tercatat di jejak aktivitas beserta alasannya.</p>
            <flux:textarea wire:model="cancelReason" label="Alasan pembatalan" rows="2" />
            <div class="flex justify-end gap-2"><flux:modal.close><flux:button variant="ghost">Kembali</flux:button></flux:modal.close><flux:button type="submit" variant="danger">Batalkan kunjungan</flux:button></div>
        </form>
    </flux:modal>
</div>
