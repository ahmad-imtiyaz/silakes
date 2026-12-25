@php
    $runOf = fn ($model, \App\Enums\ChecklistType $type) => $model->checklistRuns->first(fn ($run) => $run->template?->type === $type);
    $score = fn ($run) => collect($run->results)->where('ok', true)->count().'/'.count($run->results);
@endphp
<div>
    <x-ui.page-header title="Checklist Lab"
        description="Kesiapan sebelum kegiatan dan penutupan sesudahnya (Panduan Bab 6.2 & 7.2), serta pemeriksaan keselamatan (K3) tiap ruang (Bab 8.2). Hasil kesiapan dan penutupan otomatis menjadi kondisi awal/akhir di logbook." />

    @if ($readOnly)
        <div class="mb-5 flex items-center gap-3 rounded-2xl bg-primary-50 px-4 py-3 text-sm text-primary-700">
            <flux:icon.eye variant="mini" /> <span><strong>Mode lihat.</strong> Checklist diisi laboran.</span>
        </div>
    @endif

    {{-- Kegiatan minggu ini --}}
    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-lg font-extrabold text-primary-900">Kesiapan & penutupan kegiatan</h2>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" wire:click="shiftWeek(-1)" class="grid size-9 place-items-center rounded-lg text-ink-2 hover:bg-white" aria-label="7 hari sebelumnya"><flux:icon.chevron-left variant="mini" /></button>
            <span class="min-w-40 text-center text-sm font-semibold text-ink">{{ $weekLabel }}</span>
            <button type="button" wire:click="shiftWeek(1)" class="grid size-9 place-items-center rounded-lg text-ink-2 hover:bg-white" aria-label="7 hari berikutnya"><flux:icon.chevron-right variant="mini" /></button>
            <flux:button size="sm" variant="outline" wire:click="thisWeek">Hari ini</flux:button>
            <input type="date" wire:model.live="from" aria-label="Mulai tanggal" class="h-9 rounded-lg border border-line bg-white px-3 text-sm text-ink">
        </div>
    </div>

    <div wire:loading.delay.class="opacity-60" wire:target="shiftWeek, thisWeek, from" class="mb-8 transition-opacity">
        @if ($activities->isEmpty())
            <x-ui.card><x-ui.empty-state image="kosong-jadwal" title="Tidak ada kegiatan di rentang ini" description="Sesi praktikum dan pemakaian ruang yang disetujui akan tampil di sini untuk dicek kesiapan dan penutupannya." /></x-ui.card>
        @else
            <div class="card overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr><th class="px-5 py-3">Waktu</th><th class="px-5 py-3">Kegiatan</th><th class="px-5 py-3">Ruang</th><th class="px-5 py-3">Kesiapan</th><th class="px-5 py-3">Penutupan</th></tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($activities as $activity)
                            @php($model = $activity['model'])
                            <tr wire:key="act-{{ $activity['type'] }}-{{ $model->id }}">
                                <td class="whitespace-nowrap px-5 py-3 text-ink-2">{{ $activity['starts_at']->translatedFormat('D, d M') }}<span class="block text-xs text-muted">{{ $activity['starts_at']->format('H:i') }}–{{ $activity['ends_at']->format('H:i') }}</span></td>
                                <td class="px-5 py-3">
                                    <span class="font-semibold text-ink">{{ $activity['title'] }}</span>
                                    <span class="block text-xs text-muted">{{ $activity['type'] === 'booking' ? 'Pemakaian ruang · ' : '' }}{{ $activity['subtitle'] }}</span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-ink-2">{{ $activity['room'] ?? '–' }}</td>
                                @foreach ([\App\Enums\ChecklistType::Readiness, \App\Enums\ChecklistType::Closing] as $type)
                                    @php($run = $runOf($model, $type))
                                    <td class="whitespace-nowrap px-5 py-3">
                                        @if ($run)
                                            <button type="button" wire:click="viewRun({{ $run->id }})" class="text-left">
                                                <x-ui.chip :tone="$run->all_ok ? 'success' : 'warning'" dot>{{ $run->all_ok ? 'Lengkap' : 'Ada catatan' }} · {{ $score($run) }}</x-ui.chip>
                                                <span class="mt-0.5 block text-xs text-muted">{{ $run->run_at->translatedFormat('d M H:i') }}</span>
                                            </button>
                                        @elseif ($type === \App\Enums\ChecklistType::Closing && $activity['starts_at']->isFuture())
                                            <span class="text-xs text-muted">Setelah kegiatan</span>
                                        @elseif (! $readOnly)
                                            <flux:button size="sm" :variant="$type === \App\Enums\ChecklistType::Readiness ? 'primary' : 'outline'" icon="clipboard-document-check"
                                                wire:click="openRun('{{ $type->value }}', '{{ $activity['type'] }}', {{ $model->id }})">Isi</flux:button>
                                        @else
                                            <x-ui.chip tone="gray">Belum</x-ui.chip>
                                        @endif
                                        @if ($run && ! $readOnly)
                                            <button type="button" wire:click="openRun('{{ $type->value }}', '{{ $activity['type'] }}', {{ $model->id }})" class="ml-1 text-xs font-semibold text-primary hover:text-primary-700">Isi ulang</button>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- K3 per ruang --}}
    <h2 class="mb-1 text-lg font-extrabold text-primary-900">Keselamatan & keamanan (K3) per ruang</h2>
    <p class="mb-3 text-sm text-muted">Disarankan diperiksa minimal sebulan sekali: APAR, P3K, jalur evakuasi, instalasi listrik, nomor darurat.</p>
    <div class="mb-8 grid gap-4 md:grid-cols-3">
        @foreach ($rooms as $room)
            @php($k3 = $runOf($room, \App\Enums\ChecklistType::K3))
            @php($stale = $k3 === null || $k3->run_at->lt(now()->subMonth()))
            <div wire:key="room-{{ $room->id }}" class="card flex flex-col p-5">
                <div class="flex items-start justify-between gap-2">
                    <span class="grid size-10 place-items-center rounded-xl bg-teal-bg text-teal"><flux:icon.shield-check class="size-5" /></span>
                    @if ($k3)
                        <x-ui.chip :tone="! $k3->all_ok ? 'warning' : ($stale ? 'gray' : 'success')" dot>{{ ! $k3->all_ok ? 'Ada catatan' : ($stale ? 'Perlu diperiksa ulang' : 'Aman') }}</x-ui.chip>
                    @else
                        <x-ui.chip tone="gray">Belum pernah</x-ui.chip>
                    @endif
                </div>
                <div class="mt-3 font-bold text-ink">{{ $room->name }}</div>
                <div class="flex-1 text-xs text-muted">{{ $k3 ? 'Terakhir '.$k3->run_at->translatedFormat('d M Y').' · '.$score($k3).' butir' : 'Belum ada pemeriksaan K3.' }}</div>
                <div class="mt-4 flex gap-2">
                    @unless ($readOnly)
                        <flux:button size="sm" :variant="$stale ? 'primary' : 'outline'" icon="shield-check" wire:click="openRun('k3', 'room', {{ $room->id }})">Periksa K3</flux:button>
                    @endunless
                    @if ($k3)
                        <flux:button size="sm" variant="ghost" wire:click="viewRun({{ $k3->id }})">Lihat</flux:button>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    {{-- Riwayat --}}
    <h2 class="mb-3 text-lg font-extrabold text-primary-900">Riwayat pengisian</h2>
    @if ($history->isEmpty())
        <x-ui.card><x-ui.empty-state image="kosong-data" title="Belum ada checklist yang diisi" description="Setiap pengisian checklist tersimpan di sini sebagai bukti." /></x-ui.card>
    @else
        <div class="card overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                    <tr><th class="px-5 py-3">Diisi</th><th class="px-5 py-3">Checklist</th><th class="px-5 py-3">Untuk</th><th class="px-5 py-3">Hasil</th><th class="px-5 py-3">Petugas</th><th class="px-5 py-3"><span class="sr-only">Aksi</span></th></tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($history as $run)
                        <tr wire:key="h-{{ $run->id }}">
                            <td class="whitespace-nowrap px-5 py-3 text-ink-2">{{ $run->run_at->translatedFormat('d M Y H:i') }}</td>
                            <td class="px-5 py-3 text-ink">{{ $run->template->type->label() }}</td>
                            <td class="px-5 py-3 text-ink-2">{{ $this->targetLabel($run->runnable) }}</td>
                            <td class="px-5 py-3"><x-ui.chip :tone="$run->all_ok ? 'success' : 'warning'" dot>{{ $score($run) }} terpenuhi</x-ui.chip></td>
                            <td class="whitespace-nowrap px-5 py-3 text-ink-2">{{ $run->runBy->name }}</td>
                            <td class="px-5 py-3 text-right"><button type="button" wire:click="viewRun({{ $run->id }})" class="text-sm font-semibold text-primary hover:text-primary-700">Lihat</button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $history->links() }}</div>
    @endif

    @unless ($readOnly)
        <flux:modal name="checklist-form" class="w-full max-w-2xl">
            @if ($formTemplate)
                <form wire:submit="save" class="space-y-4">
                    <div>
                        <flux:heading size="lg">{{ $formTemplate->name }}</flux:heading>
                        <flux:text class="mt-1">{{ $formTarget }}</flux:text>
                    </div>
                    @if ($formEquipment && $formEquipment->isNotEmpty())
                        <div class="rounded-xl bg-primary-50 px-4 py-3 text-sm text-primary-800">
                            <span class="font-semibold">Alat yang dibutuhkan skenario:</span>
                            {{ $formEquipment->map(fn ($item) => $item->name.' ×'.$item->pivot->quantity_needed.' ('.$item->condition->label().')')->implode(', ') }}
                        </div>
                    @endif
                    <div class="flex justify-end"><button type="button" wire:click="checkAll" class="text-sm font-semibold text-primary hover:text-primary-700">Centang semua</button></div>
                    <ol class="space-y-2">
                        @foreach ($formTemplate->items as $index => $item)
                            <li wire:key="ans-{{ $index }}" @class(['rounded-xl border p-3', 'border-success/40 bg-success-bg/40' => $answers[$index]['ok'] ?? false, 'border-line' => ! ($answers[$index]['ok'] ?? false)])>
                                <label class="flex cursor-pointer items-start gap-3 text-sm">
                                    <input type="checkbox" wire:model.live="answers.{{ $index }}.ok" class="mt-0.5 size-4 accent-primary">
                                    <span class="text-ink">{{ $item }}</span>
                                </label>
                                @unless ($answers[$index]['ok'] ?? false)
                                    <input type="text" wire:model="answers.{{ $index }}.note" placeholder="Catatan bila belum terpenuhi" maxlength="255" aria-label="Catatan {{ $item }}"
                                        class="mt-2 h-9 w-full rounded-lg border border-line bg-white px-3 text-sm text-ink placeholder:text-muted focus:outline-hidden focus:ring-2 focus:ring-primary-200">
                                    <flux:error name="answers.{{ $index }}.note" />
                                @endunless
                            </li>
                        @endforeach
                    </ol>
                    <div class="flex justify-end gap-2">
                        <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                        <flux:button type="submit" variant="primary">Simpan checklist</flux:button>
                    </div>
                </form>
            @endif
        </flux:modal>
    @endunless

    <flux:modal name="checklist-view" class="w-full max-w-xl">
        @if ($viewed)
            <div class="space-y-4">
                <div>
                    <x-ui.chip :tone="$viewed->all_ok ? 'success' : 'warning'" dot>{{ $score($viewed) }} terpenuhi</x-ui.chip>
                    <flux:heading size="lg" class="mt-2">{{ $viewed->template->name }}</flux:heading>
                    <flux:text class="mt-1">{{ $this->targetLabel($viewed->runnable) }} · diisi {{ $viewed->runBy->name }}, {{ $viewed->run_at->translatedFormat('d M Y H:i') }}</flux:text>
                </div>
                <ul class="space-y-2 text-sm">
                    @foreach ($viewed->results as $row)
                        <li class="flex items-start gap-2">
                            @if ($row['ok'])<flux:icon.check-circle variant="mini" class="mt-0.5 shrink-0 text-success" />@else<flux:icon.exclamation-circle variant="mini" class="mt-0.5 shrink-0 text-warning-text" />@endif
                            <span><span class="text-ink">{{ $row['item'] }}</span>@if (! empty($row['note']))<span class="block text-xs text-warning-text">{{ $row['note'] }}</span>@endif</span>
                        </li>
                    @endforeach
                </ul>
                <div class="flex justify-end"><flux:modal.close><flux:button variant="outline">Tutup</flux:button></flux:modal.close></div>
            </div>
        @endif
    </flux:modal>
</div>
