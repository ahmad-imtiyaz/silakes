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
