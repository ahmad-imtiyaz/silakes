{{-- Uraian jabatan (keluaran U-05A "Uraian jabatan terverifikasi"). --}}
<x-sim.print :title="'Uraian Jabatan '.$job->job_number" :facility="$facility" footer="Uraian jabatan latihan fasilitas fiktif.">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-primary-900">Uraian Jabatan</h1>
            <div class="mt-1 text-lg font-semibold">{{ $job->position }}</div>
            <div class="font-mono text-sm text-muted">{{ $job->job_number }} · versi {{ $job->version }}</div>
        </div>
        <div class="text-right text-sm">
            <div class="text-xs text-muted">Status</div>
            <div class="font-semibold">{{ $job->status->label() }}{{ $state ? ' · '.$state->label() : '' }}</div>
        </div>
    </div>

    <dl class="mb-6 grid grid-cols-3 gap-4 rounded-xl bg-surface p-4 text-sm">
        <div><dt class="text-xs text-muted">Unit</dt><dd class="font-semibold">{{ $job->serviceUnit?->name ?? 'Seluruh rumah sakit' }}</dd></div>
        <div><dt class="text-xs text-muted">Tanggal berlaku</dt><dd class="font-semibold">{{ $job->effective_from->translatedFormat('d M Y') }}</dd></div>
        <div><dt class="text-xs text-muted">Disetujui</dt><dd class="font-semibold">{{ $job->status === \App\Enums\JobDescriptionStatus::Approved ? $job->decided_at?->translatedFormat('d M Y') ?? '–' : 'Belum' }}</dd></div>
    </dl>

    <section class="mb-5">
        <h2 class="mb-1 text-sm font-extrabold text-primary-900">1. Tujuan jabatan</h2>
        <p class="text-sm">{{ $job->purpose }}</p>
    </section>
    @foreach (\App\Models\Simulation\SimJobDescription::SECTIONS as $key => $label)
        <section class="mb-5 break-inside-avoid">
            <h2 class="mb-1 text-sm font-extrabold text-primary-900">{{ $loop->iteration + 1 }}. {{ $label }}</h2>
            <ol class="list-decimal space-y-0.5 pl-5 text-sm">
                @foreach ((array) $job->{$key} as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ol>
        </section>
    @endforeach

    @if ($job->decision_note)
        <p class="mb-6 text-sm">Catatan {{ $job->status === \App\Enums\JobDescriptionStatus::Approved ? 'persetujuan' : 'penolakan' }}: {{ $job->decision_note }}</p>
    @endif

    <div class="grid grid-cols-2 gap-8 pt-6 text-center text-sm">
        <div>
            <div class="text-xs text-muted">Disusun{{ $preparerRole ? ' ('.$preparerRole.')' : ' (Bagian SDM)' }}</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $job->preparer?->name ?? 'Paket data' }}</div>
        </div>
        <div>
            <div class="text-xs text-muted">Disetujui (Pimpinan)</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $job->status === \App\Enums\JobDescriptionStatus::Approved ? ($job->decider?->name ?? 'Paket data').' · '.($job->decided_at?->translatedFormat('d M Y') ?? '') : ' ' }}</div>
        </div>
    </div>
</x-sim.print>
