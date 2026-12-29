@php($me = auth()->user())
<div>
    <x-ui.page-header title="Nilai & umpan balik" description="Nilai setiap praktikum dihitung dari rubrik yang sudah diumumkan sebelum praktik. Umpan balik otomatis dari kunci jawaban paket data tampil setelah sesi ditutup." />

    <div class="mb-8 grid gap-4 sm:grid-cols-3">
        <x-ui.stat label="Praktikum diikuti" :value="$stats['total']" icon="beaker" />
        <x-ui.stat label="Sudah dinilai" :value="$stats['graded']" icon="check-badge" tone="success" />
        <x-ui.stat label="Rata-rata nilai" :value="\App\Grading\GradeRecap::number($stats['average'])" icon="chart-bar" tone="sky" />
    </div>

    @forelse ($this->workspaces as $workspace)
        @php($submission = $workspace->submission)
        @php($session = $workspace->session)
        @php($graded = $submission->status === \App\Enums\SubmissionStatus::Graded)
        @php($adjustment = $graded ? $submission->adjustmentFor($me) : null)
        <x-ui.card class="mb-5" wire:key="grade-{{ $submission->id }}">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="min-w-0">
                    <div class="text-xs font-semibold text-muted">{{ $session->scenario->course->code }} · {{ $session->scenario->course->name }} · Kelas {{ $session->practicumClass->name }}</div>
                    <h2 class="mt-1 text-lg font-extrabold text-primary-900">
                        <a href="{{ route('student.practicum.show', $session) }}" wire:navigate class="hover:text-primary">{{ $session->scenario->title }}</a>
                    </h2>
                    <div class="mt-1 flex flex-wrap items-center gap-2 text-sm text-ink-2">
                        <span>{{ $session->starts_at->translatedFormat('d M Y') }}</span> ·
                        <span>{{ \App\Grading\GradeRecap::groupName($workspace) }}</span>
                        <x-ui.chip :tone="$submission->status->color()" dot>{{ $submission->status->label() }}</x-ui.chip>
                    </div>
                </div>
                <div class="text-right">
                    <div class="text-xs font-semibold uppercase tracking-wide text-muted">Nilai</div>
                    <div @class(['font-display text-4xl font-extrabold', 'text-primary' => $graded, 'text-zinc-300' => ! $graded])>{{ $graded ? \App\Grading\GradeRecap::number($submission->scoreFor($me)) : '–' }}</div>
                </div>
            </div>

            @if ($graded)
                <div class="mt-5 grid gap-6 lg:grid-cols-5">
                    <div class="lg:col-span-3">
                        <h3 class="text-xs font-bold uppercase tracking-wide text-primary-700">Rincian rubrik</h3>
                        <ul class="mt-2 divide-y divide-line">
                            @foreach ($session->scenario->rubric?->criteria ?? [] as $criterion)
                                @php($score = $submission->scores->firstWhere('rubric_criterion_id', $criterion->id)?->score)
                                @php($max = \App\Grading\RubricCalculator::maxScore($criterion))
                                <li class="py-2.5">
                                    <div class="flex items-center justify-between gap-3 text-sm">
                                        <span class="font-semibold text-ink">{{ $criterion->name }} <span class="font-normal text-muted">· bobot {{ \App\Grading\GradeRecap::number((float) $criterion->weight) }}%</span></span>
                                        <span class="flex items-center gap-1" aria-label="Skor {{ $score ?? 0 }} dari {{ $max }}">
                                            @foreach (range(1, $max) as $i)
                                                <span @class(['h-2 w-5 rounded-full', 'bg-primary' => $score !== null && $i <= $score, 'bg-primary-100' => $score === null || $i > $score])></span>
                                            @endforeach
                                            <span class="ml-1 w-8 text-right font-bold text-primary-700">{{ $score ?? '–' }}/{{ $max }}</span>
                                        </span>
                                    </div>
                                    @if ($score !== null && ($descriptor = $criterion->levels->firstWhere('score', $score)?->descriptor))
                                        <p class="mt-1 text-xs text-muted">{{ $descriptor }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                        <p class="mt-2 text-xs text-muted">Nilai rubrik kelompok: <strong class="text-ink-2">{{ \App\Grading\GradeRecap::number((float) $submission->final_score) }}</strong></p>
                    </div>
                    <div class="space-y-4 lg:col-span-2">
                        <div class="rounded-xl bg-primary-50 p-4">
                            <h3 class="text-xs font-bold uppercase tracking-wide text-primary-700">Umpan balik dosen</h3>
                            <p class="mt-1 whitespace-pre-line text-sm text-ink-2">{{ $submission->feedback ?: 'Tidak ada catatan tambahan.' }}</p>
                            <p class="mt-2 text-xs text-muted">{{ $submission->gradedBy?->name }} · {{ $submission->graded_at?->translatedFormat('d M Y H:i') }}</p>
                        </div>
                        @if ($adjustment)
                            <div class="rounded-xl bg-warning-bg p-4 text-sm text-warning-text">
                                <h3 class="text-xs font-bold uppercase tracking-wide">Nilai disesuaikan untuk Anda</h3>
                                <p class="mt-1">Nilai Anda {{ \App\Grading\GradeRecap::number((float) $adjustment->adjusted_score) }} (nilai kelompok {{ \App\Grading\GradeRecap::number((float) $submission->final_score) }}). Alasan: {{ $adjustment->reason }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            @else
                <p class="mt-4 rounded-xl bg-surface p-3 text-sm text-muted">
                    @if ($submission->status === \App\Enums\SubmissionStatus::Submitted)
                        Hasil kerja sudah dikumpulkan dan menunggu penilaian dosen.
                    @else
                        Hasil kerja belum dikumpulkan. Kumpulkan dari halaman praktikum.
                    @endif
                </p>
            @endif

            @if ($autoFeedback[$submission->id] ?? null)
                <x-practicum.auto-feedback :feedback="$autoFeedback[$submission->id]" :open="false" class="mt-5 border-t border-line pt-4" />
            @endif
        </x-ui.card>
    @empty
        <x-ui.card><x-ui.empty-state image="kosong-nilai" title="Belum ada nilai" description="Nilai praktikum akan tampil di sini setelah Anda mengikuti sesi dan dosen menilai hasil kerja kelompok." /></x-ui.card>
    @endforelse
</div>
