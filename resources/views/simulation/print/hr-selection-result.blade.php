{{-- Berita acara hasil seleksi (U-05A pengembangan: rekrutmen). --}}
<x-sim.print :title="'Berita Acara Hasil Seleksi '.$request->request_number" :facility="$facility" footer="Berita acara seleksi latihan; pelamar fiktif." wide>
    <div class="mb-6">
        <h1 class="font-display text-2xl font-extrabold text-primary-900">Berita Acara Hasil Seleksi</h1>
        <div class="mt-1 text-sm">Permintaan tenaga <span class="font-mono font-semibold">{{ $request->request_number }}</span> · {{ $request->position }} · {{ $request->serviceUnit->name }} · kebutuhan {{ $request->quantity }} orang</div>
        <div class="text-sm text-muted">Nilai akhir = tes × {{ angka($request->test_weight) }}% + wawancara × {{ angka($request->interview_weight) }}%; minimal {{ angka($request->pass_score) }}. Mulai kerja: {{ $request->start_work_on?->translatedFormat('d M Y') ?? '–' }}.</div>
    </div>

    <table class="mb-6 w-full text-left text-xs">
        <thead class="border-b-2 border-ink text-[11px] uppercase tracking-wide">
            <tr>
                <th class="py-1.5">Peringkat</th><th class="py-1.5">Pelamar</th><th class="py-1.5">Pendidikan · STR</th><th class="py-1.5">Seleksi administrasi</th>
                <th class="py-1.5 text-right">Tes</th><th class="py-1.5 text-right">Wawancara</th><th class="py-1.5 text-right">Nilai akhir</th><th class="py-1.5">Keputusan</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-line">
            @foreach ($applicants as $applicant)
                <tr>
                    <td class="py-1.5 text-center font-semibold">{{ $applicant->rank ?? '–' }}</td>
                    <td class="py-1.5"><span class="font-mono">{{ $applicant->applicant_code }}</span> {{ $applicant->name }}</td>
                    <td class="py-1.5">{{ $applicant->educationLabel() }} · {{ $applicant->str_profession ? 'STR '.mb_strtolower($applicant->str_profession) : 'tanpa STR' }}</td>
                    <td class="py-1.5">{{ $applicant->admin_status->label() }}@if ($unmet[$applicant->id] !== [])<div class="text-muted">tidak terpenuhi: {{ implode(', ', $unmet[$applicant->id]) }}</div>@endif @if ($applicant->admin_note)<div class="text-muted">alasan: {{ $applicant->admin_note }}</div>@endif</td>
                    <td class="py-1.5 text-right">{{ angka($applicant->test_score) }}</td>
                    <td class="py-1.5 text-right">{{ $applicant->interview_score !== null ? angka($applicant->interview_score) : '–' }}</td>
                    <td class="py-1.5 text-right font-semibold">{{ $applicant->final_score !== null ? angka($applicant->final_score, 2) : '–' }}</td>
                    <td class="py-1.5">{{ $applicant->decision?->label() ?? 'Tidak diterima' }}@if ($applicant->employee)<div class="text-muted">pegawai {{ $applicant->employee->employee_number }}</div>@endif</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if ($request->result_note)
        <p class="mb-6 text-sm">Catatan Pimpinan: {{ $request->result_note }}</p>
    @endif

    <div class="grid grid-cols-3 gap-8 pt-6 text-center text-sm">
        <div>
            <div class="text-xs text-muted">Bagian SDM</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">&nbsp;</div>
        </div>
        <div>
            <div class="text-xs text-muted">Pewawancara (Kepala Unit)</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $interviewers !== '' ? $interviewers : ' ' }}</div>
        </div>
        <div>
            <div class="text-xs text-muted">Disetujui (Pimpinan)</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $request->status === \App\Enums\StaffRequestStatus::Completed ? ($request->resultDecider?->name ?? ' ').' · '.$request->result_decided_at?->translatedFormat('d M Y') : 'Menunggu persetujuan' }}</div>
        </div>
    </div>
</x-sim.print>
