<div>
    @include('livewire.public._page-hero', [
        'eyebrow' => 'UNIT PRAKTIK',
        'title' => 'Enam unit praktik laboratorium',
        'lead' => 'Pembagian unit mengikuti standar minimal laboratorium Prodi. Tiap unit punya fokus kompetensi, mata kuliah pendukung, dan alat sendiri.',
    ])

    <section class="mx-auto max-w-6xl px-5 pt-10 pb-20">
        <div data-reveal="fade" class="mb-6 flex flex-wrap gap-2 text-xs text-ink-2">
            <span class="font-semibold text-muted">Keterangan status:</span>
            <x-ui.chip tone="success" dot>Siap dipakai</x-ui.chip>
            <x-ui.chip tone="info" dot>Sebagian siap</x-ui.chip>
            <x-ui.chip tone="gray" dot>Tahap berikutnya</x-ui.chip>
            <x-ui.chip tone="warning" dot>Ditunda</x-ui.chip>
        </div>
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3" data-reveal-stagger="100">
            @foreach ($units as $unit)
                <div data-reveal class="flex">
                    @include('livewire.public._unit-card', ['unit' => $unit])
                </div>
            @endforeach
        </div>
    </section>
</div>
