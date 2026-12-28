@php($status = $session->status)
<div>
    <x-ui.page-header :title="$session->scenario->title" :back="route('lecturer.sessions.index')" back-label="Semua sesi"
        :description="$session->practicumClass->course->name.' · Kelas '.$session->practicumClass->name.' · '.$session->starts_at->translatedFormat('l, d M Y H:i')">
        <x-slot:actions>
            <x-ui.chip :tone="$status->color()" dot>{{ $status->label() }}</x-ui.chip>
            @can('view', $session->scenario)
                <flux:button variant="ghost" icon="document-text" :href="route('lecturer.scenarios.show', $session->scenario)" wire:navigate>Skenario</flux:button>
            @endcan
            @if ($status === \App\Enums\SessionStatus::Planned)
                <flux:button variant="primary" icon="sparkles" wire:click="prepare" wire:loading.attr="disabled">Siapkan sesi</flux:button>
            @elseif ($status === \App\Enums\SessionStatus::Ready)
                <flux:button variant="primary" icon="play" wire:click="start" wire:loading.attr="disabled">Buka sesi</flux:button>
            @elseif ($status === \App\Enums\SessionStatus::Running)
                <flux:button variant="danger" icon="stop-circle" x-on:click="$flux.modal('close-session').show()">Tutup sesi</flux:button>
            @endif
            @if ($this->workspaces->isNotEmpty())
                <flux:button icon="signal" :href="route('lecturer.monitor.show', $session)" wire:navigate>Pantau langsung</flux:button>
                <flux:button icon="clipboard-document-check" :href="route('lecturer.grading.index', ['sesi' => $session->id, 'status' => 'semua'])" wire:navigate>Penilaian</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    {{-- Alur status sesi --}}
    <x-ui.card class="mb-6">
        @php($steps = [['planned', 'Terencana', 'Jadwal sudah dibuat'], ['ready', 'Siap', 'Ruang simulasi berisi data awal'], ['running', 'Berjalan', 'Presensi dibuka, kelompok bekerja'], ['closed', 'Ditutup', 'Hasil kerja dikumpulkan'], ['evaluated', 'Dinilai', 'Semua hasil sudah dinilai']])
        @php($order = ['planned' => 0, 'ready' => 1, 'running' => 2, 'closed' => 3, 'evaluated' => 5])
        <ol class="grid gap-4 sm:grid-cols-3 lg:grid-cols-5">
            @foreach ($steps as $i => [$key, $label, $hint])
                @php($done = $order[$status->value] > $i)
                @php($current = $order[$status->value] === $i)
                <li class="flex items-start gap-3">
                    <span @class(['grid size-8 shrink-0 place-items-center rounded-full text-sm font-bold', 'bg-primary text-white' => $current, 'bg-success text-white' => $done, 'bg-zinc-100 text-muted' => ! $done && ! $current])>
                        @if ($done) <flux:icon.check variant="mini" /> @else {{ $i + 1 }} @endif
                    </span>
                    <div><div @class(['text-sm font-bold', 'text-primary-700' => $current, 'text-ink' => ! $current])>{{ $label }}</div><div class="text-xs text-muted">{{ $hint }}</div></div>
                </li>
            @endforeach
        </ol>
        @if ($status === \App\Enums\SessionStatus::Planned)
            <p class="mt-4 rounded-xl bg-primary-50 p-3 text-sm text-primary-700">
                <strong>Siapkan sesi</strong> akan membuat ruang simulasi untuk setiap kelompok dari paket data
                "{{ $session->scenario->dataset?->name ?? '–' }}" dan membagi peran otomatis. Peran bisa diubah sesudahnya.
            </p>
        @endif
    </x-ui.card>

    @if ($status === \App\Enums\SessionStatus::Running)
        <div class="mb-6 grid gap-6 md:grid-cols-3" wire:poll.10s>
            <div class="card relative overflow-hidden bg-linear-to-br from-primary-900 to-primary p-6 text-white md:col-span-2">
                <div class="text-sm font-medium text-primary-200">Kode presensi</div>
                <div class="mt-2 font-mono text-5xl font-extrabold tracking-[0.3em]">{{ $session->attendance_code }}</div>
                <p class="mt-3 text-sm text-primary-100">Tampilkan kode ini di layar kelas. Mahasiswa mengisinya di halaman praktikum.</p>
                <flux:icon.qr-code class="absolute -right-4 -bottom-4 size-36 text-white/10" />
            </div>
            <x-ui.stat label="Mahasiswa hadir" :value="count($this->presentIds).' / '.$session->practicumClass->students->count()" icon="user-group" tone="success" hint="Diperbarui otomatis tiap 10 detik" />
        </div>
    @endif

    <div class="mb-4 flex items-center justify-between">
        <h2 class="text-lg font-extrabold text-primary-900">Ruang simulasi kelompok</h2>
        @if ($session->scenario->roleTemplates->isNotEmpty())
            <div class="hidden flex-wrap items-center gap-1 text-xs text-muted md:flex">Peran skenario:
                @foreach ($session->scenario->roleTemplates as $template)
                    <x-ui.chip tone="info">{{ $template->sim_role->label() }}</x-ui.chip>
                @endforeach
            </div>
        @endif
    </div>

    @if ($this->workspaces->isEmpty())
        <x-ui.card><x-ui.empty-state title="Ruang simulasi belum dibuat" description="Klik “Siapkan sesi” untuk membuat ruang simulasi setiap kelompok dari paket data skenario." /></x-ui.card>
    @else
        <div class="grid gap-5 xl:grid-cols-2">
            @foreach ($this->workspaces as $workspace)
                <x-ui.card wire:key="ws-{{ $workspace->id }}">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h3 class="font-bold text-ink">{{ $workspace->owner->name }}</h3>
                            <p class="text-xs text-muted">Ruang #{{ $workspace->id }} · reset {{ $workspace->reset_count }}× · {{ $workspace->archives_count }} arsip</p>
                            @if ($workspace->submission)
                                <a href="{{ route('lecturer.grading.show', $workspace->submission) }}" wire:navigate class="mt-1.5 inline-flex items-center gap-1.5 text-xs font-semibold text-primary hover:text-primary-700">
                                    <x-ui.chip :tone="$workspace->submission->status->color()" dot>{{ $workspace->submission->status->label() }}</x-ui.chip>
                                    @if ($workspace->submission->status === \App\Enums\SubmissionStatus::Graded)
                                        Nilai {{ \App\Grading\GradeRecap::number((float) $workspace->submission->final_score) }}
                                    @elseif ($workspace->submission->status === \App\Enums\SubmissionStatus::Submitted)
                                        Nilai sekarang →
                                    @endif
                                </a>
                            @endif
                        </div>
                        <div class="flex gap-2">
                            <flux:button size="sm" variant="ghost" icon="eye" :href="route('sim.home', $workspace)">Buka ruang</flux:button>
                            @if (in_array($status, [\App\Enums\SessionStatus::Ready, \App\Enums\SessionStatus::Running], true))
                                <flux:button size="sm" variant="ghost" icon="arrow-path" wire:click="confirmReset({{ $workspace->id }})">Reset</flux:button>
                            @endif
                        </div>
                    </div>
                    <ul class="mt-4 divide-y divide-line">
                        @foreach ($workspace->members() as $member)
                            <li class="flex items-center gap-3 py-2.5" wire:key="m-{{ $workspace->id }}-{{ $member->id }}">
                                <x-ui.avatar :user="$member" size="size-8" />
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-1.5 text-sm font-semibold text-ink">
                                        {{ $member->name }}
                                        @if (in_array($member->id, $this->presentIds, true))
                                            <flux:icon.check-badge variant="mini" class="text-success" title="Hadir" />
                                        @endif
                                    </div>
                                    <div class="mt-1 flex flex-wrap gap-1">
                                        @forelse ($workspace->rolesFor($member) as $role)
                                            <x-ui.chip tone="info">{{ $role->label() }}</x-ui.chip>
                                        @empty
                                            <span class="text-xs text-danger-text">Belum ada peran</span>
                                        @endforelse
                                    </div>
                                </div>
                                @if (in_array($status, [\App\Enums\SessionStatus::Ready, \App\Enums\SessionStatus::Running], true))
                                    <flux:button size="sm" variant="subtle" icon="pencil-square" wire:click="editRoles({{ $workspace->id }}, {{ $member->id }})" aria-label="Atur peran {{ $member->name }}" />
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </x-ui.card>
            @endforeach
        </div>
    @endif

    {{-- Modal atur peran --}}
    <flux:modal name="edit-roles" class="w-full max-w-lg">
        <form wire:submit="saveRoles" class="space-y-5">
            <div>
                <h2 class="text-lg font-extrabold text-primary-900">Atur peran simulasi</h2>
                <p class="text-sm text-muted">Peran menentukan menu dan tindakan yang boleh dilakukan di ruang simulasi.</p>
            </div>
            @foreach ($roleGroups as $unit => $roles)
                <fieldset>
                    <legend class="mb-2 text-xs font-bold uppercase tracking-wide text-primary-700">{{ $unit }}</legend>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($roles as $role)
                            <label class="flex min-h-10 cursor-pointer items-center gap-2 rounded-xl border border-line px-3 text-sm hover:border-primary-200 has-checked:border-primary has-checked:bg-primary-50">
                                <input type="checkbox" wire:model="selectedRoles" value="{{ $role->value }}" class="size-4 accent-primary">
                                {{ $role->label() }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Simpan peran</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Modal tutup sesi --}}
    <flux:modal name="close-session" class="w-full max-w-md">
        <div class="space-y-5">
            <div>
                <h2 class="text-lg font-extrabold text-primary-900">Tutup sesi praktikum?</h2>
                @php($pending = $this->workspaces->filter(fn ($w) => $w->submission?->status === \App\Enums\SubmissionStatus::InProgress)->count())
                <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-ink-2">
                    <li>Presensi berhenti dan ruang simulasi menjadi mode baca.</li>
                    <li>Hasil kerja bisa dinilai di menu <strong>Penilaian</strong>.</li>
                    @if ($pending > 0)
                        <li><strong>{{ $pending }} kelompok</strong> belum mengumpulkan; hasilnya akan dikumpulkan otomatis apa adanya.</li>
                    @endif
                </ul>
                <p class="mt-3 text-xs text-muted">Sesi yang sudah ditutup tidak bisa dibuka lagi.</p>
            </div>
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button variant="danger" icon="stop-circle" wire:click="closeSession">Tutup sesi</flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- Modal reset --}}
    <flux:modal name="reset-workspace" class="w-full max-w-md">
        <form wire:submit="resetWorkspace" class="space-y-5">
            <div>
                <h2 class="text-lg font-extrabold text-primary-900">Reset ruang simulasi?</h2>
                <p class="text-sm text-muted">Hasil kerja kelompok <strong>disimpan sebagai arsip</strong> lebih dulu, lalu data kembali seperti awal sesi.</p>
            </div>
            <flux:textarea wire:model="resetReason" label="Alasan reset" placeholder="mis. Kelompok salah memilih pasien dan ingin mengulang" rows="3" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="danger" icon="arrow-path">Arsipkan lalu reset</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
