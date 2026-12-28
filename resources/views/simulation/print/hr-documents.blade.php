{{-- Register dokumen pegawai & daftar pengingat (keluaran U-05A "Register dokumen dan pengingat"). --}}
<x-sim.print :title="$title.' Dokumen Pegawai'" :facility="$facility" wide footer="Dokumen pegawai fiktif; nomor dokumen bukan nomor izin sungguhan.">
    <div class="mb-6">
        <h1 class="font-display text-2xl font-extrabold text-primary-900">{{ $filter === 'semua' ? 'Register Dokumen Pegawai' : $title.' – Dokumen Pegawai' }}</h1>
        <div class="mt-1 text-sm text-muted">{{ $unit?->name ?? 'Semua unit' }}{{ $type ? ' · '.$type->label() : '' }} · pengingat {{ $settings->reminderDays }} hari · per {{ now()->translatedFormat('d M Y') }}</div>
    </div>

    @if ($missing !== null)
        <table class="w-full border-collapse text-left text-xs">
            <thead>
                <tr class="border-b-2 border-line text-muted"><th class="py-1.5 pr-3">No.</th><th class="py-1.5 pr-3">Pegawai</th><th class="py-1.5 pr-3">Profesi</th><th class="py-1.5 pr-3">Hubungan kerja</th><th class="py-1.5 pr-3">Unit</th><th class="py-1.5">Dokumen wajib belum ada</th></tr>
            </thead>
            <tbody>
                @forelse ($missing as $row)
                    <tr class="border-b border-line">
                        <td class="py-1.5 pr-3">{{ $loop->iteration }}</td>
                        <td class="py-1.5 pr-3"><span class="font-mono">{{ $row['employee']->employee_number }}</span> {{ $row['employee']->name }}</td>
                        <td class="py-1.5 pr-3">{{ $row['employee']->profession }}</td>
                        <td class="py-1.5 pr-3">{{ $row['employee']->employment_type->label() }}</td>
                        <td class="py-1.5 pr-3">{{ $row['employee']->serviceUnit?->name ?? '–' }}</td>
                        <td class="py-1.5 font-semibold">{{ collect($row['missing'])->map(fn ($t) => $t->label())->join(', ') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-2 text-muted">Semua dokumen wajib sudah tercatat.</td></tr>
                @endforelse
            </tbody>
        </table>
    @else
        <table class="w-full border-collapse text-left text-xs">
            <thead>
                <tr class="border-b-2 border-line text-muted">
                    <th class="py-1.5 pr-3">No.</th><th class="py-1.5 pr-3">Pegawai</th><th class="py-1.5 pr-3">Unit</th><th class="py-1.5 pr-3">Dokumen</th><th class="py-1.5 pr-3">Nomor</th>
                    <th class="py-1.5 pr-3">Terbit</th><th class="py-1.5 pr-3">Tanggal akhir</th><th class="py-1.5 pr-3">Verifikasi</th><th class="py-1.5">Keadaan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($result['documents'] as $document)
                    <tr class="border-b border-line">
                        <td class="py-1.5 pr-3">{{ $loop->iteration }}</td>
                        <td class="py-1.5 pr-3"><span class="font-mono">{{ $document->employee->employee_number }}</span> {{ $document->employee->name }}</td>
                        <td class="py-1.5 pr-3">{{ $document->employee->serviceUnit?->name ?? '–' }}</td>
                        <td class="py-1.5 pr-3">{{ $document->name }}</td>
                        <td class="py-1.5 pr-3 font-mono">{{ $document->number }}</td>
                        <td class="whitespace-nowrap py-1.5 pr-3">{{ $document->issued_on->translatedFormat('d M Y') }}</td>
                        <td class="whitespace-nowrap py-1.5 pr-3">{{ $document->expires_on?->translatedFormat('d M Y') ?? '–' }}</td>
                        <td class="py-1.5 pr-3">{{ $document->verification_status->label() }}</td>
                        <td class="py-1.5 font-semibold">{{ $result['states'][$document->id]->label() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="py-2 text-muted">Tidak ada dokumen sesuai saringan.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif
</x-sim.print>
