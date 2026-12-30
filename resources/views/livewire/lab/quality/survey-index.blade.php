<div>
    <x-ui.page-header title="Survei Kepuasan"
        description="Evaluasi kepuasan pengguna lab minimal satu kali per semester (Panduan Bab 9.1 indikator 6). Survei diisi dosen dan/atau mahasiswa dari beranda masing-masing secara anonim.">
        <x-slot:actions>
            <flux:button variant="primary" icon="plus" wire:click="openForm">Susun survei</flux:button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($surveys->isEmpty())
        <x-ui.card>
            <x-ui.empty-state image="kosong-data" title="Belum ada survei" description="Susun survei kepuasan semester ini. Pertanyaan bawaan sudah disiapkan dan bisa diubah." />
        </x-ui.card>
    @else
        <div class="card overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">Survei</th>
                        <th class="px-4 py-3">Semester</th>
                        <th class="px-4 py-3">Responden</th>
                        <th class="px-4 py-3">Periode</th>
                        <th class="px-4 py-3">Jawaban</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($surveys as $survey)
                        <tr wire:key="svy-{{ $survey->id }}" class="hover:bg-surface/60">
                            <td class="px-4 py-3 font-semibold text-ink">{{ $survey->title }}</td>
                            <td class="px-4 py-3 text-ink-2">{{ $survey->term?->name }}</td>
                            <td class="px-4 py-3 text-ink-2">{{ $survey->audience->label() }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-ink-2">{{ $survey->opens_on?->translatedFormat('d M Y') ?? '–' }} – {{ $survey->closes_on?->translatedFormat('d M Y') ?? '–' }}</td>
                            <td class="px-4 py-3 font-semibold text-ink">{{ $survey->responses_count }}</td>
                            <td class="px-4 py-3"><x-ui.chip :tone="$survey->status->color()">{{ $survey->status->label() }}</x-ui.chip></td>
                            <td class="px-4 py-3 text-right"><flux:button size="sm" variant="ghost" icon="arrow-right" :href="route('admin.quality.survey', $survey)" wire:navigate>Buka</flux:button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @include('livewire.lab.quality._survey-form', ['surveyHeading' => 'Susun survei kepuasan'])
</div>
