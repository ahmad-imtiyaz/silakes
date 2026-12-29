{{-- Sertifikat pelatihan, satu halaman per peserta lulus. Bertulisan SIMULASI agar tidak dipakai sebagai sertifikat sungguhan. --}}
<x-sim.print :title="'Sertifikat '.$training->training_number" :facility="$facility" footer="Sertifikat latihan, tidak berlaku sebagai sertifikat kompetensi." wide>
    @foreach ($participants as $participant)
        <section class="relative overflow-hidden rounded-2xl border-4 border-double border-primary-300 px-10 py-12 text-center" @if (! $loop->last) style="break-after: page; margin-bottom: 2rem" @endif>
            <div class="pointer-events-none absolute inset-0 grid place-items-center" aria-hidden="true">
                <span class="-rotate-12 font-display text-8xl font-extrabold tracking-widest text-primary-100">SIMULASI</span>
            </div>
            <div class="relative">
                <div class="text-xs font-bold uppercase tracking-[0.3em] text-primary-700">Sertifikat</div>
                <div class="mt-1 font-mono text-sm text-muted">{{ $participant->certificate->number }}</div>
                <p class="mt-8 text-sm">Diberikan kepada</p>
                <div class="mt-2 font-display text-3xl font-extrabold text-primary-900">{{ $participant->employee->name }}</div>
                <div class="text-sm text-muted">{{ $participant->employee->employee_number }} · {{ $participant->employee->position }} · {{ $participant->employee->serviceUnit?->name }}</div>
                <p class="mt-8 text-sm">telah mengikuti dan dinyatakan <strong>lulus</strong></p>
                <div class="mt-2 text-xl font-bold text-ink">{{ $training->title }}</div>
                <div class="text-sm text-muted">{{ $training->organizer }} · {{ $training->starts_on->translatedFormat('d M Y') }}@if (! $training->starts_on->isSameDay($training->ends_on)) – {{ $training->ends_on->translatedFormat('d M Y') }}@endif · {{ angka($training->hours, 1) }} JPL</div>
                <p class="mt-6 text-sm">{{ $participant->certificate->name }} berlaku sampai <strong>{{ $participant->certificate->expires_on?->translatedFormat('d M Y') ?? 'seterusnya' }}</strong></p>
                <div class="mx-auto mt-12 w-64 border-t border-line pt-1 text-sm font-semibold">Penyelenggara</div>
            </div>
        </section>
    @endforeach
</x-sim.print>
