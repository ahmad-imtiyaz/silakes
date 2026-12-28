{{-- Profil wilayah & tabel sasaran (keluaran U-06 "Profil wilayah dan tabel sasaran"). --}}
<x-sim.print title="Profil Wilayah & Tabel Sasaran" :facility="$facility" wide footer="Wilayah, penduduk, dan sasaran fiktif untuk latihan; bukan data kependudukan sungguhan.">
    <div class="mb-6">
        <h1 class="font-display text-2xl font-extrabold text-primary-900">Profil Wilayah &amp; Tabel Sasaran</h1>
        <div class="mt-1 text-sm text-muted">{{ $facility->name }} ({{ $facility->code }}) · tabel sasaran tahun {{ $table->year }} · per {{ now()->translatedFormat('d M Y') }}</div>
    </div>

    <section class="mb-6 break-inside-avoid">
        <h2 class="mb-2 border-b-2 border-line pb-1 text-sm font-extrabold text-primary-900">A. Identitas Puskesmas</h2>
        <table class="w-full text-left text-xs">
            <tbody>
                <tr><td class="w-48 py-1 text-muted">Nama &amp; kode</td><td class="py-1 font-semibold">{{ $facility->name }} ({{ $facility->code }})</td></tr>
                <tr><td class="py-1 text-muted">Kategori</td><td class="py-1">{{ $profile['category'] ?? '–' }}</td></tr>
                <tr><td class="py-1 text-muted">Alamat</td><td class="py-1">{{ $facility->address ?? '–' }}</td></tr>
                <tr><td class="py-1 text-muted">Kecamatan / kabupaten</td><td class="py-1">{{ collect([$profile['district'] ?? null, $profile['regency'] ?? null])->filter()->implode(', ') ?: '–' }}</td></tr>
                <tr><td class="py-1 text-muted">Kepala Puskesmas</td><td class="py-1">{{ $head?->name ?? '–' }}</td></tr>
                <tr><td class="py-1 text-muted">Luas wilayah</td><td class="py-1">{{ isset($profile['area_km2']) ? angka($profile['area_km2']).' km²' : '–' }}</td></tr>
                <tr><td class="py-1 text-muted">Sumber &amp; periode data</td><td class="py-1">{{ $profile['data_source'] ?? '–' }}{{ isset($profile['data_year']) ? ' · '.$profile['data_year'] : '' }}</td></tr>
                <tr><td class="py-1 text-muted">Jenis pelayanan</td><td class="py-1">{{ $serviceUnits->pluck('name')->implode(', ') }}</td></tr>
            </tbody>
        </table>
    </section>

    <section class="mb-6 break-inside-avoid">
        <h2 class="mb-2 border-b-2 border-line pb-1 text-sm font-extrabold text-primary-900">B. Wilayah kerja dan jejaring</h2>
        <table class="w-full border-collapse text-left text-xs">
            <thead><tr class="border-b border-line text-muted"><th class="py-1.5 pr-3">Desa/kelurahan</th><th class="py-1.5 pr-3 text-right">Penduduk</th><th class="py-1.5 pr-3 text-right">KK</th><th class="py-1.5 pr-3">Posyandu &amp; jejaring</th><th class="py-1.5">Sumber &amp; periode</th></tr></thead>
            <tbody>
                @foreach ($regions as $region)
                    <tr class="border-b border-line align-top">
                        <td class="py-1.5 pr-3 font-semibold">{{ $region->name }} <span class="font-mono font-normal text-muted">{{ $region->code }}</span></td>
                        <td class="py-1.5 pr-3 text-right">{{ $region->population !== null ? angka($region->population, 0) : '–' }}</td>
                        <td class="py-1.5 pr-3 text-right">{{ $region->households !== null ? angka($region->households, 0) : '–' }}</td>
                        <td class="py-1.5 pr-3">{{ $region->networkUnits->where('is_active', true)->map(fn ($u) => $u->name.($u->cadre_count !== null ? ' ('.$u->cadre_count.' kader)' : ''))->implode('; ') ?: '–' }}</td>
                        <td class="py-1.5">{{ $region->data_source ?? '–' }}{{ $region->data_year ? ' · '.$region->data_year : '' }}</td>
                    </tr>
                @endforeach
                <tr class="font-semibold"><td class="py-1.5 pr-3">Jumlah</td><td class="py-1.5 pr-3 text-right">{{ angka($regions->sum('population'), 0) }}</td><td class="py-1.5 pr-3 text-right">{{ angka($regions->sum('households'), 0) }}</td><td colspan="2"></td></tr>
            </tbody>
        </table>
    </section>

    <section class="break-inside-avoid">
        <h2 class="mb-2 border-b-2 border-line pb-1 text-sm font-extrabold text-primary-900">C. Tabel sasaran tahun {{ $table->year }}</h2>
        <table class="w-full border-collapse text-left text-xs">
            <thead>
                <tr class="border-b border-line text-muted">
                    <th class="py-1.5 pr-3">Desa/kelurahan</th>
                    @foreach ($table->groups as $group)<th class="py-1.5 pr-3 text-center">{{ $group['name'] }}</th>@endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($table->rows as $row)
                    <tr class="border-b border-line">
                        <td class="py-1.5 pr-3 font-semibold">{{ $row['region']->name }}</td>
                        @foreach ($table->groups as $group)
                            <td class="py-1.5 pr-3 text-center">{{ $row['cells'][$group['code']]['estimate']?->estimated_count ?? '–' }} <span class="text-muted">/ {{ $row['cells'][$group['code']]['registered'] }}</span></td>
                        @endforeach
                    </tr>
                @endforeach
                <tr class="font-semibold">
                    <td class="py-1.5 pr-3">Jumlah</td>
                    @foreach ($table->groups as $group)<td class="py-1.5 pr-3 text-center">{{ $table->totals[$group['code']]['estimate'] ?? '–' }} <span class="text-muted">/ {{ $table->totals[$group['code']]['registered'] }}</span></td>@endforeach
                </tr>
            </tbody>
        </table>
        <p class="mt-2 text-[11px] text-muted">Angka pertama = sasaran profil wilayah (perkiraan); angka kedua = orang aktif di register sasaran. Sumber: {{ $table->sources() ?: 'belum ada angka' }}.</p>
    </section>
</x-sim.print>
