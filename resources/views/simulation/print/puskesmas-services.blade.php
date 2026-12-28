{{-- Register kunjungan & rujukan (keluaran U-06 "Register kunjungan dan rujukan"). --}}
<x-sim.print :title="$referralsOnly ? 'Register Rujukan Keluar' : 'Register Kunjungan & Rujukan'" :facility="$facility" wide footer="Kunjungan dan pasien fiktif; bukan data pelayanan sungguhan.">
    <div class="mb-6">
        <h1 class="font-display text-2xl font-extrabold text-primary-900">{{ $referralsOnly ? 'Register Rujukan Keluar' : 'Register Kunjungan & Rujukan' }}</h1>
        <div class="mt-1 text-sm text-muted">{{ $period[0]->translatedFormat('d M Y') }} – {{ $period[1]->translatedFormat('d M Y') }} · {{ $unit?->name ?? 'semua poli' }} · {{ $examiner?->name ?? 'semua petugas' }}</div>
    </div>

    @unless ($referralsOnly)
        <section class="mb-6">
            <h2 class="mb-2 border-b-2 border-line pb-1 text-sm font-extrabold text-primary-900">Register kunjungan ({{ $visits->count() }})</h2>
            <table class="w-full border-collapse text-left text-xs">
                <thead><tr class="border-b border-line text-muted"><th class="py-1.5 pr-2">No.</th><th class="py-1.5 pr-2">Tanggal</th><th class="py-1.5 pr-2">No. kunjungan</th><th class="py-1.5 pr-2">Pasien</th><th class="py-1.5 pr-2">Jenis pelayanan</th><th class="py-1.5 pr-2">Petugas</th><th class="py-1.5 pr-2">Penjamin</th><th class="py-1.5 pr-2">Status</th><th class="py-1.5">Program</th></tr></thead>
                <tbody>
                    @forelse ($visits as $visit)
                        <tr class="border-b border-line align-top">
                            <td class="py-1.5 pr-2">{{ $loop->iteration }}</td>
                            <td class="whitespace-nowrap py-1.5 pr-2">{{ $visit->registered_at->translatedFormat('d M Y H:i') }}</td>
                            <td class="py-1.5 pr-2 font-mono">{{ $visit->visit_number }}</td>
                            <td class="py-1.5 pr-2"><span class="font-semibold">{{ $visit->patient->name }}</span><div class="font-mono text-muted">{{ $visit->patient->rm_number }}</div></td>
                            <td class="py-1.5 pr-2">{{ $visit->serviceUnit->name }}</td>
                            <td class="py-1.5 pr-2">{{ $visit->doctor?->name ?? '–' }}</td>
                            <td class="py-1.5 pr-2">{{ $visit->payer?->name ?? '–' }}</td>
                            <td class="py-1.5 pr-2">{{ $visit->status->label() }}{{ $visit->referrals->isNotEmpty() ? ' · dirujuk' : '' }}</td>
                            <td class="py-1.5">{{ $targets->get($visit->sim_patient_id, collect())->pluck('target_number')->implode(', ') ?: '–' }}{{ $recorded->has($visit->id) ? ' · dicatat '.$recorded->get($visit->id)->map(fn ($r) => $r->activity->activity_number)->implode(', ') : '' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="py-3 text-muted">Tidak ada kunjungan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    @endunless

    <section class="break-inside-avoid">
        <h2 class="mb-2 border-b-2 border-line pb-1 text-sm font-extrabold text-primary-900">Rujukan keluar ({{ $referrals->count() }})</h2>
        <table class="w-full border-collapse text-left text-xs">
            <thead><tr class="border-b border-line text-muted"><th class="py-1.5 pr-2">No.</th><th class="py-1.5 pr-2">Waktu</th><th class="py-1.5 pr-2">No. kunjungan</th><th class="py-1.5 pr-2">Pasien</th><th class="py-1.5 pr-2">Poli</th><th class="py-1.5 pr-2">Petugas</th><th class="py-1.5 pr-2">Tujuan</th><th class="py-1.5">Alasan</th></tr></thead>
            <tbody>
                @forelse ($referrals as $referral)
                    <tr class="border-b border-line align-top">
                        <td class="py-1.5 pr-2">{{ $loop->iteration }}</td>
                        <td class="whitespace-nowrap py-1.5 pr-2">{{ $referral->referred_at->translatedFormat('d M Y H:i') }}</td>
                        <td class="py-1.5 pr-2 font-mono">{{ $referral->visit->visit_number }}</td>
                        <td class="py-1.5 pr-2">{{ $referral->visit->patient->name }} <span class="font-mono text-muted">{{ $referral->visit->patient->rm_number }}</span></td>
                        <td class="py-1.5 pr-2">{{ $referral->visit->serviceUnit->name }}</td>
                        <td class="py-1.5 pr-2">{{ $referral->visit->doctor?->name ?? '–' }}</td>
                        <td class="py-1.5 pr-2 font-semibold">{{ $referral->destination }}</td>
                        <td class="py-1.5">{{ $referral->reason ?? '–' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="py-3 text-muted">Tidak ada rujukan keluar.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
</x-sim.print>
