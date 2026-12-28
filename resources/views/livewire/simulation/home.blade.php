<div>
    <div class="relative mb-8 overflow-hidden rounded-3xl bg-linear-to-br from-primary-900 to-primary px-6 py-7 text-white shadow-card sm:px-8">
        <div class="pointer-events-none absolute -top-16 -right-10 size-56 rounded-full bg-white/10" aria-hidden="true"></div>
        <div class="relative flex flex-col items-start gap-6 sm:flex-row sm:items-center sm:justify-between">
            <div class="max-w-xl">
                <p class="text-sm font-medium text-primary-200">{{ $workspace->session->scenario->title }}</p>
                <h1 class="mt-1 text-2xl font-extrabold sm:text-3xl">Selamat bertugas di {{ $facility?->name }}</h1>
                <p class="mt-2 text-sm text-primary-100">Semua pasien, pegawai, {{ $facility?->isPuskesmas() ? 'sasaran, wilayah,' : '' }} dan tarif di sini fiktif. Kerjakan langkah praktik sesuai peran Anda.</p>
            </div>
            <x-ui.image :name="$facility?->imageSlot() ?? 'fasilitas-rs'" alt="" eager class="hidden h-32 w-auto sm:block" width="228" height="128" />
        </div>
    </div>

    <div class="mb-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Kunjungan hari ini" :value="$stats['visits']" icon="user-plus" />
        <x-ui.stat label="Menunggu di antrean" :value="$stats['waiting']" icon="queue-list" tone="warning" />
        @if ($facility?->isPuskesmas())
            <x-ui.stat label="Sasaran program aktif" :value="$stats['targets']" icon="users" tone="teal" hint="Register sasaran (pengenal SAS-)" />
            <x-ui.stat label="Kegiatan program bulan ini" :value="$stats['activities']" icon="calendar-days" tone="success" />
        @else
            <x-ui.stat label="Pasien dirawat" :value="$stats['inpatients']" icon="home-modern" tone="teal" />
            <x-ui.stat label="Tempat tidur kosong" :value="$stats['freeBeds']" icon="check-circle" tone="success" />
        @endif
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-ui.card padding="p-0" class="overflow-hidden">
                <div class="flex items-center justify-between px-5 pt-5">
                    <h2 class="text-lg font-extrabold text-primary-900">Kunjungan terbaru</h2>
                </div>
                @if ($recent->isEmpty())
                    <x-ui.empty-state image="kosong-antrean" title="Belum ada kunjungan" description="Kunjungan yang didaftarkan petugas loket akan tampil di sini." />
                @else
                    <ul class="mt-3 divide-y divide-line">
                        @foreach ($recent as $visit)
                            <li>
                                <a href="{{ route('sim.visit', [$workspace, $visit->id]) }}" wire:navigate class="flex flex-wrap items-center gap-4 px-5 py-3 hover:bg-surface">
                                    <x-sim.patient :patient="$visit->patient" class="flex-1" />
                                    <div class="text-right text-xs text-muted"><div class="font-mono font-semibold text-ink-2">{{ $visit->visit_number }}</div>{{ $visit->serviceUnit->name }}</div>
                                    <x-ui.chip :tone="$visit->status->color()" dot>{{ $visit->status->label() }}</x-ui.chip>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>
        </div>

        <div class="space-y-6">
            @if ($shortcuts !== [])
                <x-ui.card>
                    <h2 class="text-lg font-extrabold text-primary-900">Menu tugas Anda</h2>
                    <div class="mt-4 grid gap-2">
                        @foreach ($shortcuts as $group)
                            @foreach ($group['items'] as $item)
                                <a href="{{ route($item['route'], $workspace) }}" wire:navigate class="flex min-h-11 items-center gap-3 rounded-xl border border-line px-3 text-sm font-semibold text-ink-2 transition hover:border-primary-200 hover:bg-primary-50 hover:text-primary-700">
                                    <flux:icon :icon="$item['icon']" class="size-5 text-primary-500" /> {{ $item['label'] }}
                                    <flux:icon.chevron-right variant="micro" class="ml-auto" />
                                </a>
                            @endforeach
                        @endforeach
                    </div>
                </x-ui.card>
            @endif

            <x-ui.card>
                <h2 class="text-lg font-extrabold text-primary-900">Langkah praktik</h2>
                <ol class="mt-4 space-y-3">
                    @forelse ($steps as $step)
                        <li class="flex gap-3 text-sm text-ink-2">
                            <span class="grid size-6 shrink-0 place-items-center rounded-full bg-primary-50 text-xs font-bold text-primary-700">{{ $step->position }}</span>
                            <span>{{ $step->instruction }}</span>
                        </li>
                    @empty
                        <li class="text-sm text-muted">Belum ada langkah praktik.</li>
                    @endforelse
                </ol>
            </x-ui.card>
        </div>
    </div>
</div>
