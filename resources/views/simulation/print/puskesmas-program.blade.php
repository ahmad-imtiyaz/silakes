{{-- Profil program & kamus indikator (keluaran U-06 "Profil program dan kamus indikator"). --}}
<x-sim.print title="Profil Program & Kamus Indikator" :facility="$facility" wide footer="Program, indikator, dan penanggung jawab fiktif untuk latihan.">
    <div class="mb-6">
        <h1 class="font-display text-2xl font-extrabold text-primary-900">Profil Program &amp; Kamus Indikator</h1>
        <div class="mt-1 text-sm text-muted">{{ $program->code }} · {{ $program->name }} · {{ $program->is_active ? 'aktif' : 'tidak aktif' }}</div>
    </div>

    <section class="mb-6 break-inside-avoid">
        <h2 class="mb-2 border-b-2 border-line pb-1 text-sm font-extrabold text-primary-900">A. Profil program</h2>
        <table class="w-full text-left text-xs">
            <tbody>
                <tr><td class="w-48 py-1 align-top text-muted">Masalah prioritas</td><td class="py-1">{{ $program->priority_problem }}</td></tr>
                <tr><td class="py-1 text-muted">Klaster</td><td class="py-1">{{ $program->cluster ?? '–' }}</td></tr>
                <tr><td class="py-1 text-muted">Kelompok sasaran</td><td class="py-1">{{ $settings->targetGroupName($program->target_group) }}</td></tr>
                <tr><td class="py-1 text-muted">Wilayah</td><td class="py-1">{{ $program->regionIds() === [] ? 'Semua desa wilayah kerja' : collect($program->regionIds())->map(fn ($id) => $regions[$id] ?? '?')->implode(', ') }}</td></tr>
                <tr><td class="py-1 text-muted">Jenis kegiatan</td><td class="py-1">{{ collect($program->activity_kinds)->pluck('name')->implode(', ') }}</td></tr>
                <tr><td class="py-1 text-muted">Penanggung jawab</td><td class="py-1">{{ $program->pic?->name ?? '–' }}{{ $program->pic?->position ? ' ('.$program->pic->position.')' : '' }}</td></tr>
            </tbody>
        </table>
    </section>

    <section>
        <h2 class="mb-2 border-b-2 border-line pb-1 text-sm font-extrabold text-primary-900">B. Kamus indikator</h2>
        @forelse ($program->indicators as $indicator)
            <table class="mb-4 w-full break-inside-avoid border border-line text-left text-xs">
                <tbody>
                    <tr class="bg-surface"><td class="w-48 px-2 py-1.5 font-semibold">{{ $indicator->code }}</td><td class="px-2 py-1.5 font-semibold">{{ $indicator->name }}{{ $indicator->is_active ? '' : ' (tidak aktif)' }}</td></tr>
                    <tr><td class="px-2 py-1 text-muted">Definisi operasional</td><td class="px-2 py-1">{{ $indicator->definition ?? '–' }}</td></tr>
                    <tr><td class="px-2 py-1 text-muted">Pembilang</td><td class="px-2 py-1">{{ $indicator->numerator_definition }}</td></tr>
                    <tr><td class="px-2 py-1 text-muted">Penyebut</td><td class="px-2 py-1">{{ $indicator->denominator_definition }} ({{ $indicator->denominator_source->label() }})</td></tr>
                    <tr><td class="px-2 py-1 text-muted">Kegiatan yang dihitung</td><td class="px-2 py-1">{{ collect($indicator->counted_kinds)->map(fn ($code) => $program->activityKindName($code))->implode(', ') }}</td></tr>
                    <tr><td class="px-2 py-1 text-muted">Target &amp; periode</td><td class="px-2 py-1">{{ angka($indicator->target_percent) }}% · {{ $indicator->frequency === 'monthly' ? 'bulanan' : $indicator->frequency }}</td></tr>
                    <tr><td class="px-2 py-1 text-muted">Sumber verifikasi</td><td class="px-2 py-1">{{ $indicator->verification_source }}</td></tr>
                    <tr><td class="px-2 py-1 text-muted">Penanggung jawab</td><td class="px-2 py-1">{{ $indicator->pic?->name ?? $program->pic?->name ?? '–' }}</td></tr>
                </tbody>
            </table>
        @empty
            <p class="text-sm text-muted">Belum ada indikator.</p>
        @endforelse
        <p class="text-[11px] text-muted">Cakupan = orang sasaran berbeda yang dilayani ÷ penyebut × 100%. Desa dihitung dari domisili sasaran; gabungan = Σ pembilang ÷ Σ penyebut.</p>
    </section>
</x-sim.print>
