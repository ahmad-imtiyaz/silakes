{{-- Editor kriteria rubrik (skala 1–4). Dipakai di dalam komponen Livewire yang punya properti
     $criteria serta method addCriterion() dan removeCriterion(index). --}}
@props(['criteria', 'weightTotal', 'locked' => false, 'emptyHint' => 'Klik Tambah kriteria untuk mulai.'])

<div>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm font-medium text-ink">Kriteria penilaian <span class="font-normal text-muted">· skala 1–4</span></p>
        <span @class(['inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-sm font-semibold', 'bg-success-bg text-success-text' => $weightTotal === 100, 'bg-warning-bg text-warning-text' => $weightTotal !== 100])>
            @if ($weightTotal === 100) <flux:icon.check-circle variant="micro" /> @else <flux:icon.exclamation-triangle variant="micro" /> @endif
            Total bobot {{ $weightTotal }}%
        </span>
    </div>
    <flux:error name="criteria" :deep="false" />

    <div class="mt-3 grid gap-4">
        @forelse ($criteria as $i => $criterion)
            <div wire:key="crit-{{ $i }}" class="rounded-2xl border border-line p-4">
                <div class="flex items-start gap-3">
                    <span class="mt-2 grid size-7 shrink-0 place-items-center rounded-full bg-primary-50 text-xs font-bold text-primary-700">{{ $i + 1 }}</span>
                    <div class="grid min-w-0 flex-1 gap-3 sm:grid-cols-[minmax(0,1fr)_120px]">
                        <div>
                            <flux:input wire:model="criteria.{{ $i }}.name" placeholder="mis. Ketepatan prosedur administrasi" aria-label="Nama kriteria {{ $i + 1 }}" />
                            <flux:error name="criteria.{{ $i }}.name" />
                        </div>
                        <div>
                            <flux:input type="number" wire:model.live.debounce.400ms="criteria.{{ $i }}.weight" min="1" max="100" aria-label="Bobot kriteria {{ $i + 1 }} dalam persen" placeholder="Bobot %" />
                            <flux:error name="criteria.{{ $i }}.weight" />
                        </div>
                    </div>
                    @unless ($locked)
                        <flux:button size="sm" variant="ghost" icon="trash" class="mt-1" wire:click="removeCriterion({{ $i }})" aria-label="Hapus kriteria {{ $i + 1 }}" />
                    @endunless
                </div>
                <div class="mt-3 grid gap-2 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ([1 => 'Belum memenuhi', 2 => 'Cukup', 3 => 'Baik', 4 => 'Sangat baik'] as $score => $hint)
                        <div>
                            <label for="lvl-{{ $i }}-{{ $score }}" class="mb-1 block text-xs font-semibold text-muted">Skor {{ $score }} · {{ $hint }}</label>
                            <textarea id="lvl-{{ $i }}-{{ $score }}" wire:model="criteria.{{ $i }}.levels.{{ $score }}" rows="3"
                                class="block min-h-24 w-full resize-none rounded-lg border border-line bg-white px-2.5 py-2 text-sm text-ink shadow-xs field-sizing-content focus:outline-hidden focus:ring-2 focus:ring-primary-200 disabled:bg-surface"></textarea>
                            <flux:error name="criteria.{{ $i }}.levels.{{ $score }}" />
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-dashed border-line px-4 py-8 text-center text-sm text-muted">Belum ada kriteria. {{ $emptyHint }}</div>
        @endforelse
    </div>

    @unless ($locked)
        <flux:button class="mt-3" variant="outline" icon="plus" wire:click="addCriterion">Tambah kriteria</flux:button>
    @endunless
</div>
