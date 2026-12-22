{{-- Ringkasan identitas pasien fiktif: nama, No. RM, umur, jenis kelamin. --}}
@props(['patient'])

<div {{ $attributes->class('flex min-w-0 items-center gap-3') }}>
    <span @class(['grid size-10 shrink-0 place-items-center rounded-full text-sm font-bold', 'bg-sky-bg text-sky' => $patient->sex === \App\Enums\Sex::Male, 'bg-primary-100 text-primary-700' => $patient->sex !== \App\Enums\Sex::Male]) aria-hidden="true">
        {{ \Illuminate\Support\Str::of($patient->name)->explode(' ')->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('') }}
    </span>
    <div class="min-w-0">
        <div class="truncate font-semibold text-ink">{{ $patient->name }}</div>
        <div class="text-xs text-muted"><span class="font-mono font-semibold text-primary-700">{{ $patient->rm_number }}</span> · {{ $patient->birth_date->age }} th · {{ $patient->sex->label() }}</div>
    </div>
</div>
