{{-- Permintaan tenaga (U-05A pengembangan: rekrutmen). --}}
@php($req = (array) $request->requirements)
<x-sim.print :title="'Permintaan Tenaga '.$request->request_number" :facility="$facility" footer="Permintaan tenaga latihan fasilitas fiktif.">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-primary-900">Permintaan Tenaga</h1>
            <div class="mt-1 text-lg font-semibold">{{ $request->position }}</div>
            <div class="font-mono text-sm text-muted">{{ $request->request_number }}</div>
        </div>
        <div class="text-right text-sm">
            <div class="text-xs text-muted">Status</div>
            <div class="font-semibold">{{ $request->status->label() }}</div>
        </div>
    </div>

    <dl class="mb-6 grid grid-cols-3 gap-4 rounded-xl bg-surface p-4 text-sm">
        <div><dt class="text-xs text-muted">Unit</dt><dd class="font-semibold">{{ $request->serviceUnit->name }}</dd></div>
        <div><dt class="text-xs text-muted">Profesi</dt><dd class="font-semibold">{{ $request->profession }}</dd></div>
        <div><dt class="text-xs text-muted">Jumlah</dt><dd class="font-semibold">{{ $request->quantity }} orang</dd></div>
        <div><dt class="text-xs text-muted">Asal kebutuhan</dt><dd class="font-semibold">{{ $request->workloadAnalysis ? 'Lembar ABK '.$request->workloadAnalysis->analysis_number : 'Manual' }}</dd></div>
        <div><dt class="text-xs text-muted">Uraian jabatan</dt><dd class="font-semibold">{{ $request->jobDescription?->job_number ?? '–' }}</dd></div>
        <div><dt class="text-xs text-muted">Diajukan</dt><dd class="font-semibold">{{ $request->submitted_at?->translatedFormat('d M Y') ?? 'Belum' }}</dd></div>
    </dl>

    <section class="mb-5">
        <h2 class="mb-1 text-sm font-extrabold text-primary-900">1. Alasan</h2>
        <p class="text-sm">{{ $request->reason }}</p>
    </section>
    <section class="mb-5">
        <h2 class="mb-1 text-sm font-extrabold text-primary-900">2. Syarat administrasi</h2>
        <table class="w-full text-left text-sm">
            <tbody class="divide-y divide-line">
                <tr><td class="w-1/3 py-1.5 text-muted">Pendidikan minimal</td><td class="py-1.5">{{ \App\Enums\EducationLevel::tryFrom((string) ($req['education_level'] ?? ''))?->label() ?? '–' }}</td></tr>
                <tr><td class="py-1.5 text-muted">Bidang pendidikan</td><td class="py-1.5">{{ ($req['education_fields'] ?? []) === [] ? 'Bidang apa saja' : implode(' atau ', $req['education_fields']) }}</td></tr>
                <tr><td class="py-1.5 text-muted">STR {{ mb_strtolower($request->profession) }}</td><td class="py-1.5">{{ ($req['str_required'] ?? false) ? 'Wajib' : 'Tidak disyaratkan' }}</td></tr>
                <tr><td class="py-1.5 text-muted">Pengalaman minimal</td><td class="py-1.5">{{ (int) ($req['min_experience_years'] ?? 0) }} tahun</td></tr>
            </tbody>
        </table>
    </section>
    <section class="mb-5">
        <h2 class="mb-1 text-sm font-extrabold text-primary-900">3. Bobot seleksi</h2>
        <p class="text-sm">Tes tertulis {{ angka($request->test_weight) }}% + wawancara {{ angka($request->interview_weight) }}%; nilai akhir minimal {{ angka($request->pass_score) }}.</p>
    </section>
    @if ($request->decision_note)
        <p class="mb-6 text-sm">Catatan Pimpinan: {{ $request->decision_note }}</p>
    @endif

    <div class="grid grid-cols-2 gap-8 pt-6 text-center text-sm">
        <div>
            <div class="text-xs text-muted">Diajukan{{ $preparerRole ? ' ('.$preparerRole.')' : ' (Bagian SDM)' }}</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $request->preparer?->name ?? ' ' }}</div>
        </div>
        <div>
            <div class="text-xs text-muted">{{ $request->status === \App\Enums\StaffRequestStatus::Rejected ? 'Ditolak' : 'Disetujui' }} (Pimpinan)</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $request->decided_at && $request->status !== \App\Enums\StaffRequestStatus::Cancelled ? ($request->decider?->name ?? ' ').' · '.$request->decided_at->translatedFormat('d M Y') : ' ' }}</div>
        </div>
    </div>
</x-sim.print>
