@php($ws = $this->workspace)
@php($status = $submission->status)
@php($nav = $this->neighbors)
<div>
    <x-ui.page-header :title="'Penilaian · '.\App\Grading\GradeRecap::groupName($ws)" :back="route('lecturer.grading.index', ['sesi' => $session->id])" back-label="Daftar penilaian"
        :description="$session->scenario->title.' · '.$session->practicumClass->course->code.' Kelas '.$session->practicumClass->name.' · '.$session->starts_at->translatedFormat('d M Y')">
        <x-slot:actions>
            <x-ui.chip :tone="$status->color()" dot>{{ $status->label() }}</x-ui.chip>
            <div class="flex items-center gap-1">
                <flux:button size="sm" icon="chevron-left" :href="$nav['prev'] ? route('lecturer.grading.show', $nav['prev']) : null" :disabled="! $nav['prev']" wire:navigate>Sebelumnya</flux:button>
                <span class="px-2 text-xs text-muted">{{ $nav['position'] }}/{{ $nav['total'] }}</span>
                <flux:button size="sm" icon:trailing="chevron-right" :href="$nav['next'] ? route('lecturer.grading.show', $nav['next']) : null" :disabled="! $nav['next']" wire:navigate>Berikutnya</flux:button>
            </div>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-5">
        {{-- Bukti kerja --}}
        <div class="space-y-6 lg:col-span-3">
            <x-ui.card>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="flex items-center gap-2 text-lg font-extrabold text-primary-900"><flux:icon.clipboard-document-list class="text-primary-500" /> Hasil kerja</h2>
                    <flux:button size="sm" variant="ghost" icon="eye" :href="route('sim.home', $ws)" target="_blank">Buka ruang simulasi</flux:button>
                </div>
                <p class="mt-1 text-xs text-muted">Tindakan kelompok sejak data awal dimuat{{ $ws->seeded_at ? ' ('.$ws->seeded_at->translatedFormat('d M H:i').')' : '' }}. Data bawaan paket tidak dihitung.</p>
                <dl class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @foreach ($this->summary->outputs() as $output)
                        <div @class(['rounded-xl border px-3 py-2.5', 'border-primary-200 bg-primary-50/60' => $output['value'] > 0, 'border-line' => $output['value'] === 0])>
                            <dt class="text-xs text-muted">{{ $output['label'] }}</dt>
                            <dd @class(['font-display text-xl font-extrabold', 'text-primary-800' => $output['value'] > 0, 'text-zinc-400' => $output['value'] === 0])>{{ $output['value'] }}</dd>
                        </div>
                    @endforeach
                </dl>
                @php($period = $this->summary->period())
                <div class="mt-4 flex flex-wrap gap-x-6 gap-y-1 text-xs text-ink-2">
                    <span>Tindakan pertama: <strong>{{ $period['first']?->format('H:i') ?? '–' }}</strong></span>
                    <span>Tindakan terakhir: <strong>{{ $period['last']?->format('H:i') ?? '–' }}</strong></span>
                    @if ($period['first'] && $period['last'])
                        <span>Durasi kerja: <strong>{{ (int) $period['first']->diffInMinutes($period['last']) }} menit</strong></span>
                    @endif
                    <span>Dikumpulkan: <strong>{{ $submission->submitted_at?->translatedFormat('d M H:i') ?? 'belum' }}</strong></span>
                </div>
            </x-ui.card>

            @if ($this->answerKey->available())
                @php($scoped = $this->answerKey->scoped())
                @php($outside = $this->answerKey->outsideScope())
                @php($tally = $this->answerKey->tally($scoped))
                <x-ui.card padding="p-0" class="overflow-hidden">
                    <details class="group" @if ($tally['mismatch'] > 0 || $showAllChecks) open @endif>
                        <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-3 p-5 [&::-webkit-details-marker]:hidden">
                            <span class="min-w-0">
                                <span class="flex items-center gap-2 text-base font-extrabold text-primary-900"><flux:icon.key class="size-5 text-primary-500" /> Kunci jawaban &amp; pembanding</span>
                                <span class="mt-0.5 block text-xs text-muted">Hasil yang diharapkan dari paket data untuk unit &amp; peran skenario ini, disandingkan dengan data kelompok. Nilai tetap ditentukan lewat rubrik.</span>
                            </span>
                            <span class="flex flex-wrap items-center gap-1.5">
                                @foreach (\App\Grading\AnswerKey::STATUSES as $key => $meta)
                                    @if ($tally[$key] > 0 && $key !== 'info')
                                        <x-ui.chip :tone="$meta['tone']">{{ $tally[$key] }} {{ mb_strtolower($meta['label']) }}</x-ui.chip>
                                    @endif
                                @endforeach
                                <flux:icon.chevron-down class="size-4 text-muted transition group-open:rotate-180" />
                            </span>
                        </summary>
                        <div @class([
                            'flex items-start gap-2 border-t border-line px-5 py-2.5 text-xs',
                            'bg-success-bg/60 text-success-text' => $feedbackState === 'shown',
                            'bg-surface text-ink-2' => $feedbackState === 'later',
                            'bg-zinc-50 text-muted' => $feedbackState === 'off',
                        ])>
                            <flux:icon.sparkles variant="micro" class="mt-px shrink-0" />
                            <span>
                                @if ($feedbackState === 'shown')
                                    Pemeriksaan di bawah sudah tampil ke kelompok ini sebagai <strong>umpan balik otomatis</strong> (cuplikan saat hasil dikumpulkan).
                                @elseif ($feedbackState === 'later')
                                    Pemeriksaan di bawah akan tampil ke kelompok ini sebagai <strong>umpan balik otomatis</strong> setelah sesi ditutup.
                                @else
                                    Umpan balik otomatis untuk mahasiswa <strong>dimatikan</strong> di skenario ini; pemeriksaan hanya terlihat dosen.
                                @endif
                            </span>
                        </div>
                        <ul class="divide-y divide-line border-t border-line">
                            @forelse ($scoped as $check)
                                @php($meta = \App\Grading\AnswerKey::STATUSES[$check['status']])
                                <li wire:key="key-{{ $loop->index }}" @class(['px-5 py-3', 'bg-danger-bg/40' => $check['status'] === 'mismatch'])>
                                    <div class="flex items-start justify-between gap-3">
                                        <p class="text-sm font-semibold text-ink"><span class="mr-1.5 font-mono text-xs font-normal text-muted">{{ $check['unit'] }}</span>{{ $check['title'] }}</p>
                                        <x-ui.chip :tone="$meta['tone']" class="shrink-0">{{ $meta['label'] }}</x-ui.chip>
                                    </div>
                                    <dl class="mt-1.5 grid gap-x-6 gap-y-1 text-xs sm:grid-cols-2">
                                        <div><dt class="text-muted">Diharapkan</dt><dd class="text-ink-2">{{ $check['expected'] }}</dd></div>
                                        <div><dt class="text-muted">Hasil kelompok</dt><dd class="font-medium text-ink">{{ $check['actual'] }}</dd></div>
                                    </dl>
                                </li>
                            @empty
                                <li class="px-5 py-4 text-sm text-muted">Paket data tidak memuat pemeriksaan untuk unit &amp; peran skenario ini.</li>
                            @endforelse
                            @if ($showAllChecks)
                                @foreach ($outside as $check)
                                    @php($meta = \App\Grading\AnswerKey::STATUSES[$check['status']])
                                    <li wire:key="key-out-{{ $loop->index }}" class="bg-zinc-50/70 px-5 py-3">
                                        <div class="flex items-start justify-between gap-3">
                                            <p class="text-sm font-semibold text-ink-2"><span class="mr-1.5 font-mono text-xs font-normal text-muted">{{ $check['unit'] }}</span>{{ $check['title'] }}</p>
                                            <span class="flex shrink-0 items-center gap-1.5">
                                                <x-ui.chip tone="gray">Di luar skenario</x-ui.chip>
                                                <x-ui.chip :tone="$meta['tone']">{{ $meta['label'] }}</x-ui.chip>
                                            </span>
                                        </div>
                                        <dl class="mt-1.5 grid gap-x-6 gap-y-1 text-xs sm:grid-cols-2">
                                            <div><dt class="text-muted">Diharapkan</dt><dd class="text-ink-2">{{ $check['expected'] }}</dd></div>
                                            <div><dt class="text-muted">Hasil kelompok</dt><dd class="text-ink-2">{{ $check['actual'] }}</dd></div>
                                        </dl>
                                    </li>
                                @endforeach
                            @endif
                        </ul>
                        @if ($outside !== [])
                            <div class="border-t border-line px-5 py-2.5">
                                <flux:button size="sm" variant="ghost" :icon="$showAllChecks ? 'eye-slash' : 'eye'" wire:click="toggleAllChecks">
                                    {{ $showAllChecks ? 'Sembunyikan pemeriksaan di luar skenario' : 'Tampilkan semua pemeriksaan paket ('.count($outside).' lainnya)' }}
                                </flux:button>
                            </div>
                        @endif
                        @if ($refs = $this->answerKey->references())
                            <div class="border-t border-line bg-surface/60 px-5 py-3 text-xs text-ink-2">
                                <p class="font-semibold text-ink">Contoh hitungan dari paket data</p>
                                <ul class="mt-1 space-y-0.5">
                                    @foreach ($refs as $ref)
                                        <li>{{ $ref['label'] }}: <span class="font-mono">{{ $ref['value'] }}</span></li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </details>
                </x-ui.card>
            @endif

            <div class="grid gap-6 xl:grid-cols-2">
                @php($steps = $this->summary->steps())
                <x-ui.card>
                    <h2 class="flex items-center justify-between text-base font-extrabold text-primary-900">Langkah praktik <span class="text-sm font-semibold text-ink-2">{{ $steps['done'] }}/{{ $steps['total'] }}</span></h2>
                    <ol class="mt-3 space-y-2">
                        @forelse ($steps['items'] as $item)
                            <li class="flex items-start gap-2 text-sm">
                                @if ($item['progress'])
                                    <flux:icon.check-circle variant="mini" class="mt-0.5 shrink-0 text-success" />
                                @else
                                    <flux:icon.minus-circle variant="mini" class="mt-0.5 shrink-0 text-zinc-300" />
                                @endif
                                <span class="min-w-0">
                                    <span @class(['text-ink-2', 'text-muted' => ! $item['progress']])>{{ $item['step']->instruction }}</span>
                                    @if ($item['progress'])
                                        <span class="block text-xs text-muted">{{ $item['progress']->doneBy?->name }} · {{ $item['progress']->done_at->format('H:i') }}</span>
                                    @endif
                                </span>
                            </li>
                        @empty
                            <li class="text-sm text-muted">Skenario tidak memiliki langkah.</li>
                        @endforelse
                    </ol>
                </x-ui.card>

                <x-ui.card>
                    <h2 class="text-base font-extrabold text-primary-900">Kontribusi anggota</h2>
                    <p class="text-xs text-muted">Jumlah tindakan penting yang tercatat di jejak aktivitas.</p>
                    @php($contributions = $this->summary->contributions())
                    @php($maxActions = max(1, collect($contributions)->max('actions')))
                    <ul class="mt-3 space-y-3">
                        @foreach ($contributions as $row)
                            <li>
                                <div class="flex items-center gap-2">
                                    <x-ui.avatar :user="$row['user']" size="size-7" />
                                    <span class="min-w-0 flex-1 truncate text-sm font-semibold text-ink">{{ $row['user']->name }}</span>
                                    <span class="text-sm font-bold text-primary-700">{{ $row['actions'] }}</span>
                                </div>
                                <div class="mt-1.5 ml-9 h-1.5 overflow-hidden rounded-full bg-primary-50">
                                    <div class="h-full rounded-full bg-primary-500" style="width: {{ round($row['actions'] / $maxActions * 100) }}%"></div>
                                </div>
                                <div class="mt-1 ml-9 flex flex-wrap gap-1">
                                    @foreach ($ws->rolesFor($row['user']) as $role)
                                        <span @class(['rounded-md px-1.5 py-0.5 text-[11px] font-semibold', 'bg-primary-50 text-primary-700' => in_array($role->value, $row['roles'], true), 'bg-surface text-muted' => ! in_array($role->value, $row['roles'], true)])>{{ $role->label() }}</span>
                                    @endforeach
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </x-ui.card>
            </div>

            <x-ui.card>
                <h2 class="text-base font-extrabold text-primary-900">Refleksi mahasiswa</h2>
                @if ($submission->reflection)
                    <blockquote class="mt-3 border-l-4 border-primary-200 pl-4 text-sm whitespace-pre-line text-ink-2">{{ $submission->reflection }}</blockquote>
                @else
                    <p class="mt-2 text-sm text-muted">Kelompok belum menulis refleksi{{ $status === \App\Enums\SubmissionStatus::Submitted ? ' (dikumpulkan otomatis saat sesi ditutup)' : '' }}.</p>
                @endif
            </x-ui.card>

            @if ($this->observations->isNotEmpty())
                <x-ui.card>
                    <h2 class="text-base font-extrabold text-primary-900">Catatan observasi saat sesi</h2>
                    <p class="text-xs text-muted">Ditulis dosen di halaman Pantau Sesi; tidak terlihat mahasiswa.</p>
                    <ul class="mt-3 divide-y divide-line">
                        @foreach ($this->observations as $obs)
                            <li class="py-2 text-sm">
                                <span class="text-xs text-muted">{{ $obs->created_at->format('H:i') }} · {{ $obs->sim_workspace_id ? 'Kelompok ini' : 'Seluruh kelas' }}</span>
                                <p class="whitespace-pre-line text-ink-2">{{ $obs->note }}</p>
                            </li>
                        @endforeach
                    </ul>
                </x-ui.card>
            @endif

            <x-ui.card padding="p-0" class="overflow-hidden">
                <div class="flex items-center justify-between px-6 pt-5 pb-3">
                    <h2 class="text-base font-extrabold text-primary-900">Jejak aktivitas terbaru</h2>
                    <span class="text-xs text-muted">12 terakhir</span>
                </div>
                @if ($ws->reset_count > 0)
                    <p class="px-6 pb-3 text-xs text-muted">Ruang ini pernah di-reset {{ $ws->reset_count }}×. Hanya aktivitas sejak reset terakhir yang ditampilkan; hasil sebelumnya tersimpan di arsip.</p>
                @endif
                @if ($this->activities->isEmpty())
                    <p class="px-6 pb-5 text-sm text-muted">Belum ada tindakan tercatat di ruang simulasi ini.</p>
                @else
                    <ul class="divide-y divide-line border-t border-line">
                        @foreach ($this->activities as $activity)
                            @php($role = \App\Enums\SimRole::tryFrom((string) $activity->getProperty('sim_role')))
                            <li class="flex items-start gap-3 px-6 py-2.5 text-sm">
                                <span class="w-12 shrink-0 pt-0.5 text-xs text-muted">{{ $activity->created_at?->format('H:i') }}</span>
                                <span class="min-w-0 flex-1">
                                    <span class="text-ink-2">{{ $activity->description }}</span>
                                    <span class="block text-xs text-muted">{{ $activity->causer?->name ?? 'Sistem' }}{{ $role ? ' · '.$role->label() : '' }}{{ $activity->getProperty('reason') ? ' · alasan: '.$activity->getProperty('reason') : '' }}</span>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>
        </div>

        {{-- Rubrik --}}
        <div class="lg:col-span-2">
            <div class="lg:sticky lg:top-6">
                <x-ui.card>
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-lg font-extrabold text-primary-900">Rubrik</h2>
                        @if ($session->scenario->rubric)
                            <x-ui.chip tone="info">{{ \Illuminate\Support\Str::limit($session->scenario->rubric->name, 36) }}</x-ui.chip>
                        @endif
                    </div>

                    @if ($this->criteria->isEmpty())
                        <x-ui.empty-state title="Skenario belum punya rubrik" description="Tambahkan rubrik di skenario agar hasil kerja bisa dinilai." class="py-4" />
                    @else
                        @if ($status === \App\Enums\SubmissionStatus::InProgress)
                            <div class="mt-4 flex items-start gap-3 rounded-xl bg-warning-bg p-3 text-sm text-warning-text">
                                <flux:icon.clock class="shrink-0" />
                                <span>Kelompok masih mengerjakan. Penilaian dibuka setelah hasil dikumpulkan atau sesi ditutup.</span>
                            </div>
                        @endif

                        <form wire:submit="save" class="mt-4 space-y-5">
                            <fieldset @disabled(! $canGrade) class="space-y-4">
                                @foreach ($this->criteria as $criterion)
                                    @php($chosen = $scores[$criterion->id] ?? null)
                                    <div wire:key="crit-{{ $criterion->id }}" role="radiogroup" aria-labelledby="crit-label-{{ $criterion->id }}">
                                        <div class="flex items-baseline justify-between gap-3">
                                            <span id="crit-label-{{ $criterion->id }}" class="text-sm font-bold text-ink">{{ $criterion->name }}</span>
                                            <span class="text-xs font-semibold text-muted">{{ \App\Grading\GradeRecap::number((float) $criterion->weight) }}%</span>
                                        </div>
                                        <div class="mt-2 grid gap-1.5" style="grid-template-columns: repeat({{ count(\App\Grading\RubricCalculator::scale($criterion)) }}, minmax(0, 1fr))">
                                            @foreach (\App\Grading\RubricCalculator::scale($criterion) as $value)
                                                @php($descriptor = $criterion->levels->firstWhere('score', $value)?->descriptor)
                                                <label title="{{ $descriptor }}" class="flex min-h-10 cursor-pointer items-center justify-center rounded-lg border border-line text-sm font-bold text-ink-2 transition hover:border-primary-300 has-checked:border-primary has-checked:bg-primary has-checked:text-white has-disabled:cursor-not-allowed has-disabled:opacity-60">
                                                    <input type="radio" class="sr-only" wire:model.live="scores.{{ $criterion->id }}" value="{{ $value }}" name="score-{{ $criterion->id }}" aria-label="Skor {{ $value }}: {{ $descriptor }}">
                                                    {{ $value }}
                                                </label>
                                            @endforeach
                                        </div>
                                        <p class="mt-1.5 min-h-4 text-xs text-muted">
                                            @if ($chosen && ($text = $criterion->levels->firstWhere('score', (int) $chosen)?->descriptor))
                                                <span class="font-semibold text-primary-700">{{ $chosen }}:</span> {{ $text }}
                                            @else
                                                Pilih skor 1–{{ \App\Grading\RubricCalculator::maxScore($criterion) }}. Arahkan kursor ke angka untuk melihat deskriptor.
                                            @endif
                                        </p>
                                    </div>
                                @endforeach

                                <div class="flex items-center justify-between rounded-xl bg-primary-50 px-4 py-3">
                                    <span class="text-sm font-semibold text-primary-800">Nilai akhir</span>
                                    <span class="font-display text-3xl font-extrabold text-primary" wire:loading.class="opacity-50" wire:target="scores">{{ \App\Grading\GradeRecap::number($this->liveScore) }}</span>
                                </div>

                                <flux:textarea wire:model="feedback" label="Umpan balik untuk kelompok" rows="3" placeholder="mis. Alur sudah baik. Perhatikan verifikasi identitas sebelum menyimpan data kepesertaan." />

                                @if ($isGroup)
                                    <div class="rounded-xl border border-line p-3">
                                        <flux:checkbox wire:model.live="adjust" label="Sesuaikan nilai per anggota" description="Untuk anggota yang kontribusinya berbeda. Alasan wajib diisi dan terlihat oleh mahasiswa." />
                                        @if ($adjust)
                                            <div class="mt-3 space-y-3">
                                                @foreach ($ws->members() as $member)
                                                    <div wire:key="adj-{{ $member->id }}" class="grid grid-cols-[1fr_5.5rem] items-start gap-2">
                                                        <div class="min-w-0">
                                                            <div class="truncate text-sm font-semibold text-ink">{{ $member->name }}</div>
                                                            <flux:input size="sm" wire:model="adjustments.{{ $member->id }}.reason" placeholder="Alasan (bila nilainya diubah)" aria-label="Alasan penyesuaian {{ $member->name }}" class="mt-1" />
                                                        </div>
                                                        <flux:input size="sm" type="number" min="0" max="100" step="0.5" wire:model="adjustments.{{ $member->id }}.score" :placeholder="\App\Grading\GradeRecap::number($this->liveScore)" aria-label="Nilai {{ $member->name }}" class="mt-6" />
                                                    </div>
                                                @endforeach
                                                <p class="text-xs text-muted">Kosongkan nilai untuk memakai nilai kelompok.</p>
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </fieldset>

                            @error('grade')
                                <div class="rounded-xl bg-danger-bg p-3 text-sm text-danger-text" role="alert">{{ $message }}</div>
                            @enderror

                            @if ($canGrade)
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    @if ($canReopen)
                                        <flux:button type="button" variant="ghost" icon="arrow-uturn-left" x-on:click="$flux.modal('reopen').show()">Kembalikan</flux:button>
                                    @else
                                        <span></span>
                                    @endif
                                    <flux:button type="submit" variant="primary" icon="check" wire:loading.attr="disabled">{{ $status === \App\Enums\SubmissionStatus::Graded ? 'Perbarui nilai' : 'Simpan & kirim nilai' }}</flux:button>
                                </div>
                            @endif

                            @if ($status === \App\Enums\SubmissionStatus::Graded)
                                <p class="text-xs text-muted">Dinilai {{ $submission->gradedBy?->name }} · {{ $submission->graded_at?->translatedFormat('d M Y H:i') }}. Perubahan nilai tercatat di jejak aktivitas.</p>
                            @endif
                        </form>
                    @endif
                </x-ui.card>

                <div class="mt-4 flex justify-end">
                    <flux:button size="sm" variant="ghost" icon="table-cells" :href="route('lecturer.grading.recap', $session)" wire:navigate>Rekap nilai sesi ini</flux:button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal kembalikan --}}
    <flux:modal name="reopen" class="w-full max-w-md">
        <form wire:submit="reopen" class="space-y-5">
            <div>
                <h2 class="text-lg font-extrabold text-primary-900">Kembalikan untuk diperbaiki?</h2>
                <p class="mt-1 text-sm text-muted">Ruang simulasi kelompok terbuka lagi untuk diedit. Catatan Anda tampil di halaman praktikum mereka.</p>
            </div>
            <flux:textarea wire:model="reopenReason" label="Apa yang perlu diperbaiki?" rows="3" placeholder="mis. Tagihan pasien SIM-000003 belum dibuat." />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary" icon="arrow-uturn-left">Kembalikan</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
