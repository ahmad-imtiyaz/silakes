{{-- Daftar pegawai per unit (keluaran U-05A "Daftar pegawai per unit"). --}}
<x-sim.print title="Daftar Pegawai per Unit" :facility="$facility" wide footer="Pegawai fiktif fasilitas latihan; bukan data kepegawaian sungguhan.">
    <div class="mb-6">
        <h1 class="font-display text-2xl font-extrabold text-primary-900">Daftar Pegawai per Unit</h1>
        <div class="mt-1 text-sm text-muted">{{ $unit?->name ?? 'Semua unit' }} · {{ match ($status) { 'aktif' => 'pegawai aktif', 'nonaktif' => 'pegawai tidak aktif', default => 'semua status' } }} · per {{ now()->translatedFormat('d M Y') }}</div>
    </div>

    @forelse ($groups as $members)
        @php($first = $members->first())
        <section class="mb-6 break-inside-avoid">
            <h2 class="mb-2 flex items-baseline justify-between border-b-2 border-line pb-1 text-sm font-extrabold text-primary-900">
                <span>{{ $first->serviceUnit?->name ?? 'Tanpa unit' }} <span class="font-mono text-xs font-semibold text-muted">{{ $first->serviceUnit?->code }}</span></span>
                <span class="text-xs font-semibold text-muted">{{ $members->where('is_active', true)->count() }} aktif · {{ $members->count() }} pegawai</span>
            </h2>
            <table class="w-full border-collapse text-left text-xs">
                <thead>
                    <tr class="border-b border-line text-muted">
                        <th class="py-1.5 pr-3">No.</th><th class="py-1.5 pr-3">Nomor pegawai</th><th class="py-1.5 pr-3">Nama</th><th class="py-1.5 pr-3">Profesi</th><th class="py-1.5 pr-3">Jabatan</th>
                        <th class="py-1.5 pr-3">Pusat biaya</th><th class="py-1.5 pr-3">Hubungan kerja</th><th class="py-1.5 pr-3">Mulai kerja</th><th class="py-1.5">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($members as $employee)
                        <tr class="border-b border-line">
                            <td class="py-1.5 pr-3">{{ $loop->iteration }}</td>
                            <td class="py-1.5 pr-3 font-mono">{{ $employee->employee_number }}</td>
                            <td class="py-1.5 pr-3 font-semibold">{{ $employee->name }}</td>
                            <td class="py-1.5 pr-3">{{ $employee->profession }}</td>
                            <td class="py-1.5 pr-3">{{ $employee->position ?? '–' }}</td>
                            <td class="py-1.5 pr-3">{{ $employee->costCenter?->label() ?? '–' }}</td>
                            <td class="py-1.5 pr-3">{{ $employee->employment_type->label() }}</td>
                            <td class="whitespace-nowrap py-1.5 pr-3">{{ $employee->started_on?->translatedFormat('d M Y') ?? '–' }}</td>
                            <td class="py-1.5">{{ $employee->is_active ? 'Aktif' : 'Tidak aktif' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @empty
        <p class="text-sm text-muted">Tidak ada pegawai sesuai saringan.</p>
    @endforelse
</x-sim.print>
