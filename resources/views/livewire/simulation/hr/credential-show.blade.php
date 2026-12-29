<div>
    @php $S = \App\Enums\CredentialStatus::class; @endphp
    <x-ui.page-header :title="($credential->spk_number ? 'SPK '.$credential->spk_number : 'Kredensial '.$credential->credential_number)" :back="route('sim.hr.credentials', [$workspace, 'tab' => $credential->is_history ? 'spk' : 'berkas'])" back-label="Kembali ke Kredensial"
        :description="$employee->name.' · '.$employee->employee_number.' · '.$employee->profession.' · '.($employee->serviceUnit?->name ?? '–')">
        <x-slot:actions>
            @if ($credential->hasSpk())
                <flux:button icon="printer" :href="route('sim.hr.credential.print', [$workspace, $credential->id])" target="_blank">Cetak SPK &amp; rincian kewenangan</flux:button>
            @endif
            @if ($canSubmit)
                <flux:button variant="primary" icon="paper-airplane" wire:click="submit" wire:confirm="Ajukan berkas ini ke Kepala Unit? Hasil pemeriksaan KR-1 dan KR-2 dibekukan saat diajukan.">Ajukan ke Kepala Unit</flux:button>
            @endif
            @if ($canRecommend)
                <flux:button variant="ghost" icon="arrow-uturn-left" wire:click="openDecision('return-credential')">Kembalikan</flux:button>
            @endif
            @if ($canDecide)
                <flux:button variant="danger" icon="no-symbol" wire:click="openDecision('reject-credential')">Tolak</flux:button>
                <flux:button variant="primary" icon="check-badge" wire:click="openDecision('establish-credential')">Tetapkan SPK</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-primary-200 bg-primary-50 p-4 text-sm text-primary-700">
        <x-ui.chip :tone="$credential->status->color()" dot>{{ $credential->status->label() }}</x-ui.chip>
        <x-ui.chip :tone="$credential->kind->color()">{{ $credential->kind->label() }}</x-ui.chip>
        @if ($credential->is_history)<x-ui.chip tone="gray">Riwayat paket</x-ui.chip>@endif
        <span>{{ $nextStep }}</span>
    </div>

    @if ($credential->recommendation_note && $credential->status === $S::Returned)
        <div class="mb-6 rounded-2xl border border-warning bg-warning-bg p-4 text-sm text-warning-text"><span class="font-semibold">Alasan pengembalian Kepala Unit:</span> {{ $credential->recommendation_note }}</div>
    @endif
    @if ($credential->decision_note && $credential->status === $S::Rejected)
        <div class="mb-6 rounded-2xl border border-danger bg-danger-bg p-4 text-sm text-danger-text"><span class="font-semibold">Alasan penolakan Pimpinan:</span> {{ $credential->decision_note }}</div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            @if (! $credential->is_history)
                <x-ui.card padding="p-0" class="overflow-hidden">
                    <div class="flex flex-wrap items-center gap-3 border-b border-line px-5 py-3">
                        <h2 class="text-base font-extrabold text-primary-900">Pemeriksaan berkas</h2>
                        <span class="text-xs text-muted">{{ $checksFrozen ? 'Dibekukan saat berkas diajukan' : 'Dihitung langsung dari data saat ini' }}</span>
                    </div>
                    <ul class="divide-y divide-line">
                        @foreach ($checks as $check)
                            <li class="flex items-start gap-3 px-5 py-3 text-sm">
                                <span @class(['mt-0.5 grid size-6 shrink-0 place-items-center rounded-full', 'bg-success-bg text-success-text' => $check['passed'], 'bg-danger-bg text-danger-text' => ! $check['passed']])>
                                    @if ($check['passed'])<flux:icon.check class="size-4" />@else<flux:icon.x-mark class="size-4" />@endif
                                </span>
                                <div class="flex-1">
                                    <div class="font-semibold text-ink"><span class="font-mono text-xs text-muted">{{ $check['code'] }}</span> {{ $check['label'] }}</div>
                                    <div class="text-xs text-ink-2">{{ $check['detail'] }}</div>
                                </div>
                                @if (! $check['passed'] && $check['code'] === 'KR-1')
                                    <a href="{{ route('sim.hr.employee', [$workspace, $employee->id]) }}" wire:navigate class="text-xs font-semibold text-primary hover:text-primary-700">Buka dokumen pegawai</a>
                                @elseif (! $check['passed'] && $check['code'] === 'KR-2')
                                    <a href="{{ route('sim.hr.orientations', $workspace) }}" wire:navigate class="text-xs font-semibold text-primary hover:text-primary-700">Buka orientasi</a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                    @if ($canSubmit && $failures !== [])
                        <p class="border-t border-line bg-danger-bg px-5 py-3 text-xs text-danger-text">Berkas belum bisa diajukan sampai semua pemeriksaan terpenuhi.</p>
                    @endif
                </x-ui.card>
            @endif

            <x-ui.card padding="p-0" class="overflow-hidden">
                <div class="border-b border-line px-5 py-3">
                    <h2 class="text-base font-extrabold text-primary-900">Rincian kewenangan klinis</h2>
                    <p class="text-xs text-muted">Teks kewenangan fiktif dari paket data per profesi, untuk latihan administrasi kredensial. Bukan pedoman klinis.</p>
                </div>
                @if ($canRecommend)
                    <form wire:submit="recommend">
                        <ul class="divide-y divide-line">
                            @foreach ($credential->privileges as $privilege)
                                <li wire:key="priv-{{ $privilege->id }}" class="grid gap-3 px-5 py-3 text-sm md:grid-cols-[1fr_14rem]">
                                    <div>
                                        <div class="font-medium text-ink">{{ $privilege->position }}. {{ $privilege->privilege }}</div>
                                        <div class="mt-2"><flux:input wire:model="items.{{ $privilege->id }}.note" size="sm" placeholder="Catatan (opsional)" aria-label="Catatan kewenangan {{ $privilege->position }}" /></div>
                                    </div>
                                    <flux:select wire:model="items.{{ $privilege->id }}.recommendation" aria-label="Rekomendasi kewenangan {{ $privilege->position }}">
                                        <flux:select.option value="">Pilih rekomendasi</flux:select.option>
                                        @foreach ($recommendations as $option)
                                            <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                                        @endforeach
                                    </flux:select>
                                </li>
                            @endforeach
                        </ul>
                        <div class="space-y-3 border-t border-line px-5 py-4">
                            <flux:textarea wire:model="recommendationNote" label="Catatan rekomendasi (opsional)" rows="2" />
                            <div class="flex justify-end"><flux:button type="submit" variant="primary" icon="check">Simpan rekomendasi</flux:button></div>
                        </div>
                    </form>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                                <tr><th class="px-5 py-2.5">Kewenangan</th><th class="px-4 py-2.5">Rekomendasi</th><th class="px-5 py-2.5">Catatan</th></tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($credential->privileges as $privilege)
                                    <tr wire:key="priv-{{ $privilege->id }}">
                                        <td class="px-5 py-3 text-ink">{{ $privilege->position }}. {{ $privilege->privilege }}</td>
                                        <td class="whitespace-nowrap px-4 py-3">
                                            @if ($privilege->recommendation)
                                                <x-ui.chip :tone="$privilege->recommendation->color()">{{ $privilege->recommendation->label() }}</x-ui.chip>
                                            @else
                                                <span class="text-xs text-muted">Belum dinilai</span>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3 text-xs text-ink-2">{{ $privilege->note ?? '–' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($credential->recommendation_note && $credential->status !== $S::Returned)
                        <p class="border-t border-line px-5 py-3 text-xs text-ink-2"><span class="font-semibold">Catatan rekomendasi:</span> {{ $credential->recommendation_note }}</p>
                    @endif
                @endif
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-ui.card>
                <h2 class="text-base font-extrabold text-primary-900">Surat Penugasan Klinis</h2>
                @if ($credential->hasSpk())
                    <dl class="mt-3 space-y-2 text-sm">
                        <div class="flex justify-between gap-3"><dt class="text-muted">Nomor SPK</dt><dd class="font-mono font-semibold text-ink">{{ $credential->spk_number }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-muted">Berlaku mulai</dt><dd class="text-ink">{{ $credential->valid_from->translatedFormat('d M Y') }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-muted">Berlaku sampai</dt><dd class="text-ink">{{ $credential->effectiveUntil()?->translatedFormat('d M Y') }}</dd></div>
                        @if ($credential->superseded_on)
                            <div class="flex justify-between gap-3"><dt class="text-muted">Digantikan mulai</dt><dd class="text-ink">{{ $credential->superseded_on->translatedFormat('d M Y') }}</dd></div>
                        @endif
                    </dl>
                @else
                    <p class="mt-2 text-sm text-muted">SPK terbit setelah Pimpinan menetapkan berkas ini, berlaku 3 tahun sejak tanggal penetapan.</p>
                @endif
            </x-ui.card>

            <x-ui.card>
                <h2 class="text-base font-extrabold text-primary-900">Jejak berkas</h2>
                <dl class="mt-3 space-y-2 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-muted">Disiapkan</dt><dd class="text-right text-ink-2">{{ $credential->preparer?->name ?? 'Paket data' }}<br><span class="text-xs text-muted">{{ $credential->created_at->translatedFormat('d M Y H:i') }}</span></dd></div>
                    @if ($credential->submitted_at)
                        <div class="flex justify-between gap-3"><dt class="text-muted">Diajukan</dt><dd class="text-right text-xs text-muted">{{ $credential->submitted_at->translatedFormat('d M Y H:i') }}</dd></div>
                    @endif
                    @if ($credential->recommended_at)
                        <div class="flex justify-between gap-3"><dt class="text-muted">Direkomendasikan</dt><dd class="text-right text-ink-2">{{ $credential->recommender?->name }}<br><span class="text-xs text-muted">{{ $credential->recommended_at->translatedFormat('d M Y H:i') }}</span></dd></div>
                    @endif
                    @if ($credential->decided_at)
                        <div class="flex justify-between gap-3"><dt class="text-muted">{{ $credential->status === $S::Rejected ? 'Ditolak' : 'Ditetapkan' }}</dt><dd class="text-right text-ink-2">{{ $credential->decider?->name ?? 'Paket data' }}<br><span class="text-xs text-muted">{{ $credential->decided_at->translatedFormat('d M Y H:i') }}</span></dd></div>
                    @endif
                </dl>
            </x-ui.card>

            @if ($history->isNotEmpty())
                <x-ui.card padding="p-0" class="overflow-hidden">
                    <h2 class="border-b border-line px-5 py-3 text-base font-extrabold text-primary-900">SPK lain pegawai ini</h2>
                    <ul class="divide-y divide-line text-sm">
                        @foreach ($history as $item)
                            <li class="flex items-center justify-between gap-3 px-5 py-2.5">
                                <a href="{{ route('sim.hr.credential', [$workspace, $item->id]) }}" wire:navigate class="font-mono text-xs font-semibold text-primary hover:text-primary-700">{{ $item->spk_number }}</a>
                                <span class="text-xs text-muted">{{ $item->valid_from->translatedFormat('d M Y') }} – {{ $item->effectiveUntil()?->translatedFormat('d M Y') }}</span>
                            </li>
                        @endforeach
                    </ul>
                </x-ui.card>
            @endif
        </div>
    </div>

    @php
        $decisionModals = array_filter([
            'return-credential' => $canRecommend ? ['Kembalikan berkas', 'Berkas kembali ke Bagian SDM untuk dilengkapi lalu diajukan ulang.', 'returnToHr', 'Alasan pengembalian', 'danger', 'Kembalikan'] : null,
            'establish-credential' => $canDecide ? ['Tetapkan SPK', 'SPK berlaku mulai hari ini selama 3 tahun. SPK lama pegawai ini (bila ada) berakhir sehari sebelumnya.', 'establish', 'Catatan (opsional)', 'primary', 'Tetapkan SPK'] : null,
            'reject-credential' => $canDecide ? ['Tolak berkas kredensial', 'Berkas yang ditolak tidak bisa diajukan lagi; Bagian SDM menyiapkan berkas baru bila perlu.', 'reject', 'Alasan penolakan', 'danger', 'Tolak'] : null,
        ]);
    @endphp
    @foreach ($decisionModals as $name => [$heading, $text, $method, $label, $variant, $button])
        <flux:modal :name="$name" class="w-full max-w-md">
            <form wire:submit="{{ $method }}" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">{{ $heading }}</h2>
                    <p class="text-sm text-muted">{{ $text }}</p>
                </div>
                <flux:textarea wire:model="decisionNote" :label="$label" rows="3" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" :variant="$variant">{{ $button }}</flux:button>
                </div>
            </form>
        </flux:modal>
    @endforeach
</div>
