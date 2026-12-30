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

    @php
        $todos = array_filter([
            $uncheckedToday > 0 ? ['route' => route('lab.checklist'), 'icon' => 'clipboard-document-check', 'title' => $uncheckedToday.' sesi hari ini belum dicek kesiapannya', 'text' => 'Isi checklist kesiapan sebelum sesi dimulai.'] : null,
            $pendingBookings > 0 ? ['route' => route('lab.schedule', ['tab' => 'daftar']), 'icon' => 'inbox-arrow-down', 'title' => $pendingBookings.' permintaan pemakaian ruang menunggu persetujuan', 'text' => 'Periksa bentrok dan kapasitas, lalu setujui atau tolak.'] : null,
            $pendingLoans > 0 ? ['route' => route('lab.loans'), 'icon' => 'hand-raised', 'title' => $pendingLoans.' permintaan pinjam alat menunggu', 'text' => 'Periksa stok, lalu setujui atau tolak.'] : null,
            $overdueLoans > 0 ? ['route' => route('lab.loans', ['tab' => 'dipinjam']), 'icon' => 'clock', 'title' => $overdueLoans.' peminjaman terlambat dikembalikan', 'text' => 'Hubungi peminjam agar segera mengembalikan alat.'] : null,
            $openDamages > 0 ? ['route' => route('lab.damage'), 'icon' => 'exclamation-triangle', 'title' => $openDamages.' laporan kerusakan perlu ditangani', 'text' => 'Periksa alatnya, perbaiki, lalu tandai selesai.'] : null,
            $myActions > 0 ? ['route' => route('lab.actions'), 'icon' => 'clipboard-document-list', 'title' => $myActions.' RTL temuan mutu ditugaskan kepada Anda', 'text' => 'Kerjakan tindakan korektif, lalu catat bukti penyelesaiannya.'] : null,
            $unsignedLogbook > 0 ? ['route' => route('lab.logbook'), 'icon' => 'book-open', 'title' => $unsignedLogbook.' isian logbook belum diparaf', 'text' => 'Periksa kondisi awal/akhir, lalu paraf.'] : null,
            $dueMaintenance > 0 ? ['route' => route('lab.maintenance'), 'icon' => 'wrench-screwdriver', 'title' => $dueMaintenance.' pemeliharaan jatuh tempo dalam 14 hari', 'text' => 'Laksanakan sesuai rencana, lalu catat hasilnya.'] : null,
        ]);
    @endphp
    @if ($todos !== [])
        <div @class(['mb-8 grid gap-3', 'lg:grid-cols-2' => count($todos) >= 2, 'xl:grid-cols-3' => count($todos) >= 3])>
            @foreach ($todos as $todo)
                <a href="{{ $todo['route'] }}" wire:navigate
                    class="flex items-center gap-4 rounded-2xl border border-warning/40 bg-warning-bg/70 p-4 transition duration-150 hover:bg-warning-bg">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-white text-warning-text"><flux:icon :icon="$todo['icon']" class="size-5" /></span>
                    <span class="min-w-0 flex-1">
                        <span class="block font-bold text-warning-text">{{ $todo['title'] }}</span>
                        <span class="block text-sm text-ink-2">{{ $todo['text'] }}</span>
                    </span>
                    <flux:icon.chevron-right class="text-warning-text" />
                </a>
            @endforeach
        </div>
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
