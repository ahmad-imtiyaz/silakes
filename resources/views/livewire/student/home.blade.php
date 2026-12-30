<div>
    <x-ui.welcome-banner role="mahasiswa" :name="auth()->user()->name">
        @if ($running)
            Sesi <strong>{{ $running->scenario->title }}</strong> sedang berjalan. Isi presensi, lalu masuk ruang simulasi.
        @elseif ($this->upcoming->isNotEmpty())
            Praktikum berikutnya: {{ $this->upcoming->first()->starts_at->translatedFormat('l, d M Y') }} pukul {{ $this->upcoming->first()->starts_at->format('H:i') }}.
        @else
            Belum ada praktikum terjadwal. Selamat belajar!
        @endif
    </x-ui.welcome-banner>

    <x-lab.survey-invite role="mahasiswa" />

    @if ($running)
        <div class="card mb-8 flex flex-col items-start gap-4 border-warning/40 bg-warning-bg/50 p-5 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <span class="relative flex size-3"><span class="absolute inline-flex size-full animate-ping rounded-full bg-warning opacity-75"></span><span class="relative inline-flex size-3 rounded-full bg-warning"></span></span>
                <div>
                    <div class="font-bold text-ink">Sesi sedang berjalan</div>
                    <div class="text-sm text-ink-2">{{ $running->scenario->title }}</div>
                </div>
            </div>
            <flux:button variant="primary" :href="route('student.practicum.show', $running)" wire:navigate icon:trailing="arrow-right">Buka sesi</flux:button>
        </div>
    @endif

    <div class="mb-4 flex items-center justify-between">
        <h2 class="text-lg font-extrabold text-primary-900">Praktikum mendatang</h2>
        <a href="{{ route('student.practicum.index') }}" wire:navigate class="text-sm font-semibold text-primary hover:text-primary-700">Lihat semua</a>
    </div>

    @if ($this->upcoming->isEmpty())
        <x-ui.card><x-ui.empty-state title="Belum ada praktikum" description="Jadwal praktikum akan muncul di sini setelah dosen membuat sesi untuk kelas Anda." /></x-ui.card>
    @else
        <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($this->upcoming as $session)
                <x-practicum.session-card :session="$session" :href="route('student.practicum.show', $session)" />
            @endforeach
        </div>
    @endif
</div>
