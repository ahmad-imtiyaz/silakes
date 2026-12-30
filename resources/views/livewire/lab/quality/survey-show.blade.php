@php
    $status = $survey->status;
    $roleLabels = ['mahasiswa' => 'Mahasiswa', 'dosen' => 'Dosen'];
@endphp
<div>
    <div class="mb-4">
        <a href="{{ route('admin.quality.surveys') }}" wire:navigate class="inline-flex items-center gap-1 text-sm font-semibold text-primary-700 hover:underline"><flux:icon.arrow-left variant="micro" /> Survei Kepuasan</a>
    </div>
    <x-ui.page-header :title="$survey->title"
        :description="$survey->term?->name.' · Responden: '.$survey->audience->label().' · '.($survey->opens_on || $survey->closes_on ? ($survey->opens_on?->translatedFormat('d M Y') ?? '…').' s.d. '.($survey->closes_on?->translatedFormat('d M Y') ?? '…') : 'tanpa batas tanggal')">
        <x-slot:actions>
            <x-ui.chip :tone="$status->color()" dot>{{ $status->label() }}</x-ui.chip>
            @if ($status === \App\Enums\LabSurveyStatus::Draft)
                <flux:button variant="ghost" icon="trash" wire:click="deleteSurvey" wire:confirm="Hapus survei draf ini?">Hapus</flux:button>
                <flux:button variant="outline" icon="pencil-square" wire:click="openForm">Ubah</flux:button>
                <flux:button variant="primary" icon="play" wire:click="openSurvey" wire:confirm="Buka survei? Setelah dibuka, pertanyaan tidak bisa diubah.">Buka survei</flux:button>
            @elseif ($status === \App\Enums\LabSurveyStatus::Open)
                <flux:button variant="primary" icon="stop" wire:click="closeSurvey" wire:confirm="Tutup survei sekarang?">Tutup survei</flux:button>
            @endif
            @if ($results['responses'] > 0)
                <flux:button variant="outline" icon="printer" :href="route('admin.quality.survey.print', $survey)" target="_blank">Cetak rekap</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Jawaban masuk" :value="$results['responses']" icon="inbox-arrow-down" />
        <x-ui.stat label="Rata-rata keseluruhan" :value="$results['average'] === null ? '–' : angka($results['average'], 2).' / 5'" icon="star" tone="success" />
        <x-ui.stat label="Pertanyaan bernilai rendah" :value="collect($results['questions'])->where('low', true)->count()" icon="arrow-trending-down" tone="danger" :hint="'Rata-rata < '.angka(\App\Lab\Quality\LabSurveyResults::LOW_SCORE, 1)" />
        <x-ui.stat label="Per peran" :value="collect($results['by_role'])->map(fn ($n, $r) => ($roleLabels[$r] ?? $r).' '.$n)->implode(' · ') ?: '–'" icon="user-group" tone="sky" />
    </div>

    @if ($status === \App\Enums\LabSurveyStatus::Draft)
        <x-ui.card class="mb-6">
            <h2 class="mb-3 text-base font-extrabold text-primary-900">Pratinjau pertanyaan</h2>
            <ol class="list-decimal space-y-1 pl-5 text-sm text-ink-2">
                @foreach ($survey->questions as $q)
                    <li>{{ $q['text'] }} <span class="text-xs text-muted">({{ ($q['type'] ?? 'scale') === 'scale' ? 'skala 1–5' : 'isian bebas, opsional' }})</span></li>
                @endforeach
            </ol>
        </x-ui.card>
    @elseif ($results['responses'] === 0)
        <x-ui.card><x-ui.empty-state image="kosong-data" title="Belum ada jawaban" description="Survei tampil di beranda responden selama dibuka. Rekap muncul di sini setelah ada jawaban." /></x-ui.card>
    @else
        <div class="card mb-6 overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">#</th>
                        <th class="px-4 py-3">Pertanyaan</th>
                        <th class="px-4 py-3">Rata-rata</th>
                        <th class="px-4 py-3">Sebaran nilai 1–5</th>
                        <th class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($results['questions'] as $i => $q)
                        <tr wire:key="q-{{ $q['key'] }}">
                            <td class="px-4 py-3 text-muted">{{ $i + 1 }}</td>
                            <td class="min-w-64 px-4 py-3 text-ink">{{ $q['text'] }}</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <span @class(['font-display text-lg font-extrabold', 'text-danger-text' => $q['low'], 'text-ink' => ! $q['low']])>{{ $q['average'] === null ? '–' : angka($q['average'], 2) }}</span>
                                <span class="block text-xs text-muted">{{ $q['count'] }} jawaban</span>
                            </td>
                            <td class="px-4 py-3">
                                @php($max = max(1, max($q['distribution'])))
                                <div class="flex h-10 items-end gap-1" aria-label="Sebaran nilai">
                                    @foreach ($q['distribution'] as $score => $n)
                                        <div class="flex w-7 flex-col items-center gap-0.5">
                                            <span class="text-[10px] text-muted">{{ $n }}</span>
                                            <div @class(['w-full rounded-t', 'bg-primary-500' => $score >= 4, 'bg-primary-300' => $score === 3, 'bg-danger/70' => $score <= 2]) style="height: {{ max(2, round($n / $max * 24)) }}px"></div>
                                            <span class="text-[10px] font-semibold text-ink-2">{{ $score }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right">
                                @if ($q['low'])
                                    <flux:button size="sm" icon="plus" wire:click="actionForQuestion({{ $i }})">Buat RTL</flux:button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
            <x-ui.card>
                <h2 class="mb-3 text-base font-extrabold text-primary-900">Saran dan masukan ({{ count($results['comments']) }})</h2>
                @forelse (collect($results['comments'])->sortBy('text') as $comment)
                    <blockquote class="mb-2 rounded-xl bg-surface px-4 py-2 text-sm text-ink-2">“{{ $comment['text'] }}”</blockquote>
                @empty
                    <p class="text-sm text-muted">Belum ada saran tertulis.</p>
                @endforelse
                <p class="mt-3 text-xs text-muted">Ditampilkan tanpa nama dan urutan pengisian untuk menjaga anonimitas.</p>
            </x-ui.card>
            <x-ui.card>
                <h2 class="mb-3 text-base font-extrabold text-primary-900">RTL dari survei ini</h2>
                @forelse ($actions as $a)
                    <a href="{{ route('admin.quality.actions', ['cari' => $a->number]) }}" wire:navigate class="mb-2 block rounded-xl border border-line px-3 py-2 text-sm hover:bg-surface">
                        <span class="font-mono text-xs font-semibold text-primary-800">{{ $a->number }}</span> <x-ui.chip :tone="$a->status->color()">{{ $a->status->label() }}</x-ui.chip>
                        <span class="mt-1 block text-ink-2">{{ $a->corrective_action }}</span>
                    </a>
                @empty
                    <p class="text-sm text-muted">Belum ada. Buat RTL dari pertanyaan bernilai rendah.</p>
                @endforelse
            </x-ui.card>
        </div>
    @endif

    @include('livewire.lab.quality._survey-form', ['surveyHeading' => 'Ubah survei draf'])
    @include('livewire.lab.quality._action-modal')
</div>
