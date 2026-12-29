<div>
    <x-ui.page-header title="Penilaian" description="Hasil kerja kelompok dari semua sesi Anda. Yang sudah dikumpulkan dan menunggu nilai tampil paling atas." />

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-ui.stat label="Perlu dinilai" :value="$counts['perlu']" icon="inbox-arrow-down" tone="warning" hint="Sudah dikumpulkan mahasiswa" />
        <x-ui.stat label="Sudah dinilai" :value="$counts['dinilai']" icon="check-badge" tone="success" />
        <x-ui.stat label="Rata-rata nilai rubrik" :value="\App\Grading\GradeRecap::number($average)" icon="chart-bar" tone="sky" hint="Dari hasil yang sudah dinilai" />
    </div>

    {{-- Rekap per kelas & CPMK (rancangan 17 bagian C, deck hal. 13) --}}
    @php($classes = $this->sessions->pluck('practicumClass')->unique('id')->sortBy(fn ($c) => $c->course->code.' '.$c->name)->values())
    @if ($classes->isNotEmpty())
        <div class="mb-6 flex flex-wrap items-center gap-2 rounded-2xl border border-line bg-white px-4 py-3">
            <span class="mr-1 flex items-center gap-1.5 text-sm font-semibold text-ink"><flux:icon.chart-bar-square variant="mini" class="text-primary-500" /> Rekap kelas &amp; CPMK:</span>
            @foreach ($classes as $class)
                <flux:button size="sm" variant="ghost" :href="route('lecturer.classes.show', ['practicumClass' => $class->id, 'tab' => 'nilai'])" wire:navigate>{{ $class->course->code }} · Kelas {{ $class->name }}</flux:button>
            @endforeach
        </div>
    @endif

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex flex-wrap rounded-xl border border-line bg-white p-1" role="tablist" aria-label="Saring menurut status">
            @foreach (\App\Livewire\Lecturer\Grading\GradingIndex::TABS as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                    @class(['inline-flex min-h-9 items-center gap-2 rounded-lg px-3.5 text-sm font-semibold transition', 'bg-primary text-white' => $tab === $key, 'text-ink-2 hover:text-primary-700' => $tab !== $key])>
                    {{ $label }}
                    <span @class(['rounded-full px-1.5 text-xs', 'bg-white/20' => $tab === $key, 'bg-surface text-muted' => $tab !== $key])>{{ $counts[$key] }}</span>
                </button>
            @endforeach
        </div>
        <div class="flex w-full items-center gap-2 sm:w-auto">
            <flux:select wire:model.live="sessionId" aria-label="Saring menurut sesi" class="sm:w-80">
                <flux:select.option value="">Semua sesi</flux:select.option>
                @foreach ($this->sessions as $s)
                    <flux:select.option value="{{ $s->id }}">{{ $s->practicumClass->course->code }} · {{ $s->practicumClass->name }} · {{ $s->starts_at->translatedFormat('d M') }} · {{ \Illuminate\Support\Str::limit($s->scenario->title, 32) }}</flux:select.option>
                @endforeach
            </flux:select>
            @if ($sessionId !== '')
                <flux:button icon="table-cells" :href="route('lecturer.grading.recap', (int) $sessionId)" wire:navigate>Rekap nilai</flux:button>
            @endif
        </div>
    </div>

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
        @if ($submissions->isEmpty())
            <x-ui.empty-state image="kosong-nilai" :title="$tab === 'perlu' ? 'Tidak ada yang menunggu dinilai' : 'Belum ada hasil kerja di daftar ini'"
                description="Hasil kerja muncul di sini setelah kelompok menekan “Kumpulkan hasil” atau saat Anda menutup sesi." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-5 py-2.5">Kelompok</th>
                            <th class="px-5 py-2.5">Sesi</th>
                            <th class="px-5 py-2.5">Status</th>
                            <th class="px-5 py-2.5">Dikumpulkan</th>
                            <th class="px-5 py-2.5 text-right">Nilai</th>
                            <th class="px-5 py-2.5"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($submissions as $submission)
                            @php($session = $submission->workspace->session)
                            <tr wire:key="sub-{{ $submission->id }}" class="hover:bg-surface/60">
                                <td class="px-5 py-3">
                                    <div class="font-semibold text-ink">{{ \App\Grading\GradeRecap::groupName($submission->workspace) }}</div>
                                    <div class="text-xs text-muted">{{ $submission->workspace->members()->count() }} anggota · ruang #{{ $submission->workspace->id }}</div>
                                </td>
                                <td class="px-5 py-3">
                                    <div class="max-w-xs truncate text-ink-2" title="{{ $session->scenario->title }}">{{ $session->scenario->title }}</div>
                                    <div class="text-xs text-muted">{{ $session->practicumClass->course->code }} · Kelas {{ $session->practicumClass->name }} · {{ $session->starts_at->translatedFormat('d M Y') }}</div>
                                </td>
                                <td class="px-5 py-3"><x-ui.chip :tone="$submission->status->color()" dot>{{ $submission->status->label() }}</x-ui.chip></td>
                                <td class="px-5 py-3 whitespace-nowrap text-ink-2">{{ $submission->submitted_at?->translatedFormat('d M Y H:i') ?? '–' }}</td>
                                <td class="px-5 py-3 text-right font-display text-lg font-extrabold text-primary">{{ $submission->status === \App\Enums\SubmissionStatus::Graded ? \App\Grading\GradeRecap::number((float) $submission->final_score) : '–' }}</td>
                                <td class="px-5 py-3 text-right">
                                    @if ($submission->status === \App\Enums\SubmissionStatus::Submitted)
                                        <flux:button size="sm" variant="primary" icon="pencil-square" :href="route('lecturer.grading.show', $submission)" wire:navigate>Nilai</flux:button>
                                    @else
                                        <flux:button size="sm" variant="ghost" icon="eye" :href="route('lecturer.grading.show', $submission)" wire:navigate>{{ $submission->status === \App\Enums\SubmissionStatus::Graded ? 'Lihat' : 'Pantau' }}</flux:button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($submissions->hasPages())
                <div class="border-t border-line px-5 py-3">{{ $submissions->links() }}</div>
            @endif
        @endif
    </x-ui.card>
</div>
