{{-- RUK atau RPK satu program satu tahun (keluaran U-06 "RUK, RPK, dan kalender kegiatan"). --}}
@php($isRpk = $plan->type === \App\Enums\ActivityPlanType::Rpk)
<x-sim.print :title="$plan->plan_number" :facility="$facility" wide footer="Rencana kegiatan fiktif untuk latihan, bukan dokumen perencanaan resmi.">
    <div class="mb-4">
        <h1 class="font-display text-2xl font-extrabold text-primary-900">{{ $plan->type->label() }}</h1>
        <div class="mt-1 text-sm text-muted">{{ $plan->plan_number }} · {{ $plan->program->code }} {{ $plan->program->name }} · tahun {{ $plan->year }} · {{ $plan->status->label() }}</div>
        @if ($isRpk && $plan->sourcePlan)<div class="text-xs text-muted">Disusun dari {{ $plan->sourcePlan->plan_number }}</div>@endif
    </div>
    <table class="w-full border-collapse text-left text-xs">
        <thead><tr class="border-b border-line text-muted"><th class="py-1.5 pr-2">No.</th><th class="py-1.5 pr-2">Kegiatan</th><th class="py-1.5 pr-2">Tujuan</th><th class="py-1.5 pr-2">Target</th><th class="py-1.5 pr-2">Lokasi</th><th class="py-1.5 pr-2">{{ $isRpk ? 'Tanggal' : 'Bulan' }}</th><th class="py-1.5 pr-2">Pelaksana</th><th class="py-1.5 pr-2 text-right">Biaya</th>@if ($isRpk)<th class="py-1.5">Realisasi</th>@endif</tr></thead>
        <tbody>
            @forelse ($lines as $line)
                <tr class="border-b border-line align-top">
                    <td class="py-1.5 pr-2">{{ $loop->iteration }}</td>
                    <td class="py-1.5 pr-2">{{ $line->name }}<div class="text-muted">{{ $plan->program->activityKindName($line->activity_kind) }}{{ $isRpk ? ($line->rukLine ? '' : ' · di luar RUK: '.$line->notes) : '' }}</div></td>
                    <td class="py-1.5 pr-2">{{ $line->objective ?? '–' }}</td>
                    <td class="whitespace-nowrap py-1.5 pr-2">{{ angka($line->target_value) }} {{ $line->target_unit }}</td>
                    <td class="py-1.5 pr-2">{{ $line->networkUnit?->name ?? $line->location ?? '–' }}{{ $line->region ? ', '.$line->region->name : '' }}</td>
                    <td class="whitespace-nowrap py-1.5 pr-2">{{ $isRpk ? ($line->planned_on?->translatedFormat('d M Y') ?? '–') : collect($line->planned_months ?? [])->map(fn ($m) => \Carbon\Carbon::create(null, (int) $m, 1)->translatedFormat('M'))->implode(', ') }}</td>
                    <td class="py-1.5 pr-2">{{ $line->executor?->name ?? '–' }}</td>
                    <td class="whitespace-nowrap py-1.5 pr-2 text-right">{{ rupiah((float) $line->cost_estimate) }}</td>
                    @if ($isRpk)<td class="py-1.5">{{ $realized->get($line->id)?->activity_number ?? '–' }}</td>@endif
                </tr>
            @empty
                <tr><td colspan="9" class="py-3 text-muted">Belum ada baris kegiatan.</td></tr>
            @endforelse
            <tr class="font-semibold"><td colspan="7" class="py-1.5 pr-2">Jumlah</td><td class="py-1.5 pr-2 text-right">{{ rupiah((float) $lines->sum('cost_estimate')) }}</td>@if ($isRpk)<td>{{ $realized->count() }} terlaksana</td>@endif</tr>
        </tbody>
    </table>
    @if ($plan->notes)<p class="mt-3 text-xs"><span class="text-muted">Catatan:</span> {{ $plan->notes }}</p>@endif

    <div class="mt-10 grid grid-cols-2 gap-8 text-center text-xs">
        <div>
            <div class="text-muted">Disusun oleh</div>
            <div class="mt-14 font-semibold">{{ $plan->preparer?->name ?? '(.................................)' }}</div>
            <div class="text-muted">Penanggung Jawab Program (peran simulasi)</div>
        </div>
        <div>
            <div class="text-muted">{{ $plan->status === \App\Enums\ActivityPlanStatus::Approved ? 'Disetujui '.$plan->decided_at?->translatedFormat('d M Y') : 'Menyetujui' }}</div>
            <div class="mt-14 font-semibold">{{ $plan->status === \App\Enums\ActivityPlanStatus::Approved ? ($plan->decider?->name ?? '–') : '(.................................)' }}</div>
            <div class="text-muted">Kepala Puskesmas (peran simulasi)</div>
        </div>
    </div>
</x-sim.print>
