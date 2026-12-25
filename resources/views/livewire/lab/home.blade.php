<div>
    <x-ui.welcome-banner role="laboran" :name="auth()->user()->name">
        {{ $stats['week'] }} sesi praktikum minggu ini. Pastikan ruang dan alat siap sebelum sesi dimulai.
    </x-ui.welcome-banner>

    <div class="mb-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Ruang lab" :value="$stats['rooms']" icon="building-office" />
        <x-ui.stat label="Jenis alat" :value="$stats['items']" icon="computer-desktop" tone="teal" />
        <x-ui.stat label="Alat perlu perhatian" :value="$stats['attention']" icon="wrench-screwdriver" tone="warning" />
        <x-ui.stat label="Sesi minggu ini" :value="$stats['week']" icon="calendar-days" tone="sky" />
    </div>

    @if ($pendingBookings > 0)
        <a href="{{ route('lab.schedule', ['tab' => 'daftar']) }}" wire:navigate
            class="mb-8 flex items-center gap-4 rounded-2xl border border-warning/40 bg-warning-bg/70 p-4 transition duration-150 hover:bg-warning-bg">
            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-white text-warning-text"><flux:icon.inbox-arrow-down class="size-5" /></span>
            <span class="min-w-0 flex-1">
                <span class="block font-bold text-warning-text">{{ $pendingBookings }} permintaan pemakaian ruang menunggu persetujuan</span>
                <span class="block text-sm text-ink-2">Periksa bentrok dan kapasitas, lalu setujui atau tolak.</span>
            </span>
            <flux:icon.chevron-right class="text-warning-text" />
        </a>
    @endif

    <h2 class="mb-4 text-lg font-extrabold text-primary-900">Sesi mendatang</h2>
    @if ($upcoming->isEmpty())
        <x-ui.card><x-ui.empty-state title="Belum ada sesi terjadwal" description="Jadwal pemakaian ruang untuk praktikum akan tampil di sini." /></x-ui.card>
    @else
        <x-ui.card padding="p-0" class="overflow-hidden">
            <ul class="divide-y divide-line">
                @foreach ($upcoming as $session)
                    <li class="flex flex-wrap items-center gap-4 px-5 py-4">
                        <div class="grid size-12 place-items-center rounded-xl bg-primary-50 text-center leading-none text-primary-700">
                            <span class="text-lg font-extrabold">{{ $session->starts_at->format('d') }}</span>
                            <span class="text-[10px] font-semibold uppercase">{{ $session->starts_at->translatedFormat('M') }}</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="font-semibold text-ink">{{ $session->scenario->title }}</div>
                            <div class="text-xs text-muted">{{ $session->practicumClass->course->name }} · Kelas {{ $session->practicumClass->name }} · {{ $session->starts_at->format('H:i') }}–{{ $session->ends_at->format('H:i') }}</div>
                        </div>
                        <span class="text-sm text-ink-2">{{ $session->room?->name ?? 'Ruang belum ditentukan' }}</span>
                        <x-ui.chip :tone="$session->status->color()" dot>{{ $session->status->label() }}</x-ui.chip>
                    </li>
                @endforeach
            </ul>
        </x-ui.card>
    @endif
</div>
