<div>
    <x-ui.page-header :title="$rubricId ? 'Ubah templat rubrik' : 'Templat rubrik baru'" :back="route('lecturer.rubrics.index')" back-label="Templat rubrik"
        description="Rubrik diinformasikan ke mahasiswa sebelum praktik (Panduan Bab 6.4). Nilai akhir dihitung otomatis: Σ (skor ÷ 4 × bobot)." />

    <form wire:submit="save" class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_280px]">
        <x-ui.card class="min-w-0">
            <div class="max-w-xl">
                <flux:input wire:model="name" label="Nama templat" placeholder="mis. Rubrik Prosedur Administrasi" required maxlength="120" />
            </div>
            <div class="mt-6">
                <x-rubric.criteria-editor :criteria="$criteria" :weight-total="$weightTotal" />
            </div>
        </x-ui.card>

        <aside class="space-y-4 lg:sticky lg:top-24 lg:self-start">
            <x-ui.card padding="p-5">
                <h2 class="font-bold text-ink">Periksa sebelum simpan</h2>
                <ul class="mt-3 space-y-2 text-sm text-ink-2">
                    <li class="flex items-center gap-2">
                        @if (trim($name) !== '')<flux:icon.check-circle variant="mini" class="text-success" />@else<flux:icon.minus-circle variant="mini" class="text-muted" />@endif
                        Nama templat diisi
                    </li>
                    <li class="flex items-center gap-2">
                        @if ($weightTotal === 100)<flux:icon.check-circle variant="mini" class="text-success" />@else<flux:icon.minus-circle variant="mini" class="text-muted" />@endif
                        <span>Total bobot 100% <span class="text-muted">(sekarang {{ $weightTotal }}%)</span></span>
                    </li>
                    <li class="flex items-center gap-2">
                        <flux:icon.information-circle variant="mini" class="text-primary-500" />
                        {{ count($criteria) }} dari maks. {{ \App\Grading\RubricValidator::MAX_CRITERIA }} kriteria
                    </li>
                </ul>
                <p class="mt-3 text-xs text-muted">Setiap kriteria wajib punya deskripsi untuk skor 1 sampai 4.</p>
                <flux:button type="submit" variant="primary" icon="check" class="mt-4 w-full">Simpan templat</flux:button>
            </x-ui.card>
            <div class="rounded-2xl bg-primary-50 p-4 text-sm text-primary-700">
                <strong>Contoh hitungan.</strong> Skor 3, 2, 4, 4 dengan bobot 30, 30, 20, 20 → 3/4×30 + 2/4×30 + 4/4×20 + 4/4×20 = <strong>77,5</strong>.
            </div>
        </aside>
    </form>
</div>
