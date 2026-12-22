<div>
    <x-ui.page-header title="Praktikum" description="Semua sesi praktikum di kelas Anda." />

    @if ($sessions->isEmpty())
        <x-ui.card><x-ui.empty-state title="Belum ada praktikum" description="Sesi praktikum akan muncul di sini setelah dosen menjadwalkannya." /></x-ui.card>
    @else
        <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($sessions as $session)
                <x-practicum.session-card :session="$session" :href="route('student.practicum.show', $session)" />
            @endforeach
        </div>
        <div class="mt-6">{{ $sessions->links() }}</div>
    @endif
</div>
