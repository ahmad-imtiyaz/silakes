<div>
    <x-ui.welcome-banner role="dosen" :name="auth()->user()->name">
        @if ($stats['running'] > 0)
            Ada <strong>{{ $stats['running'] }} sesi</strong> yang sedang berjalan. <a href="{{ route('lecturer.monitor.index') }}" wire:navigate class="font-semibold underline underline-offset-2">Pantau kelompok sekarang</a>.
        @else
            {{ $upcoming->count() }} sesi praktikum terjadwal untuk kelas Anda.
        @endif
    </x-ui.welcome-banner>

    <x-lab.survey-invite role="dosen" />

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

    {{-- Rata-rata nilai per CPMK (deck hal. 7) --}}
    @if ($cpmk !== [])
        <div class="mt-10 mb-4 flex flex-wrap items-end justify-between gap-2">
            <div>
                <h2 class="text-lg font-extrabold text-primary-900">Rata-rata nilai per CPMK</h2>
                <p class="text-sm text-muted">Kelas Anda{{ $term ? ' di semester '.$term->name : '' }}. Nilai setiap sesi masuk ke CPMK yang ditautkan skenarionya; capaian yang masih lemah terlihat dari kolom terendah.</p>
            </div>
        </div>
        <div class="grid gap-5 lg:grid-cols-2">
            @foreach ($cpmk as $item)
                <x-ui.card wire:key="cpmk-{{ $item['course']->id }}">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-xs font-semibold text-muted">{{ $item['course']->code }}</div>
                            <h3 class="truncate font-bold text-ink">{{ $item['course']->name }}</h3>
                        </div>
                        <span class="text-xs text-muted">{{ $item['graded'] }} nilai mahasiswa per sesi</span>
                    </div>
                    @if ($item['rows'] === [])
                        <p class="mt-4 rounded-xl bg-surface p-3 text-sm text-muted">Mata kuliah ini belum punya CPMK. Kepala Lab menambahkannya di Data Induk.</p>
                    @else
                        <x-chart.score-columns class="mt-2" low-label="Rata-rata paling rendah di antara CPMK mata kuliah ini"
                            empty="Belum ada hasil kerja yang dinilai di kelas mata kuliah ini."
                            :items="collect($item['rows'])->map(fn ($row) => [
                                'label' => $row['cpmk']->code,
                                'value' => $row['average'],
                                'display' => \App\Grading\GradeRecap::number($row['average']),
                                'hint' => $row['cpmk']->code.' · '.$row['cpmk']->description.' · '.($row['average'] === null ? ($row['sessions'] === 0 ? 'belum dilatih' : 'belum ada nilai') : 'rata-rata '.\App\Grading\GradeRecap::number($row['average']).' dari '.$row['students'].' mahasiswa'),
                            ])->all()" />
                    @endif
                    <div class="mt-4 flex flex-wrap gap-2 border-t border-line pt-3">
                        @foreach ($item['classes'] as $class)
                            <flux:button size="sm" variant="ghost" icon="table-cells" :href="route('lecturer.classes.show', ['practicumClass' => $class->id, 'tab' => 'nilai'])" wire:navigate>Rekap kelas {{ $class->name }}</flux:button>
                        @endforeach
                    </div>
                </x-ui.card>
            @endforeach
        </div>
    @endif
</div>
