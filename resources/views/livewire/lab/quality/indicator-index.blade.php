@php
    $selectClass = 'h-10 rounded-lg border border-line bg-white px-3 text-sm text-ink focus:outline-hidden focus:ring-2 focus:ring-primary-200';
    $format = fn ($indicator, $result) => $result?->result === null ? '–' : ($indicator->isCount() ? angka($result->result, 0).'×' : angka($result->result, 2).'%');
    $tally = $rows->countBy(fn ($r) => $r['result']?->outcome->value ?? 'no_data');
    $columns = [
        'IML-1' => ['code' => 'Kode', 'title' => 'Dokumen', 'revision' => 'Rev.', 'state' => 'Keadaan'],
        'IML-2' => ['item' => 'Alat', 'scenario' => 'Skenario', 'cpmk' => 'CPMK', 'needed' => 'Butuh', 'quantity' => 'Ada', 'condition' => 'Kondisi'],
        'IML-3' => ['session' => 'Sesi', 'date' => 'Diisi', 'ok_items' => 'Terpenuhi', 'items' => 'Butir', 'failed' => 'Belum terpenuhi'],
        'IML-4' => ['session' => 'Sesi', 'class' => 'Kelas', 'scheduled' => 'Jadwal', 'status' => 'Status', 'logbook' => 'Logbook'],
        'IML-5' => ['plan' => 'Kegiatan', 'due' => 'Jatuh tempo', 'done' => 'Terlaksana', 'action' => 'RTL'],
        'IML-6' => ['survey' => 'Survei', 'status' => 'Status', 'responses' => 'Respons', 'average' => 'Rata-rata (1–5)'],
        'IML-7' => ['number' => 'RTL', 'finding' => 'Temuan', 'pic' => 'PIC', 'due' => 'Target', 'status' => 'Status'],
    ];
@endphp
<div>
    <x-ui.page-header title="Indikator Mutu Lab"
        description="Tujuh indikator monitoring Panduan Bab 9.1, dihitung otomatis dari data harian (dokumen, alat, checklist, jadwal & logbook, pemeliharaan, survei, RTL). Target merupakan target mutu internal yang bisa disesuaikan.">
        <x-slot:actions>
            <flux:button variant="outline" icon="printer" :href="route('admin.quality.indicators.print', ['semester' => $term?->id])" target="_blank">Cetak</flux:button>
            <flux:button variant="outline" icon="document-arrow-down" :href="route('admin.report.semester', ['semester' => $term?->id])" wire:navigate>Laporan semester</flux:button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($term === null)
        <x-ui.card><x-ui.empty-state title="Belum ada semester" description="Tambahkan semester di Data Induk agar indikator bisa dihitung." /></x-ui.card>
    @else
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <label for="iml-term" class="text-sm font-semibold text-ink-2">Semester</label>
                <select id="iml-term" wire:model.live="termId" class="{{ $selectClass }}">
                    @foreach ($terms as $t)
                        <option value="{{ $t->id }}" @selected($t->id === $term->id)>{{ $t->name }}{{ $t->is_active ? ' (aktif)' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-sm">
                @if ($snapshot)
                    <x-ui.chip tone="success" dot>Ditetapkan {{ $snapshot->set_at->translatedFormat('d M Y H.i') }} oleh {{ $snapshot->setter?->name ?? '–' }}</x-ui.chip>
                    <flux:modal.trigger name="lab-reopen-form"><flux:button size="sm" variant="ghost" icon="lock-open">Buka penetapan</flux:button></flux:modal.trigger>
                @else
                    <span class="text-xs text-muted">Dihitung langsung sampai {{ $until->translatedFormat('d M Y') }}.</span>
                    <flux:button size="sm" variant="primary" icon="lock-closed" wire:click="setSnapshots" wire:confirm="Tetapkan capaian {{ $term->name }}? Angka akan dibekukan untuk laporan semester.">Tetapkan capaian semester</flux:button>
                @endif
            </div>
        </div>

        <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.stat label="Indikator" :value="$rows->count()" icon="chart-bar" />
            <x-ui.stat label="Tercapai" :value="$tally['achieved'] ?? 0" icon="check-circle" tone="success" />
            <x-ui.stat label="Belum tercapai" :value="$tally['not_achieved'] ?? 0" icon="x-circle" tone="danger" />
            <x-ui.stat label="Belum ada data / tidak berlaku" :value="($tally['no_data'] ?? 0) + ($tally['not_applicable'] ?? 0)" icon="minus-circle" tone="warning" />
        </div>

        <div class="card overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-5 py-3">#</th>
                        <th class="px-5 py-3">Indikator (Bab 9.1)</th>
                        <th class="px-5 py-3">Target</th>
                        <th class="px-5 py-3">Capaian</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($rows as $row)
                        @php($indicator = $row['indicator'])
                        @php($result = $row['result'])
                        <tr wire:key="iml-{{ $indicator->id }}" @class(['bg-primary-50/40' => $trace === $indicator->code])>
                            <td class="px-5 py-3 font-semibold text-muted">{{ $indicator->position }}</td>
                            <td class="px-5 py-3">
                                <span class="font-semibold text-ink">{{ $indicator->name }}</span>
                                <span class="block text-xs text-muted">Sumber bukti: {{ $indicator->source_text }}</span>
                                @foreach ($result?->warnings ?? [] as $warning)
                                    <span class="mt-1 flex items-center gap-1 text-xs text-warning-text"><flux:icon.exclamation-triangle variant="micro" /> {{ $warning }}</span>
                                @endforeach
                            </td>
                            <td class="px-5 py-3 text-ink-2">
                                {{ $indicator->isCount() ? '≥ '.angka($result?->target ?? $indicator->target_value, 0).'× / semester' : '≥ '.angka($result?->target ?? $indicator->target_value, 2).'%' }}
                                <span class="block text-xs text-muted">{{ $indicator->target_text }}</span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3">
                                <span class="font-display text-lg font-extrabold text-ink">{{ $format($indicator, $result) }}</span>
                                @if ($result?->denominator)
                                    <span class="block text-xs text-muted">{{ $result->numerator }} dari {{ $result->denominator }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-3">
                                @if ($result)<x-ui.chip :tone="$result->outcome->color()">{{ $result->outcome->label() }}</x-ui.chip>@endif
                                @foreach ($actions[$indicator->id] ?? [] as $a)
                                    <a href="{{ route('admin.quality.actions', ['cari' => $a->number]) }}" wire:navigate class="mt-1 block text-xs font-semibold text-primary-700 hover:underline">{{ $a->number }} · {{ $a->status->label() }}</a>
                                @endforeach
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex items-center justify-end gap-1 whitespace-nowrap">
                                    <flux:button size="sm" variant="ghost" icon="magnifying-glass" wire:click="toggleTrace({{ $indicator->id }})">Telusuri</flux:button>
                                    <flux:button size="sm" variant="ghost" icon="adjustments-horizontal" wire:click="openTarget({{ $indicator->id }})">Target</flux:button>
                                    @if ($result?->outcome === \App\Enums\MeasurementOutcome::NotAchieved)
                                        <flux:button size="sm" icon="plus" wire:click="actionForIndicator({{ $indicator->id }})">Buat RTL</flux:button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($traced && $traced['result'])
            @php($cols = $columns[$traced['indicator']->code] ?? [])
            <x-ui.card class="mt-6" padding="p-0">
                <div class="flex flex-wrap items-start justify-between gap-2 border-b border-line px-5 py-3">
                    <div>
                        <h2 class="text-base font-extrabold text-primary-900">Telusuri {{ $traced['indicator']->code }} · {{ $traced['indicator']->name }}</h2>
                        <p class="text-xs text-muted">{{ $traced['result']->note }}</p>
                    </div>
                    <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="toggleTrace(0)">Tutup</flux:button>
                </div>
                @if ($traced['result']->rows === [])
                    <p class="px-5 py-8 text-center text-sm text-muted">Belum ada data sumber pada semester ini.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-surface text-xs font-semibold text-muted">
                                <tr>
                                    @foreach ($cols as $label)<th class="px-4 py-2">{{ $label }}</th>@endforeach
                                    <th class="px-4 py-2">Memenuhi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($traced['result']->rows as $src)
                                    <tr>
                                        @foreach (array_keys($cols) as $key)
                                            @php($value = $src[$key] ?? null)
                                            <td class="px-4 py-2 text-ink-2">
                                                @if ($key === 'state')
                                                    @php($state = \App\Enums\ControlledDocumentState::tryFrom((string) $value))
                                                    <x-ui.chip :tone="$state?->color() ?? 'gray'">{{ $state?->label() ?? $value }}</x-ui.chip>
                                                @elseif (is_array($value))
                                                    {{ $value === [] ? '–' : implode('; ', $value) }}
                                                @elseif ($key === 'average' && $value !== null)
                                                    {{ angka($value, 2) }}
                                                @else
                                                    {{ $value === null || $value === '' ? '–' : $value }}
                                                @endif
                                            </td>
                                        @endforeach
                                        <td class="px-4 py-2">
                                            @if ($src['ok'] ?? false)
                                                <span class="inline-flex items-center gap-1 text-xs font-semibold text-success-text"><flux:icon.check-circle variant="micro" /> Ya</span>
                                            @else
                                                <span class="inline-flex items-center gap-1 text-xs font-semibold text-danger-text"><flux:icon.x-circle variant="micro" /> Belum</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-ui.card>
        @endif
    @endif

    <flux:modal name="lab-target-form" class="w-full max-w-md">
        <form wire:submit="saveTarget" class="space-y-4">
            <flux:heading size="lg">Ubah target indikator</flux:heading>
            <flux:text>Target pada Panduan adalah target mutu internal yang diusulkan untuk ditetapkan universitas.</flux:text>
            <flux:input type="number" step="0.01" min="0" wire:model="targetValue" label="Target" required />
            <flux:input wire:model="targetText" label="Keterangan target" maxlength="150" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="lab-reopen-form" class="w-full max-w-md">
        <form wire:submit="reopenSnapshots" class="space-y-4">
            <flux:heading size="lg">Buka penetapan capaian</flux:heading>
            <flux:text>Angka beku dihapus dan dihitung ulang langsung dari data. Alasan dicatat di riwayat.</flux:text>
            <flux:textarea wire:model="reopenReason" label="Alasan" rows="2" required />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="danger">Buka penetapan</flux:button>
            </div>
        </form>
    </flux:modal>

    @include('livewire.lab.quality._action-modal')
</div>
