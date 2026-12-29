<div>
    <x-ui.page-header :title="$session->scenario->title" :back="route('student.practicum.index')" back-label="Semua praktikum"
        :description="$session->scenario->course->name.' · Kelas '.$session->practicumClass->name.' · Dosen: '.$session->practicumClass->lecturer->name">
        <x-slot:actions>
            <x-ui.chip :tone="$session->status->color()" dot>{{ $session->status->label() }}</x-ui.chip>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-ui.card>
                <div class="flex flex-wrap gap-x-6 gap-y-2 text-sm text-ink-2">
                    <span class="inline-flex items-center gap-1.5"><flux:icon.calendar-days variant="mini" class="text-primary-500" /> {{ $session->starts_at->translatedFormat('l, d M Y') }}</span>
                    <span class="inline-flex items-center gap-1.5"><flux:icon.clock variant="mini" class="text-primary-500" /> {{ $session->starts_at->format('H:i') }}–{{ $session->ends_at->format('H:i') }}</span>
                    @if ($session->room)
                        <span class="inline-flex items-center gap-1.5"><flux:icon.map-pin variant="mini" class="text-primary-500" /> {{ $session->room->name }}</span>
                    @endif
                </div>
                @if ($session->scenario->objective)
                    <h2 class="mt-5 text-sm font-bold uppercase tracking-wide text-primary-700">Tujuan</h2>
                    <p class="mt-1 text-sm text-ink-2">{{ $session->scenario->objective }}</p>
                @endif
                @if ($session->scenario->briefing)
                    <h2 class="mt-5 text-sm font-bold uppercase tracking-wide text-primary-700">Arahan dosen</h2>
                    <div class="md mt-1 text-sm text-ink-2">{{ \App\Support\Markdown::render($session->scenario->briefing) }}</div>
                @endif
                @if ($session->scenario->attachments->isNotEmpty())
                    <h2 class="mt-5 text-sm font-bold uppercase tracking-wide text-primary-700">Lampiran</h2>
                    <ul class="mt-2 flex flex-wrap gap-2">
                        @foreach ($session->scenario->attachments as $attachment)
                            <li>
                                <a href="{{ route('scenarios.attachment', $attachment) }}" class="inline-flex min-h-9 items-center gap-2 rounded-lg border border-line bg-surface px-3 py-1.5 text-sm font-medium text-primary hover:border-primary-200 hover:bg-primary-50">
                                    <flux:icon.paper-clip variant="micro" /> {{ $attachment->original_name }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>

            @php($steps = $session->scenario->steps->sortBy('position'))
            @php($doneCount = $steps->filter(fn ($s) => $this->progress->has($s->id))->count())
            <x-ui.card>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-lg font-extrabold text-primary-900">Langkah praktik</h2>
                    @if ($steps->isNotEmpty() && $this->workspace)
                        <span class="text-sm font-semibold text-ink-2">{{ $doneCount }}/{{ $steps->count() }} selesai</span>
                    @endif
                </div>
                @if ($steps->isNotEmpty() && $this->workspace)
                    <div class="mt-3 h-2 overflow-hidden rounded-full bg-primary-50" role="progressbar" aria-valuemin="0" aria-valuemax="{{ $steps->count() }}" aria-valuenow="{{ $doneCount }}" aria-label="Kemajuan langkah praktik">
                        <div class="h-full rounded-full bg-primary transition-all duration-200" style="width: {{ round($doneCount / max(1, $steps->count()) * 100) }}%"></div>
                    </div>
                    <p class="mt-2 text-xs text-muted">Centang langkah yang sudah dikerjakan kelompok. Dosen melihat checklist yang sama saat menilai.</p>
                @endif
                <ol class="mt-4 space-y-2">
                    @forelse ($steps as $step)
                        @php($done = $this->progress->get($step->id))
                        <li wire:key="step-{{ $step->id }}">
                            @if ($canWork)
                                <button type="button" wire:click="toggleStep({{ $step->id }})" wire:loading.attr="disabled" role="checkbox" aria-checked="{{ $done ? 'true' : 'false' }}"
                                    @class(['flex w-full items-start gap-3 rounded-xl border px-3 py-2.5 text-left transition hover:border-primary-200', 'border-success/30 bg-success-bg/60' => $done, 'border-line' => ! $done])>
                            @else
                                <div @class(['flex items-start gap-3 rounded-xl border px-3 py-2.5', 'border-success/30 bg-success-bg/60' => $done, 'border-line' => ! $done])>
                            @endif
                                <span @class(['mt-0.5 grid size-6 shrink-0 place-items-center rounded-full text-xs font-bold', 'bg-success text-white' => $done, 'bg-primary-50 text-primary-700' => ! $done])>
                                    @if ($done) <flux:icon.check variant="micro" /> @else {{ $step->position }} @endif
                                </span>
                                <span class="min-w-0 flex-1 text-sm">
                                    <span class="text-ink-2">{{ $step->instruction }}</span>
                                    @if ($step->required_sim_role)
                                        <x-ui.chip tone="info" class="ml-1">{{ $step->required_sim_role->label() }}</x-ui.chip>
                                    @endif
                                    @if ($done)
                                        <span class="mt-0.5 block text-xs text-success-text">Dicentang {{ $done->doneBy?->name ?? '–' }} · {{ $done->done_at->format('H:i') }}</span>
                                    @endif
                                </span>
                            @if ($canWork) </button> @else </div> @endif
                        </li>
                    @empty
                        <li class="text-sm text-muted">Dosen belum menuliskan langkah praktik.</li>
                    @endforelse
                </ol>
            </x-ui.card>

            {{-- Hasil kerja: refleksi, kumpulkan, nilai --}}
            @if ($this->submission)
                @php($status = $this->submission->status)
                <x-ui.card>
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="flex items-center gap-2 text-lg font-extrabold text-primary-900"><flux:icon.paper-airplane class="text-primary-500" /> Hasil kerja &amp; refleksi</h2>
                        <x-ui.chip :tone="$status->color()" dot>{{ $status->label() }}</x-ui.chip>
                    </div>

                    @if ($status === \App\Enums\SubmissionStatus::Graded)
                        <div class="mt-4 flex flex-wrap items-center gap-5 rounded-2xl bg-primary-50 p-5">
                            <div>
                                <div class="text-xs font-semibold uppercase tracking-wide text-primary-700">Nilai Anda</div>
                                <div class="font-display text-4xl font-extrabold text-primary">{{ \App\Grading\GradeRecap::number($myScore) }}</div>
                            </div>
                            <div class="min-w-0 flex-1 text-sm text-ink-2">
                                @if ($this->submission->feedback)
                                    <div class="text-xs font-bold text-primary-700">Umpan balik dosen</div>
                                    <p class="mt-1">{{ $this->submission->feedback }}</p>
                                @else
                                    Dinilai {{ $this->submission->graded_at?->translatedFormat('d M Y H:i') }}.
                                @endif
                            </div>
                            <flux:button variant="primary" size="sm" :href="route('student.grades')" icon:trailing="arrow-right" wire:navigate>Rincian nilai</flux:button>
                        </div>
                    @elseif ($status === \App\Enums\SubmissionStatus::Submitted)
                        <div class="mt-4 flex items-start gap-3 rounded-xl bg-sky-bg p-4 text-sm text-ink-2">
                            <flux:icon.clock class="shrink-0 text-sky" />
                            <div><strong class="text-ink">Menunggu penilaian dosen.</strong> Dikumpulkan {{ $this->submission->submitted_at?->translatedFormat('d M Y H:i') }}. Ruang simulasi sekarang mode baca.</div>
                        </div>
                    @elseif ($this->submission->feedback)
                        <div class="mt-4 flex items-start gap-3 rounded-xl bg-warning-bg p-4 text-sm text-warning-text">
                            <flux:icon.arrow-uturn-left class="shrink-0" />
                            <div><strong>Dikembalikan dosen untuk diperbaiki:</strong> {{ $this->submission->feedback }}</div>
                        </div>
                    @endif

                    @if ($feedbackLater)
                        <p class="mt-3 flex items-start gap-2 text-xs text-muted"><flux:icon.sparkles variant="micro" class="mt-px shrink-0 text-primary-500" /> Umpan balik otomatis dari kunci jawaban paket data tampil di halaman ini setelah dosen menutup sesi.</p>
                    @endif

                    @if ($canWork)
                        <form wire:submit="confirmSubmit" class="mt-4 space-y-3">
                            <flux:textarea wire:model="reflection" label="Refleksi kelompok" rows="5"
                                placeholder="Apa yang sudah berjalan baik, kesalahan apa yang terjadi, dan apa yang akan diperbaiki lain kali?"
                                description="Minimal {{ \App\Actions\Grading\SubmitWork::MIN_REFLECTION }} karakter. Semua anggota kelompok bisa mengedit refleksi yang sama." />
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <span class="text-xs text-muted">Setelah dikumpulkan, data simulasi tidak bisa diubah lagi.</span>
                                <div class="flex gap-2">
                                    <flux:button type="button" variant="ghost" wire:click="saveReflection" wire:loading.attr="disabled">Simpan draf</flux:button>
                                    <flux:button type="submit" variant="primary" icon="paper-airplane">Kumpulkan hasil</flux:button>
                                </div>
                            </div>
                        </form>
                    @elseif ($locked && $this->submission->reflection)
                        <h3 class="mt-5 text-xs font-bold uppercase tracking-wide text-primary-700">Refleksi kelompok</h3>
                        <p class="mt-1 whitespace-pre-line text-sm text-ink-2">{{ $this->submission->reflection }}</p>
                    @elseif (! $locked)
                        <p class="mt-4 rounded-xl bg-surface p-3 text-sm text-muted">Refleksi dan tombol kumpulkan dibuka saat sesi berjalan.</p>
                    @endif
                </x-ui.card>
            @endif

            {{-- Umpan balik otomatis (rancangan 17 bagian B) --}}
            @if ($this->autoFeedback)
                <x-ui.card>
                    <x-practicum.auto-feedback :feedback="$this->autoFeedback" />
                </x-ui.card>
            @endif

            {{-- Rubrik terbuka (Bab 6.4) --}}
            @if ($this->criteria->isNotEmpty())
                <x-ui.card>
                    <details class="group">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-3">
                            <span>
                                <span class="block text-lg font-extrabold text-primary-900">Rubrik penilaian</span>
                                <span class="text-sm text-muted">{{ $this->criteria->count() }} kriteria · skala 1–{{ \App\Grading\RubricCalculator::DEFAULT_MAX }} · nilai akhir 0–100</span>
                            </span>
                            <flux:icon.chevron-down class="text-muted transition group-open:rotate-180" />
                        </summary>
                        <div class="mt-4 space-y-4">
                            @foreach ($this->criteria as $criterion)
                                <div>
                                    <div class="flex items-center justify-between gap-3 text-sm font-bold text-ink">{{ $criterion->name }} <x-ui.chip tone="info">Bobot {{ \App\Grading\GradeRecap::number((float) $criterion->weight) }}%</x-ui.chip></div>
                                    <ul class="mt-2 grid gap-2 sm:grid-cols-2">
                                        @foreach ($criterion->levels as $level)
                                            <li class="flex gap-2 rounded-lg bg-surface px-3 py-2 text-xs text-ink-2"><span class="font-bold text-primary-700">{{ $level->score }}</span> {{ $level->descriptor }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endforeach
                            <p class="rounded-lg bg-primary-50 p-3 text-xs text-primary-700">Nilai akhir = jumlah (skor ÷ skor maksimal × bobot). Contoh: skor 3, 2, 4, 4 dengan bobot 30, 30, 20, 20 menghasilkan 77,5.</p>
                        </div>
                    </details>
                </x-ui.card>
            @endif
        </div>

        <div class="space-y-6">
            {{-- Presensi --}}
            <x-ui.card>
                <h2 class="flex items-center gap-2 text-lg font-extrabold text-primary-900"><flux:icon.qr-code class="text-primary-500" /> Presensi</h2>
                @if ($this->attendance)
                    <div class="mt-4 flex items-center gap-3 rounded-xl bg-success-bg p-4 text-success-text">
                        <flux:icon.check-circle />
                        <div class="text-sm"><strong>Sudah hadir</strong><br>Tercatat pukul {{ $this->attendance->checked_in_at->format('H:i') }}</div>
                    </div>
                @elseif ($session->status === \App\Enums\SessionStatus::Running)
                    <form wire:submit="checkIn" class="mt-4 space-y-3">
                        <flux:input wire:model="code" label="Kode presensi dari dosen" placeholder="mis. 5N5DA9" maxlength="12" autocomplete="off" class:input="text-center font-mono text-lg uppercase tracking-[0.3em]" />
                        <flux:button type="submit" variant="primary" class="w-full">Hadir</flux:button>
                    </form>
                @else
                    <p class="mt-3 text-sm text-muted">Presensi dibuka saat dosen memulai sesi.</p>
                @endif
            </x-ui.card>

            {{-- Ruang kerja simulasi --}}
            <x-ui.card>
                <h2 class="flex items-center gap-2 text-lg font-extrabold text-primary-900"><flux:icon.building-office-2 class="text-primary-500" /> Ruang simulasi</h2>
                @if ($this->workspace)
                    <p class="mt-1 text-sm text-muted">{{ $this->workspace->owner_type === 'group' ? $this->workspace->owner->name : 'Mode individu' }}</p>
                    <ul class="mt-4 space-y-3">
                        @foreach ($this->workspace->members() as $member)
                            <li class="flex items-start gap-3">
                                <x-ui.avatar :user="$member" size="size-8" />
                                <div class="min-w-0 text-sm">
                                    <div @class(['font-semibold', 'text-primary-700' => $member->is(auth()->user()), 'text-ink' => ! $member->is(auth()->user())])>{{ $member->name }}{{ $member->is(auth()->user()) ? ' (Anda)' : '' }}</div>
                                    <div class="mt-1 flex flex-wrap gap-1">
                                        @forelse ($this->workspace->rolesFor($member) as $role)
                                            <x-ui.chip tone="info">{{ $role->label() }}</x-ui.chip>
                                        @empty
                                            <span class="text-xs text-muted">Belum diberi peran</span>
                                        @endforelse
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                    @if ($canEnter)
                        <flux:button variant="primary" class="mt-5 w-full" :href="route('sim.home', $this->workspace)" icon:trailing="arrow-right">Masuk ruang simulasi</flux:button>
                    @elseif ($canView)
                        <flux:button variant="outline" class="mt-5 w-full" :href="route('sim.home', $this->workspace)" icon="eye">Lihat ruang simulasi (mode baca)</flux:button>
                    @else
                        <p class="mt-4 rounded-xl bg-surface p-3 text-xs text-muted">Tombol masuk muncul saat sesi berjalan dan Anda sudah diberi peran.</p>
                    @endif
                @else
                    <x-ui.empty-state title="Ruang simulasi belum disiapkan" description="Dosen akan menyiapkan ruang simulasi untuk kelompok Anda sebelum sesi dimulai." class="py-4" />
                @endif
            </x-ui.card>
        </div>
    </div>

    {{-- Konfirmasi kumpulkan --}}
    <flux:modal name="submit-work" class="w-full max-w-md">
        <div class="space-y-5">
            <div>
                <h2 class="text-lg font-extrabold text-primary-900">Kumpulkan hasil kerja?</h2>
                <p class="mt-1 text-sm text-muted">Pengumpulan berlaku untuk <strong>seluruh kelompok</strong>. Setelah dikumpulkan:</p>
                <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-ink-2">
                    <li>data di ruang simulasi tidak bisa diubah lagi (mode baca);</li>
                    <li>checklist langkah dan refleksi terkunci;</li>
                    <li>dosen bisa mengembalikannya bila ada yang perlu diperbaiki.</li>
                </ul>
                @if (isset($steps) && $steps->count() > $doneCount)
                    <p class="mt-3 rounded-lg bg-warning-bg p-3 text-sm text-warning-text">Masih ada {{ $steps->count() - $doneCount }} langkah yang belum dicentang.</p>
                @endif
            </div>
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Periksa lagi</flux:button></flux:modal.close>
                <flux:button variant="primary" icon="paper-airplane" wire:click="submit">Ya, kumpulkan</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
