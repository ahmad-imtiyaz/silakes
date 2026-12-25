<div>
    <x-ui.page-header title="Templat Rubrik" description="Rubrik siap pakai untuk langkah Rubrik di wizard skenario. Skenario selalu menyimpan salinannya sendiri, jadi mengubah templat tidak mengubah skenario atau nilai yang sudah ada.">
        <x-slot:actions>
            <flux:button variant="primary" icon="plus" :href="route('lecturer.rubrics.create')" wire:navigate>Buat templat</flux:button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex rounded-xl bg-white p-1 ring-1 ring-line" role="tablist" aria-label="Kelompok templat">
            @foreach (\App\Livewire\Lecturer\Rubrics\RubricIndex::TABS as $key => $label)
                <button type="button" role="tab" wire:click="setTab('{{ $key }}')" aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
                    @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition duration-150', 'bg-primary-50 text-primary-700' => $tab === $key, 'text-muted hover:text-ink' => $tab !== $key])>
                    {{ $label }} <span class="ml-1 text-xs font-medium opacity-70">{{ $counts[$key] }}</span>
                </button>
            @endforeach
        </div>
        <div class="w-full sm:w-72">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari nama templat" aria-label="Cari templat rubrik" />
        </div>
    </div>

    <div wire:loading.delay.class="opacity-60" wire:target="setTab, search" class="transition-opacity">
        @if ($templates->isEmpty())
            <x-ui.card>
                <x-ui.empty-state image="kosong-nilai" title="{{ $tab === 'saya' && trim($search) === '' ? 'Belum ada templat milik Anda' : 'Tidak ada templat yang cocok' }}"
                    description="{{ $tab === 'saya' ? 'Susun kriteria penilaian sekali, lalu pakai lagi untuk banyak skenario. Bisa juga menyalin templat dosen lain.' : 'Belum ada templat dari dosen lain, atau kata kunci tidak ditemukan.' }}">
                    @if ($tab === 'saya')<flux:button variant="primary" icon="plus" :href="route('lecturer.rubrics.create')" wire:navigate>Buat templat</flux:button>@endif
                </x-ui.empty-state>
            </x-ui.card>
        @else
            <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($templates as $template)
                    @php($mine = $template->owner_id === auth()->id())
                    @php($tones = ['bg-primary', 'bg-teal', 'bg-sky', 'bg-primary-300', 'bg-warning', 'bg-success', 'bg-primary-800', 'bg-danger'])
                    <article wire:key="rb-{{ $template->id }}" class="card card-hover flex flex-col p-5">
                        <div class="flex items-start gap-3">
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-primary-50 text-primary"><flux:icon.clipboard-document-list class="size-5" /></span>
                            <div class="min-w-0">
                                <h2 class="font-bold leading-snug text-ink">{{ $template->name }}</h2>
                                <p class="text-xs text-muted">{{ $template->criteria->count() }} kriteria · {{ $mine ? 'Milik Anda' : 'Oleh '.$template->owner?->name }}</p>
                            </div>
                        </div>

                        <div class="mt-4 flex h-2.5 overflow-hidden rounded-full bg-primary-50" role="img" aria-label="Bobot: {{ $template->criteria->map(fn ($c) => $c->name.' '.(int) $c->weight.'%')->implode(', ') }}">
                            @foreach ($template->criteria as $i => $criterion)
                                <span class="{{ $tones[$i % count($tones)] }} h-full border-r-2 border-white last:border-0" style="width: {{ (float) $criterion->weight }}%"></span>
                            @endforeach
                        </div>
                        <ul class="mt-3 space-y-1.5 text-sm">
                            @foreach ($template->criteria as $i => $criterion)
                                <li class="flex items-center justify-between gap-3">
                                    <span class="flex min-w-0 items-center gap-2 text-ink-2"><span class="{{ $tones[$i % count($tones)] }} size-2.5 shrink-0 rounded-full" aria-hidden="true"></span><span class="truncate">{{ $criterion->name }}</span></span>
                                    <span class="font-semibold text-ink">{{ (int) $criterion->weight }}%</span>
                                </li>
                            @endforeach
                        </ul>

                        <div class="mt-auto pt-5"><div class="flex items-center justify-between gap-2 border-t border-line pt-4">
                            <flux:button size="sm" variant="ghost" icon="eye" wire:click="preview({{ $template->id }})">Pratinjau</flux:button>
                            <div class="flex gap-1">
                                <flux:button size="sm" variant="ghost" icon="document-duplicate" wire:click="duplicate({{ $template->id }})">Salin</flux:button>
                                @if ($mine)
                                    <flux:button size="sm" variant="primary" icon="pencil-square" :href="route('lecturer.rubrics.edit', $template)" wire:navigate>Ubah</flux:button>
                                    <flux:dropdown position="bottom" align="end">
                                        <flux:button size="sm" variant="ghost" icon="ellipsis-horizontal" aria-label="Aksi lain untuk {{ $template->name }}" />
                                        <flux:menu>
                                            <flux:menu.item icon="trash" variant="danger" wire:click="delete({{ $template->id }})"
                                                wire:confirm="Hapus templat {{ $template->name }}? Skenario yang pernah memakainya tidak terpengaruh.">Hapus</flux:menu.item>
                                        </flux:menu>
                                    </flux:dropdown>
                                @endif
                            </div>
                        </div></div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>

    <flux:modal name="rubric-preview" class="w-full max-w-4xl">
        @if ($previewing)
            <div class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">{{ $previewing->name }}</h2>
                    <p class="text-sm text-muted">Oleh {{ $previewing->owner?->name }} · nilai akhir = Σ (skor ÷ 4 × bobot)</p>
                </div>
                <div class="overflow-x-auto rounded-2xl border border-line">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-4 py-2.5">Kriteria</th>
                                <th class="px-4 py-2.5 text-center">Bobot</th>
                                @foreach ([1 => 'Belum memenuhi', 2 => 'Cukup', 3 => 'Baik', 4 => 'Sangat baik'] as $score => $label)
                                    <th class="px-4 py-2.5">{{ $score }} · {{ $label }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line align-top">
                            @foreach ($previewing->criteria as $criterion)
                                <tr>
                                    <td class="px-4 py-3 font-semibold text-ink">{{ $criterion->name }}</td>
                                    <td class="px-4 py-3 text-center font-bold text-primary-700">{{ (int) $criterion->weight }}%</td>
                                    @foreach (range(1, 4) as $score)
                                        <td class="px-4 py-3 text-ink-2">{{ $criterion->levels->firstWhere('score', $score)?->descriptor }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="flex justify-end"><flux:modal.close><flux:button>Tutup</flux:button></flux:modal.close></div>
            </div>
        @endif
    </flux:modal>
</div>
