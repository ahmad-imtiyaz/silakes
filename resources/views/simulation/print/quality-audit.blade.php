{{-- Laporan audit mutu internal + temuan + tindakan korektif (rancangan 21). --}}
<x-sim.print :title="'Laporan Audit '.$audit->audit_number" :facility="$facility" wide footer="Laporan audit latihan; data mutu fiktif.">
    <h1 class="font-display text-2xl font-extrabold text-primary-900">Laporan Audit Mutu Internal {{ $audit->audit_number }}</h1>
    <p class="mb-4 text-sm text-muted">{{ $audit->title }} · {{ $audit->unit->name }} · {{ $audit->scheduled_on->translatedFormat('d M Y') }} · {{ $audit->status->label() }}</p>

    <table class="mb-4 w-full text-sm">
        <tr><td class="w-44 py-0.5 text-muted">Ruang lingkup</td><td>{{ $audit->scope }}</td></tr>
        <tr><td class="py-0.5 text-muted">Cara memilih sampel</td><td>{{ $audit->sample_note ?: '–' }}</td></tr>
        <tr><td class="py-0.5 text-muted">Kepatuhan</td><td><strong>{{ $compliance['percent'] !== null ? angka($compliance['percent'], 2).'%' : '–' }}</strong> ({{ $compliance['conforming'] }} sesuai, {{ $compliance['nonconforming'] }} tidak sesuai, {{ $compliance['not_applicable'] }} tidak berlaku; {{ $compliance['filled'] }}/{{ $compliance['expected'] }} terisi)</td></tr>
        @if ($audit->conclusion)
            <tr><td class="py-0.5 text-muted">Kesimpulan</td><td>{{ $audit->conclusion }}</td></tr>
        @endif
    </table>

    <h2 class="mb-2 text-base font-bold text-primary-800">Daftar periksa</h2>
    <table class="mb-2 w-full border-collapse text-xs">
        <thead><tr class="border-b-2 border-ink"><th class="py-1 pr-2 text-left">Kriteria</th>@foreach ($audit->samples as $s)<th class="px-1 text-center">S{{ $s->position }}</th>@endforeach<th class="text-right">%</th></tr></thead>
        <tbody>
            @foreach ($audit->criteria as $c)
                @php($cc = $audit->compliance($c->id))
                <tr class="border-b border-line">
                    <td class="py-1 pr-2">{{ $c->position }}. {{ $c->criterion }}</td>
                    @foreach ($audit->samples as $s)
                        @php($r = $results[$c->id.'-'.$s->id] ?? null)
                        <td class="px-1 text-center font-bold">{{ match ($r?->result) { \App\Enums\AuditResult::Conforming => '✓', \App\Enums\AuditResult::Nonconforming => '✗', \App\Enums\AuditResult::NotApplicable => 'TB', default => '' } }}</td>
                    @endforeach
                    <td class="text-right">{{ $cc['percent'] !== null ? angka($cc['percent'], 2) : '–' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <p class="mb-4 text-xs text-muted">@foreach ($audit->samples as $s)<span class="mr-3">S{{ $s->position }}: {{ $s->label }}</span>@endforeach</p>

    <h2 class="mb-2 text-base font-bold text-primary-800">Temuan & tindakan korektif</h2>
    <table class="w-full border-collapse text-xs">
        <thead><tr class="border-b-2 border-ink text-left"><th class="py-1 pr-2">No.</th><th class="pr-2">Kategori</th><th class="pr-2">Temuan</th><th class="pr-2">Rekomendasi</th><th>Tindakan (PJ · tenggat · status)</th></tr></thead>
        <tbody>
            @forelse ($audit->findings as $f)
                <tr class="border-b border-line align-top">
                    <td class="py-1 pr-2 font-mono">{{ $f->finding_number }}</td>
                    <td class="pr-2">{{ $f->category->label() }}</td>
                    <td class="pr-2">{{ $f->description }}</td>
                    <td class="pr-2">{{ $f->recommendation ?: '–' }}</td>
                    <td>
                        @forelse ($actionsByFinding[$f->id] ?? [] as $a)
                            <div>{{ $a->action_number }} {{ $a->title }} · {{ $a->pic?->name }} · {{ $a->due_on->translatedFormat('d M Y') }} · {{ $a->status->label() }}</div>
                        @empty
                            <span class="text-muted">Belum ada</span>
                        @endforelse
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-2 text-muted">Tidak ada temuan.</td></tr>
            @endforelse
        </tbody>
    </table>
</x-sim.print>
