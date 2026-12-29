{{--
    Tab halaman Laporan Kepala Lab: laporan kegiatan lab (Panduan Bab 7.3) dan laporan semester (rancangan 17 bagian D).
    $active: 'kegiatan' | 'semester' (diberikan langsung, karena request Livewire tidak membawa nama rute halaman).
--}}
<nav class="mb-6 inline-flex rounded-xl bg-white p-1 ring-1 ring-line" aria-label="Jenis laporan">
    @foreach (['kegiatan' => ['admin.report', 'Kegiatan lab'], 'semester' => ['admin.report.semester', 'Laporan semester']] as $key => [$route, $label])
        <a href="{{ route($route) }}" wire:navigate @if ($active === $key) aria-current="page" @endif
            @class(['inline-flex min-h-9 items-center rounded-lg px-4 text-sm font-semibold transition duration-150', 'bg-primary-50 text-primary-700' => $active === $key, 'text-muted hover:text-ink' => $active !== $key])>{{ $label }}</a>
    @endforeach
</nav>
