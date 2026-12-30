{{-- Ajakan mengisi survei kepuasan lab di beranda mahasiswa/dosen (Bab 9.1 indikator 6). Tidak tampil bila tidak ada survei yang menunggu. --}}
@props(['role'])
@php
    $appRole = \App\Enums\AppRole::from($role);
    $pending = auth()->check() ? \App\Lab\Quality\OpenLabSurveys::pending(auth()->user(), $appRole) : 0;
    $route = $appRole === \App\Enums\AppRole::Dosen ? 'lecturer.surveys' : 'student.surveys';
@endphp
@if ($pending > 0)
    <div {{ $attributes->class('card mb-8 flex flex-col items-start gap-4 border-primary-200 bg-primary-50/60 p-5 sm:flex-row sm:items-center sm:justify-between') }}>
        <div class="flex items-center gap-3">
            <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-white text-primary-700"><flux:icon.chat-bubble-left-right /></span>
            <div>
                <div class="font-bold text-ink">{{ $pending }} survei layanan lab menunggu Anda</div>
                <div class="text-sm text-ink-2">Hanya ±3 menit dan anonim. Masukan Anda dipakai untuk memperbaiki laboratorium.</div>
            </div>
        </div>
        <flux:button variant="primary" :href="route($route)" wire:navigate icon:trailing="arrow-right">Isi survei</flux:button>
    </div>
@endif
