<div>
    <x-ui.welcome-banner role="dosen" :name="auth()->user()->name">
        @if ($stats['running'] > 0)
            Ada <strong>{{ $stats['running'] }} sesi</strong> yang sedang berjalan. <a href="{{ route('lecturer.monitor.index') }}" wire:navigate class="font-semibold underline underline-offset-2">Pantau kelompok sekarang</a>.
        @else
            {{ $upcoming->count() }} sesi praktikum terjadwal untuk kelas Anda.
        @endif
    </x-ui.welcome-banner>

    <div class="mb-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <a href="{{ route('lecturer.classes.index') }}" wire:navigate class="block rounded-2xl focus-visible:outline-2 focus-visible:outline-primary"><x-ui.stat label="Kelas diampu" :value="$stats['classes']" icon="academic-cap" hint="Kelola kelas & kelompok" class="card-hover" /></a>
        <x-ui.stat label="Mahasiswa" :value="$stats['students']" icon="users" tone="teal" />
        <x-ui.stat label="Skenario terbit" :value="$stats['scenarios']" icon="document-text" tone="sky" />
        <x-ui.stat label="Sesi berjalan" :value="$stats['running']" icon="play-circle" tone="warning" />
    </div>

    <div class="mb-4 flex items-center justify-between">
        <h2 class="text-lg font-extrabold text-primary-900">Sesi mendatang</h2>
        <a href="{{ route('lecturer.sessions.index') }}" wire:navigate class="text-sm font-semibold text-primary hover:text-primary-700">Semua sesi</a>
    </div>

    @if ($upcoming->isEmpty())
        <x-ui.card>
            @if ($stats['classes'] === 0)
                <x-ui.empty-state image="kosong-kelas" title="Mulai dengan membuat kelas" description="Buat kelas untuk mata kuliah yang Anda ampu, tambahkan mahasiswa, dan bagi kelompok. Setelah itu susun skenario dan jadwalkan sesinya.">
                    <flux:button variant="primary" icon="user-group" :href="route('lecturer.classes.index')" wire:navigate>Ke Kelas</flux:button>
                </x-ui.empty-state>
            @else
                <x-ui.empty-state title="Belum ada sesi terjadwal" description="Susun skenario praktikum, terbitkan, lalu jadwalkan untuk kelas Anda.">
                    <flux:button variant="primary" icon="document-text" :href="route('lecturer.scenarios.index')" wire:navigate>Ke Skenario</flux:button>
                </x-ui.empty-state>
            @endif
        </x-ui.card>
    @else
        <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($upcoming as $session)
                <x-practicum.session-card :session="$session" :href="route('lecturer.sessions.show', $session)" />
            @endforeach
        </div>
    @endif
</div>
