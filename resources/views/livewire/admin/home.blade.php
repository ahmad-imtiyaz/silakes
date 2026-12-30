<div>
    <x-ui.welcome-banner role="kepala_lab" :name="auth()->user()->name">
        Ringkasan laboratorium: {{ $stats['sessions'] }} sesi praktikum, {{ $stats['scenarios'] }} skenario terbit, {{ $stats['items'] }} jenis alat.
    </x-ui.welcome-banner>

    <div class="mb-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Mata kuliah" :value="$stats['courses']" icon="book-open" />
        <x-ui.stat label="Skenario terbit" :value="$stats['scenarios']" icon="document-text" tone="sky" />
        <x-ui.stat label="Sesi praktikum" :value="$stats['sessions']" icon="calendar-days" tone="teal" />
        <x-ui.stat label="Jenis alat" :value="$stats['items']" icon="computer-desktop" tone="warning" />
    </div>

    <x-ui.card class="mb-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-lg font-extrabold text-primary-900">Mutu laboratorium</h2>
                <p class="text-sm text-muted">{{ $quality['term'] ? 'Indikator Bab 9.1 · '.$quality['term']->name : 'Belum ada semester aktif' }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <flux:button size="sm" variant="outline" icon="presentation-chart-line" :href="route('admin.quality.indicators')" wire:navigate>Indikator</flux:button>
                <flux:button size="sm" variant="outline" icon="clipboard-document-list" :href="route('admin.quality.actions')" wire:navigate>RTL Temuan</flux:button>
            </div>
        </div>
        <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <div class="rounded-xl bg-success-bg px-4 py-3"><span class="block text-xs text-success-text">Indikator tercapai</span><span class="font-display text-xl font-extrabold text-ink">{{ $quality['achieved'] }} / {{ $quality['indicators'] }}</span></div>
            <div class="rounded-xl bg-danger-bg px-4 py-3"><span class="block text-xs text-danger-text">Belum tercapai</span><span class="font-display text-xl font-extrabold text-ink">{{ $quality['not_achieved'] }}</span></div>
            <a href="{{ route('admin.quality.actions') }}" wire:navigate class="rounded-xl bg-warning-bg px-4 py-3 hover:brightness-95"><span class="block text-xs text-warning-text">RTL terbuka · lewat target</span><span class="font-display text-xl font-extrabold text-ink">{{ $quality['open_actions'] }} · {{ $quality['overdue'] }}</span>@if ($quality['no_pic'])<span class="block text-xs text-danger-text">{{ $quality['no_pic'] }} tanpa PIC/target</span>@endif</a>
            <a href="{{ route('admin.quality.actions', ['status' => 'menunggu']) }}" wire:navigate class="rounded-xl bg-primary-50 px-4 py-3 hover:brightness-95"><span class="block text-xs text-primary-700">Menunggu verifikasi</span><span class="font-display text-xl font-extrabold text-ink">{{ $quality['awaiting'] }}</span></a>
            <a href="{{ route('admin.quality.documents') }}" wire:navigate class="rounded-xl bg-surface px-4 py-3 hover:brightness-95"><span class="block text-xs text-muted">Dokumen wajib perlu perhatian · survei dibuka</span><span class="font-display text-xl font-extrabold text-ink">{{ $quality['review_due'] }} · {{ $quality['survey_open'] }}</span></a>
        </div>
    </x-ui.card>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-ui.card>
            <h2 class="text-lg font-extrabold text-primary-900">Pengguna aktif</h2>
            <ul class="mt-4 space-y-3">
                @foreach ($roles as $label => $count)
                    <li class="flex items-center justify-between text-sm"><span class="text-ink-2">{{ $label }}</span><span class="font-bold text-ink">{{ $count }}</span></li>
                @endforeach
            </ul>
        </x-ui.card>
        <x-ui.card>
            <h2 class="text-lg font-extrabold text-primary-900">Kondisi alat</h2>
            <ul class="mt-4 space-y-3">
                @foreach ($conditions as $row)
                    <li class="flex items-center justify-between text-sm">
                        <x-ui.chip :tone="$row['condition']->color()" dot>{{ $row['condition']->label() }}</x-ui.chip>
                        <span class="font-bold text-ink">{{ $row['count'] }}</span>
                    </li>
                @endforeach
            </ul>
        </x-ui.card>
    </div>
</div>
