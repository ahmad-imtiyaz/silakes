@php
    $published = $scenario->status === \App\Enums\ScenarioStatus::Published;
    $payload = $scenario->dataset?->payload ?? [];
@endphp

<div>
    <x-ui.page-header :title="$scenario->title" :description="$scenario->course->code.' · '.$scenario->course->name.($mine ? '' : ' · oleh '.$scenario->owner?->name)"
        :back="route('lecturer.scenarios.index')" back-label="Daftar skenario">
        <x-slot:actions>
            <x-ui.chip :tone="$scenario->status->color()" dot>{{ $scenario->status->label() }}</x-ui.chip>
            @if ($mine)
                <flux:button variant="outline" icon="pencil-square" :href="route('lecturer.scenarios.edit', $scenario)" wire:navigate>{{ $locked ? 'Buka wizard' : 'Ubah' }}</flux:button>
                @if ($published)
                    <flux:button variant="primary" icon="calendar-days" :href="route('lecturer.scenarios.edit', ['scenario' => $scenario, 'langkah' => 'jadwal'])" wire:navigate>Jadwalkan sesi</flux:button>
                @endif
            @endif
            @if ($canDuplicate)
                <flux:button :variant="$mine ? 'ghost' : 'primary'" icon="document-duplicate" wire:click="duplicate">{{ $mine ? 'Buat salinan' : 'Salin ke skenario saya' }}</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @if ($mine && ! $published)
        <div class="mb-6 flex flex-wrap items-center gap-4 rounded-2xl bg-primary-50 px-5 py-4 ring-1 ring-primary-200">
            <flux:icon.pencil-square class="size-6 shrink-0 text-primary-700" />
            <p class="min-w-0 flex-1 text-sm text-primary-800"><span class="font-semibold">Masih draf.</span> {{ $readiness->completedCount() }} dari 5 bagian wajib lengkap. Mahasiswa belum bisa memakai skenario ini sampai diterbitkan.</p>
            <flux:button size="sm" variant="primary" :href="route('lecturer.scenarios.edit', $scenario)" wire:navigate icon:trailing="arrow-right">Lanjutkan</flux:button>
        </div>
    @endif

    <div class="grid items-start gap-6 lg:grid-cols-3">
        <div class="grid min-w-0 gap-6 lg:col-span-2">
            <x-ui.card>
                <div class="flex flex-wrap gap-2">
                    @foreach ($scenario->units->sortBy('code') as $unit)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-surface px-2.5 py-1 text-xs font-semibold text-ink-2 ring-1 ring-line">
                            <span class="size-2 rounded-full" style="background: {{ $unit->color }}" aria-hidden="true"></span>{{ $unit->code }} {{ \Illuminate\Support\Str::limit($unit->name, 30) }}
                        </span>
                    @endforeach
                </div>
                <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-4">
                    <div><dt class="text-muted">Mode</dt><dd class="font-semibold text-ink">{{ $scenario->mode->label() }}</dd></div>
                    <div><dt class="text-muted">Durasi</dt><dd class="font-semibold text-ink">{{ $scenario->duration_minutes }} menit</dd></div>
                    <div><dt class="text-muted">Jenis</dt><dd class="font-semibold text-ink">{{ $scenario->type->label() }}</dd></div>
                    <div><dt class="text-muted">Fasilitas</dt><dd class="font-semibold text-ink">{{ $scenario->facility_type->label() }}</dd></div>
                </dl>

                <h2 class="mt-6 text-sm font-bold uppercase tracking-wide text-primary-700">Tujuan</h2>
                <p class="mt-1 text-sm text-ink-2">{{ $scenario->objective ?: 'Belum diisi.' }}</p>

                <h2 class="mt-6 text-sm font-bold uppercase tracking-wide text-primary-700">CPMK yang dilatih</h2>
                @if ($scenario->cpmks->isEmpty())
                    <p class="mt-1 text-sm text-muted">Belum ada CPMK yang ditautkan.</p>
                @else
                    <ul class="mt-2 grid gap-2">
                        @foreach ($scenario->cpmks->sortBy('code') as $cpmk)
                            <li class="flex gap-3 rounded-xl bg-surface px-3 py-2 text-sm"><span class="shrink-0 whitespace-nowrap font-semibold text-primary-700">{{ $cpmk->code }}</span><span class="text-ink-2">{{ $cpmk->description }}</span></li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>

            <x-ui.card>
                <h2 class="text-base font-bold text-ink">Briefing kasus</h2>
                @if (blank($scenario->briefing))
                    <p class="mt-2 text-sm text-muted">Belum ditulis.</p>
                @else
                    <div class="md mt-2 text-sm text-ink-2">{{ \App\Support\Markdown::render($scenario->briefing) }}</div>
                @endif
                @if ($scenario->attachments->isNotEmpty())
                    <ul class="mt-4 flex flex-wrap gap-2">
                        @foreach ($scenario->attachments as $attachment)
                            <li><a href="{{ route('scenarios.attachment', $attachment) }}" class="inline-flex min-h-9 items-center gap-2 rounded-lg border border-line bg-surface px-3 py-1.5 text-sm font-medium text-primary hover:border-primary-200 hover:bg-primary-50"><flux:icon.paper-clip variant="micro" /> {{ $attachment->original_name }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>

            <x-ui.card>
                <h2 class="text-base font-bold text-ink">Langkah tugas <span class="font-normal text-muted">· menjadi checklist mahasiswa</span></h2>
                @if ($scenario->steps->isEmpty())
                    <p class="mt-2 text-sm text-muted">Belum ada langkah.</p>
                @else
                    <ol class="mt-3 grid gap-2">
                        @foreach ($scenario->steps->sortBy('position') as $step)
                            <li class="flex items-start gap-3 rounded-xl border border-line px-3 py-2.5 text-sm">
                                <span class="grid size-6 shrink-0 place-items-center rounded-full bg-primary-50 text-xs font-bold text-primary-700">{{ $loop->iteration }}</span>
                                <span class="min-w-0 flex-1 text-ink">{{ $step->instruction }}</span>
                                @if ($step->required_sim_role)
                                    <x-ui.chip tone="info">{{ $step->required_sim_role->label() }}</x-ui.chip>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-ui.card>

            <x-ui.card padding="p-0" class="overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-2 p-5 pb-3">
                    <h2 class="text-base font-bold text-ink">Rubrik penilaian</h2>
                    @if ($scenario->rubric)
                        <span class="text-sm text-muted">Total bobot {{ (int) $scenario->rubric->criteria->sum('weight') }}% · skala 1–4</span>
                    @endif
                </div>
                @if (! $scenario->rubric || $scenario->rubric->criteria->isEmpty())
                    <p class="px-5 pb-5 text-sm text-muted">Belum disusun.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[600px] table-fixed text-left text-sm">
                            <colgroup><col class="w-[22%]"><col class="w-[9%]"><col span="4" class="w-[17.25%]"></colgroup>
                            <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                                <tr>
                                    <th class="px-5 py-3">Kriteria</th>
                                    <th class="px-3 py-3 text-right">Bobot</th>
                                    @foreach ([1, 2, 3, 4] as $score)
                                        <th class="px-3 py-3">Skor {{ $score }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line align-top">
                                @foreach ($scenario->rubric->criteria->sortBy('position') as $criterion)
                                    <tr>
                                        <td class="px-5 py-3 font-semibold text-ink">{{ $criterion->name }}</td>
                                        <td class="px-3 py-3 text-right font-semibold text-primary-700">{{ (int) $criterion->weight }}%</td>
                                        @foreach ([1, 2, 3, 4] as $score)
                                            <td class="px-3 py-3 text-ink-2">{{ $criterion->levels->firstWhere('score', $score)?->descriptor }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-ui.card>
        </div>

        <aside class="grid gap-6">
            <x-ui.card>
                <h2 class="text-base font-bold text-ink">Paket data kasus</h2>
                @if ($scenario->dataset)
                    <x-ui.image name="fasilitas-rs" alt="Ilustrasi fasilitas simulasi" class="mt-3 h-auto w-full rounded-xl" width="280" height="160" />
                    <p class="mt-3 font-semibold text-ink">{{ $scenario->dataset->name }}</p>
                    <dl class="mt-2 grid grid-cols-2 gap-2 text-sm">
                        <div class="rounded-lg bg-surface px-3 py-2"><dt class="text-xs text-muted">Pasien</dt><dd class="font-bold text-ink">{{ count($payload['patients'] ?? []) }}</dd></div>
                        <div class="rounded-lg bg-surface px-3 py-2"><dt class="text-xs text-muted">Tempat tidur</dt><dd class="font-bold text-ink">{{ count($payload['beds'] ?? []) }}</dd></div>
                        <div class="rounded-lg bg-surface px-3 py-2"><dt class="text-xs text-muted">Unit layanan</dt><dd class="font-bold text-ink">{{ count($payload['service_units'] ?? []) }}</dd></div>
                        <div class="rounded-lg bg-surface px-3 py-2"><dt class="text-xs text-muted">Jebakan</dt><dd class="font-bold text-ink">{{ count($scenario->dataset->traps ?? []) }}</dd></div>
                    </dl>
                    <p class="mt-3 flex items-start gap-2 text-xs text-ink-2">
                        <flux:icon.sparkles variant="micro" class="mt-px shrink-0 text-primary-500" />
                        <span>Umpan balik otomatis ke mahasiswa: <strong>{{ $scenario->show_auto_feedback ? 'tampil setelah sesi ditutup' : 'tidak ditampilkan' }}</strong></span>
                    </p>
                @else
                    <p class="mt-2 text-sm text-muted">Belum dipilih.</p>
                @endif
            </x-ui.card>

            <x-ui.card>
                <h2 class="text-base font-bold text-ink">Peran simulasi</h2>
                @if ($scenario->roleTemplates->isEmpty())
                    <p class="mt-2 text-sm text-muted">Belum dipilih.</p>
                @else
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach ($scenario->roleTemplates->sortBy(fn ($t) => $t->sim_role->unitCode().$t->sim_role->label()) as $template)
                            <x-ui.chip tone="info">{{ $template->sim_role->label() }}</x-ui.chip>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>

            @if ($mine)
                <x-ui.card>
                    <h2 class="text-base font-bold text-ink">Sesi</h2>
                    @if ($scenario->sessions->isEmpty())
                        <p class="mt-2 text-sm text-muted">{{ $published ? 'Belum dijadwalkan.' : 'Terbitkan dulu untuk menjadwalkan.' }}</p>
                    @else
                        <ul class="mt-3 grid gap-2">
                            @foreach ($scenario->sessions as $session)
                                <li>
                                    <a href="{{ route('lecturer.sessions.show', $session) }}" wire:navigate class="flex items-center gap-3 rounded-xl border border-line px-3 py-2 text-sm hover:border-primary-200 hover:bg-primary-50/50">
                                        <span class="min-w-0 flex-1">
                                            <span class="block font-semibold text-ink">{{ $session->practicumClass->name }} · {{ $session->starts_at->translatedFormat('d M Y') }}</span>
                                            <span class="block text-xs text-muted">{{ $session->starts_at->format('H:i') }}–{{ $session->ends_at->format('H:i') }} · {{ $session->room?->name ?? 'Tanpa ruang' }}</span>
                                        </span>
                                        <x-ui.chip :tone="$session->status->color()" dot>{{ $session->status->label() }}</x-ui.chip>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-ui.card>
            @endif
        </aside>
    </div>
</div>
