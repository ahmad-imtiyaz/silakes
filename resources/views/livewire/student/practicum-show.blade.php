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
                    <p class="mt-1 text-sm text-ink-2">{!! nl2br(e(strip_tags($session->scenario->briefing))) !!}</p>
                @endif
            </x-ui.card>

            <x-ui.card>
                <h2 class="text-lg font-extrabold text-primary-900">Langkah praktik</h2>
                <ol class="mt-4 space-y-3">
                    @forelse ($session->scenario->steps->sortBy('position') as $step)
                        <li class="flex gap-3">
                            <span class="grid size-7 shrink-0 place-items-center rounded-full bg-primary-50 text-xs font-bold text-primary-700">{{ $step->position }}</span>
                            <div class="text-sm text-ink-2">
                                {{ $step->instruction }}
                                @if ($step->required_sim_role)
                                    <x-ui.chip tone="info" class="ml-1">{{ $step->required_sim_role->label() }}</x-ui.chip>
                                @endif
                            </div>
                        </li>
                    @empty
                        <li class="text-sm text-muted">Dosen belum menuliskan langkah praktik.</li>
                    @endforelse
                </ol>
            </x-ui.card>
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
                    @else
                        <p class="mt-4 rounded-xl bg-surface p-3 text-xs text-muted">Tombol masuk muncul saat sesi berjalan dan Anda sudah diberi peran.</p>
                    @endif
                @else
                    <x-ui.empty-state title="Ruang simulasi belum disiapkan" description="Dosen akan menyiapkan ruang simulasi untuk kelompok Anda sebelum sesi dimulai." class="py-4" />
                @endif
            </x-ui.card>
        </div>
    </div>
</div>
