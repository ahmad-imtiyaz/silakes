@php($weightSum = collect($evaluation->criteria)->where('included', true)->sum('weight'))
<div>
    <x-ui.page-header :title="'Evaluasi Pemasok '.$evaluation->evaluation_number" :back="route('sim.logistics.evaluations', $workspace)" back-label="Kembali ke Evaluasi Pemasok"
        :description="$evaluation->supplier->name.' · periode '.$evaluation->period_start->translatedFormat('d M Y').' – '.$evaluation->period_end->translatedFormat('d M Y').' · dihitung '.$evaluation->calculated_at?->translatedFormat('d M Y H:i')">
        <x-slot:actions>
            <flux:button icon="printer" :href="route('sim.logistics.evaluation.print', [$workspace, $evaluation->id])" target="_blank">Cetak lembar evaluasi</flux:button>
            @if ($canEdit)
                <flux:button variant="ghost" icon="arrow-path" wire:click="recalculate">Hitung ulang</flux:button>
                <flux:button icon="check" wire:click="save">Simpan</flux:button>
                <flux:button variant="primary" icon="paper-airplane" wire:click="submit" wire:confirm="Ajukan evaluasi {{ $evaluation->evaluation_number }}? Angka akan dihitung sekali lagi lalu dibekukan.">Ajukan</flux:button>
            @endif
            @if ($canDecide)
                <flux:button variant="danger" icon="no-symbol" wire:click="openDecision('reject')">Tolak</flux:button>
                <flux:button variant="primary" icon="check-badge" wire:click="openDecision('approve')">Setujui</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-primary-200 bg-primary-50 p-4 text-sm text-primary-700">
        <x-ui.chip :tone="$evaluation->status->color()" dot>{{ $evaluation->status->label() }}</x-ui.chip>
        <span>{{ $nextStep }}</span>
    </div>

    <div class="mb-6 grid gap-4 lg:grid-cols-3">
        <x-ui.card>
            <div class="text-sm text-muted">Nilai</div>
            <div class="mt-1 flex items-end gap-3">
                <div class="text-4xl font-extrabold tabular-nums text-primary-800">{{ $evaluation->score === null ? '–' : angka((float) $evaluation->score, 2) }}</div>
                @if ($evaluation->rating)<x-ui.chip :tone="$evaluation->rating->color()" dot>{{ $evaluation->rating->label() }}</x-ui.chip>@endif
            </div>
            @if ($evaluation->score === null)
                <p class="mt-2 text-sm text-warning-text">Belum ada transaksi pemasok ini pada periode tersebut, jadi tidak ada nilai.</p>
            @else
                <p class="mt-2 text-xs text-muted">Σ (persentase × bobot) ÷ {{ $weightSum }} (jumlah bobot kriteria yang punya data)</p>
            @endif
            <div class="mt-4 border-t border-line pt-3 text-sm">
                <div class="text-xs text-muted">Rekomendasi</div>
                <div class="font-semibold text-ink">{{ $evaluation->recommendation?->label() ?? '–' }}</div>
                @if ($suggested)<div class="text-xs text-muted">Saran dari kategori {{ $evaluation->rating->label() }}: {{ $suggested->label() }}</div>@endif
            </div>
        </x-ui.card>
        <x-ui.card class="lg:col-span-2">
            <dl class="grid gap-3 text-sm sm:grid-cols-2">
                <div><dt class="text-xs text-muted">Pemasok</dt><dd class="font-semibold text-ink">{{ $evaluation->supplier->name }}</dd><dd class="text-xs text-muted"><span class="font-mono">{{ $evaluation->supplier->code }}</span> · waktu tunggu {{ $evaluation->supplier->lead_time_days }} hari</dd></div>
                <div><dt class="text-xs text-muted">Periode</dt><dd class="font-semibold text-ink">{{ $evaluation->period_start->translatedFormat('d M Y') }} – {{ $evaluation->period_end->translatedFormat('d M Y') }}</dd></div>
                <div><dt class="text-xs text-muted">Disusun</dt><dd class="text-ink-2">{{ $evaluation->preparer?->name ?? '–' }}@if ($preparerRole) <span class="text-xs text-muted">({{ $preparerRole }})</span>@endif</dd></div>
                <div><dt class="text-xs text-muted">Diajukan</dt><dd class="text-ink-2">{{ $evaluation->submitted_at?->translatedFormat('d M Y H:i') ?? '–' }}</dd></div>
                @if ($evaluation->decided_at)
                    <div><dt class="text-xs text-muted">{{ $evaluation->status === \App\Enums\SupplierEvaluationStatus::Rejected ? 'Ditolak' : 'Disetujui' }}</dt><dd class="text-ink-2">{{ $evaluation->decider?->name ?? '–' }} <span class="text-xs text-muted">{{ $evaluation->decided_at->translatedFormat('d M Y H:i') }}</span></dd></div>
                    @if ($evaluation->decision_note)<div><dt class="text-xs text-muted">Catatan keputusan</dt><dd class="text-ink-2">{{ $evaluation->decision_note }}</dd></div>@endif
                @endif
            </dl>
        </x-ui.card>
    </div>

    <x-ui.card padding="p-0" class="mb-6 overflow-hidden">
        <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
        <div class="border-b border-line px-5 py-3"><h2 class="text-base font-extrabold text-primary-900">Rincian kriteria</h2></div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-5 py-2.5">Kriteria</th>
                        <th class="px-3 py-2.5 text-right">Angka</th>
                        <th class="px-3 py-2.5 text-right">Persentase</th>
                        <th class="px-3 py-2.5 text-right">Bobot</th>
                        <th class="px-5 py-2.5 text-right">Sumbangan ke nilai</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($evaluation->criteria as $criterion)
                        <tr wire:key="criterion-{{ $criterion['key'] }}" @class(['text-muted' => ! $criterion['included']])>
                            <td class="px-5 py-3"><span class="font-mono text-xs font-semibold text-primary-700">{{ $criterion['key'] }}</span> <span class="font-semibold {{ $criterion['included'] ? 'text-ink' : '' }}">{{ $criterion['label'] }}</span></td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ $criterion['denominator'] > 0 ? number_format($criterion['numerator'], 0, ',', '.').' / '.number_format($criterion['denominator'], 0, ',', '.').' '.$criterion['unit'] : 'tidak ada data' }}</td>
                            <td class="px-3 py-3 text-right tabular-nums font-semibold">{{ $criterion['percent'] === null ? '–' : angka($criterion['percent'], 2).'%' }}</td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ $criterion['weight'] }}</td>
                            <td class="px-5 py-3 text-right tabular-nums">{{ $criterion['included'] && $weightSum > 0 ? angka($criterion['percent'] * $criterion['weight'] / $weightSum, 2) : 'tidak dihitung' }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="border-t-2 border-line font-semibold">
                        <td colspan="4" class="px-5 py-3 text-right">Nilai</td>
                        <td class="px-5 py-3 text-right tabular-nums text-primary-800">{{ $evaluation->score === null ? '–' : angka((float) $evaluation->score, 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </x-ui.card>

    <h2 class="mb-3 text-lg font-extrabold text-primary-900">Dokumen asal angka</h2>
    <div class="mb-6 space-y-3">
        @foreach ($evaluation->criteria as $criterion)
            <details class="group rounded-2xl border border-line bg-white" wire:key="sources-{{ $criterion['key'] }}" @if ($loop->first) open @endif>
                <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 px-5 py-3">
                    <span><span class="font-mono text-xs font-semibold text-primary-700">{{ $criterion['key'] }}</span> <span class="font-semibold text-ink">{{ $criterion['label'] }}</span> <span class="text-xs text-muted">· {{ count($criterion['sources']) }} dokumen</span></span>
                    <flux:icon.chevron-down class="size-4 text-muted transition group-open:rotate-180" />
                </summary>
                <div class="overflow-x-auto border-t border-line">
                    @if ($criterion['sources'] === [])
                        <p class="px-5 py-3 text-sm text-muted">{{ $criterion['key'] === 'E-4' ? 'Belum ada tagihan pemasok yang dicatat pada periode ini (menu Keuangan › Belanja & Utang Pemasok).' : 'Tidak ada transaksi pada periode ini.' }}</p>
                    @else
                        <table class="w-full text-left text-sm">
                            <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                                <tr>
                                    @switch($criterion['key'])
                                        @case('E-1')<th class="px-5 py-2">Bukti penerimaan</th><th class="px-3 py-2">Pesanan</th><th class="px-3 py-2">Diterima</th><th class="px-3 py-2">Janji datang</th>@break
                                        @case('E-2')<th class="px-5 py-2">Pesanan</th><th class="px-3 py-2">Janji datang</th><th class="px-3 py-2 text-right">Dipesan</th><th class="px-3 py-2 text-right">Datang</th>@break
                                        @case('E-3')<th class="px-5 py-2">Bukti penerimaan</th><th class="px-3 py-2">Pesanan</th><th class="px-3 py-2 text-right">Datang</th><th class="px-3 py-2 text-right">Lolos</th>@break
                                        @default<th class="px-5 py-2">Tagihan pemasok</th><th class="px-3 py-2">Barang</th><th class="px-3 py-2 text-right">Harga ditagih</th><th class="px-3 py-2 text-right">Harga pesanan</th>
                                    @endswitch
                                    <th class="px-5 py-2">Hasil</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($criterion['sources'] as $source)
                                    <tr>
                                        @switch($criterion['key'])
                                            @case('E-1')
                                                <td class="px-5 py-2 font-mono text-xs">{{ $source['number'] }}</td><td class="px-3 py-2 font-mono text-xs">{{ $source['order'] }}</td>
                                                <td class="px-3 py-2">{{ \Carbon\CarbonImmutable::parse($source['date'])->translatedFormat('d M Y') }}</td><td class="px-3 py-2">{{ \Carbon\CarbonImmutable::parse($source['expected'])->translatedFormat('d M Y') }}</td>
                                                @break
                                            @case('E-2')
                                                <td class="px-5 py-2 font-mono text-xs">{{ $source['number'] }}</td><td class="px-3 py-2">{{ \Carbon\CarbonImmutable::parse($source['expected'])->translatedFormat('d M Y') }}</td>
                                                <td class="px-3 py-2 text-right tabular-nums">{{ number_format($source['ordered'], 0, ',', '.') }}</td><td class="px-3 py-2 text-right tabular-nums">{{ number_format($source['delivered'], 0, ',', '.') }}</td>
                                                @break
                                            @case('E-3')
                                                <td class="px-5 py-2 font-mono text-xs">{{ $source['number'] }}</td><td class="px-3 py-2 font-mono text-xs">{{ $source['order'] }}</td>
                                                <td class="px-3 py-2 text-right tabular-nums">{{ number_format($source['delivered'], 0, ',', '.') }}</td><td class="px-3 py-2 text-right tabular-nums">{{ number_format($source['accepted'], 0, ',', '.') }}</td>
                                                @break
                                            @default
                                                <td class="px-5 py-2"><span class="font-mono text-xs">{{ $source['number'] }}</span><div class="text-xs text-muted">{{ $source['register'] }}</div></td><td class="px-3 py-2">{{ $source['item'] }}</td>
                                                <td class="px-3 py-2 text-right tabular-nums">{{ rupiah($source['billed']) }}</td><td class="px-3 py-2 text-right tabular-nums">{{ rupiah($source['ordered']) }}</td>
                                        @endswitch
                                        <td class="px-5 py-2"><x-ui.chip :tone="$source['ok'] ? 'success' : 'danger'">{{ $source['note'] }}</x-ui.chip></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </details>
        @endforeach
    </div>

    @if ($recalls !== [])
        <div class="mb-6 rounded-2xl border border-sky/30 bg-white p-4 text-sm">
            <div class="mb-2 flex items-center gap-2 font-semibold text-ink"><flux:icon.information-circle class="size-5 text-sky" /> Penarikan bets dalam periode (informasi, tidak dinilai)</div>
            <ul class="space-y-1 text-ink-2">
                @foreach ($recalls as $recall)
                    <li><span class="font-mono text-xs">{{ $recall['number'] }}</span> · {{ $recall['date']->translatedFormat('d M Y') }} · {{ $recall['item']?->name }} bets {{ $recall['batch'] }}: {{ $recall['reason'] }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <x-ui.card>
        <h2 class="mb-3 text-base font-extrabold text-primary-900">Catatan dan rekomendasi</h2>
        @if ($canEdit)
            <div class="grid gap-4 lg:grid-cols-2">
                <div class="space-y-4">
                    <flux:select wire:model.live="recommendation" label="Rekomendasi">
                        <flux:select.option value="">– Pilih rekomendasi –</flux:select.option>
                        @foreach ($recommendations as $option)
                            <flux:select.option value="{{ $option->value }}">{{ $option->label() }}{{ $suggested === $option ? ' (saran)' : '' }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    @if ($suggested && $recommendation !== '' && $recommendation !== $suggested->value)
                        <flux:textarea wire:model="reason" label="Alasan rekomendasi berbeda dari saran" rows="2" placeholder="Wajib diisi" />
                    @endif
                </div>
                <flux:textarea wire:model="notes" label="Catatan evaluasi (opsional)" rows="4" />
            </div>
        @else
            <dl class="grid gap-3 text-sm sm:grid-cols-2">
                <div><dt class="text-xs text-muted">Rekomendasi</dt><dd class="font-semibold text-ink">{{ $evaluation->recommendation?->label() ?? '–' }}</dd>@if ($evaluation->recommendation_reason)<dd class="text-ink-2">Alasan: {{ $evaluation->recommendation_reason }}</dd>@endif</div>
                <div><dt class="text-xs text-muted">Catatan</dt><dd class="text-ink-2">{{ $evaluation->notes ?? '–' }}</dd></div>
            </dl>
        @endif
    </x-ui.card>

    @if ($canDecide)
        <flux:modal name="approve-evaluation" class="w-full max-w-md">
            <form wire:submit="approve" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Setujui evaluasi {{ $evaluation->evaluation_number }}</h2>
                    <p class="text-sm text-muted">Nilai {{ angka((float) $evaluation->score, 2) }} ({{ $evaluation->rating?->label() }}) dengan rekomendasi "{{ $evaluation->recommendation?->label() }}".</p>
                </div>
                <flux:textarea wire:model="decisionNote" label="Catatan (opsional)" rows="2" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Setujui</flux:button>
                </div>
            </form>
        </flux:modal>

        <flux:modal name="reject-evaluation" class="w-full max-w-md">
            <form wire:submit="reject" class="space-y-4">
                <h2 class="text-lg font-extrabold text-primary-900">Tolak evaluasi {{ $evaluation->evaluation_number }}</h2>
                <flux:textarea wire:model="decisionNote" label="Alasan penolakan" rows="3" placeholder="mis. Periode evaluasi belum mencakup pesanan terakhir" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="danger">Tolak evaluasi</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
