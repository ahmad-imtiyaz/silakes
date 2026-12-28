<div @if (count($totals) > 0) wire:poll.30s @endif>
    <x-ui.page-header title="Pantau Sesi" description="Lihat progres setiap kelompok secara langsung: kehadiran, langkah tugas, tindakan terakhir, dan hasil kerja. Halaman pantau diperbarui otomatis selama sesi berjalan." />

    <h2 class="mb-4 text-lg font-extrabold text-primary-900">Sesi berjalan dan siap dibuka</h2>
    @if ($live->isEmpty())
        <x-ui.card class="mb-8">
            <x-ui.empty-state title="Tidak ada sesi yang sedang berjalan" description="Buka sesi dari menu Sesi Praktikum. Sesi yang berjalan atau sudah disiapkan akan tampil di sini untuk dipantau.">
                <flux:button variant="primary" icon="calendar-days" :href="route('lecturer.sessions.index')" wire:navigate>Ke Sesi Praktikum</flux:button>
            </x-ui.empty-state>
        </x-ui.card>
    @else
        <div class="mb-8 grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($live as $session)
                @php($t = $totals[$session->id] ?? null)
                <a href="{{ route('lecturer.monitor.show', $session) }}" wire:navigate wire:key="live-{{ $session->id }}"
                    class="card card-hover block p-5 focus-visible:outline-2 focus-visible:outline-primary">
                    <div class="flex items-start justify-between gap-3">
                        <x-ui.chip :tone="$session->status->color()" dot>{{ $session->status->label() }}</x-ui.chip>
                        <span class="text-xs text-muted">{{ $session->starts_at->translatedFormat('d M Y') }} · {{ $session->starts_at->format('H:i') }}–{{ $session->ends_at->format('H:i') }}</span>
                    </div>
                    <h3 class="mt-3 font-bold text-ink">{{ $session->scenario->title }}</h3>
                    <p class="text-xs text-muted">{{ $session->practicumClass->course->name }} · Kelas {{ $session->practicumClass->name }} · {{ $session->room?->name ?? 'Tanpa ruang' }}</p>
                    @if ($t !== null)
                        <dl class="mt-4 grid grid-cols-3 gap-2 text-center">
                            <div class="rounded-xl bg-surface p-2"><dt class="text-[11px] text-muted">Hadir</dt><dd class="font-bold text-ink">{{ $t['present'] }}/{{ $t['students'] }}</dd></div>
                            <div class="rounded-xl bg-surface p-2"><dt class="text-[11px] text-muted">Mengumpulkan</dt><dd class="font-bold text-ink">{{ $t['submitted'] }}/{{ $t['groups'] }}</dd></div>
                            <div @class(['rounded-xl p-2', 'bg-warning-bg' => $t['attention'] > 0, 'bg-surface' => $t['attention'] === 0])><dt class="text-[11px] text-muted">Perlu perhatian</dt><dd @class(['font-bold', 'text-warning-text' => $t['attention'] > 0, 'text-ink' => $t['attention'] === 0])>{{ $t['attention'] }}</dd></div>
                        </dl>
                    @else
                        <p class="mt-4 rounded-xl bg-primary-50 p-3 text-xs text-primary-700">{{ $session->workspaces_count }} ruang simulasi siap. Buka sesi dari halaman kelola agar presensi dimulai.</p>
                    @endif
                    <span class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-primary">Pantau <flux:icon.arrow-right variant="micro" /></span>
                </a>
            @endforeach
        </div>
    @endif

    @if ($recent->isNotEmpty())
        <h2 class="mb-4 text-lg font-extrabold text-primary-900">Baru ditutup (7 hari terakhir)</h2>
        <x-ui.card padding="p-0" class="overflow-hidden">
            <ul class="divide-y divide-line">
                @foreach ($recent as $session)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3" wire:key="recent-{{ $session->id }}">
                        <div>
                            <div class="font-semibold text-ink">{{ $session->scenario->title }}</div>
                            <div class="text-xs text-muted">{{ $session->starts_at->translatedFormat('d M Y H:i') }} · Kelas {{ $session->practicumClass->name }} · hadir {{ $session->attendances_count }}</div>
                        </div>
                        <flux:button size="sm" variant="ghost" :href="route('lecturer.monitor.show', $session)" wire:navigate icon:trailing="chevron-right">Rekap pantau</flux:button>
                    </li>
                @endforeach
            </ul>
        </x-ui.card>
    @endif
</div>
