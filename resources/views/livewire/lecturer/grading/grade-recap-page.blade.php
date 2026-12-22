@php($session = $recap->session)
@php($n = fn ($v) => \App\Grading\GradeRecap::number($v))
<div>
    <x-ui.page-header :title="'Rekap nilai · Kelas '.$session->practicumClass->name" :back="route('lecturer.grading.index', ['sesi' => $session->id])" back-label="Daftar penilaian"
        :description="$session->practicumClass->course->code.' '.$session->practicumClass->course->name.' · '.$session->scenario->title.' · '.$session->starts_at->translatedFormat('d M Y')">
        <x-slot:actions>
            <flux:button icon="printer" :href="route('lecturer.grading.print', $session)" target="_blank">Cetak / PDF</flux:button>
            <flux:dropdown>
                <flux:button variant="primary" icon="arrow-down-tray" icon:trailing="chevron-down">Unduh</flux:button>
                <flux:menu>
                    <flux:menu.item icon="table-cells" :href="route('lecturer.grading.export', [$session, 'xlsx'])">Excel (.xlsx)</flux:menu.item>
                    <flux:menu.item icon="document-text" :href="route('lecturer.grading.export', [$session, 'csv'])">CSV</flux:menu.item>
                </flux:menu>
            </flux:dropdown>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Sudah dinilai" :value="$recap->stats['graded'].' / '.$recap->stats['students']" icon="check-badge" tone="success" :hint="$recap->stats['pending'] > 0 ? $recap->stats['pending'].' mahasiswa belum punya nilai' : 'Semua mahasiswa sudah dinilai'" />
        <x-ui.stat label="Rata-rata" :value="$n($recap->stats['average'])" icon="chart-bar" />
        <x-ui.stat label="Tertinggi" :value="$n($recap->stats['max'])" icon="arrow-trending-up" tone="teal" />
        <x-ui.stat label="Terendah" :value="$n($recap->stats['min'])" icon="arrow-trending-down" tone="warning" />
    </div>

    <x-ui.card padding="p-0" class="overflow-hidden">
        @if ($recap->rows === [])
            <x-ui.empty-state image="kosong-nilai" title="Kelas ini belum punya mahasiswa" description="Tambahkan mahasiswa ke kelas praktikum agar rekap nilai bisa dibuat." />
        @else
            <div class="overflow-x-auto">@include('grading._recap-table', ['recap' => $recap])</div>
        @endif
    </x-ui.card>

    @if ($recap->criteria->isNotEmpty())
        <x-ui.card class="mt-5">
            <h2 class="text-sm font-bold uppercase tracking-wide text-primary-700">Keterangan kriteria</h2>
            <ul class="mt-2 grid gap-x-6 gap-y-1 text-sm text-ink-2 sm:grid-cols-2">
                @foreach ($recap->criteria as $criterion)
                    <li><strong>K{{ $loop->iteration }}</strong> {{ $criterion->name }} ({{ $n((float) $criterion->weight) }}%)</li>
                @endforeach
            </ul>
            <p class="mt-3 text-xs text-muted">Nilai akhir = jumlah (skor ÷ skor maksimal × bobot). Bila dosen menyesuaikan nilai seorang anggota, kolom Akhir memakai nilai penyesuaian; alasannya ada di file Excel/CSV. Format ekspor ke SIAKAD masih menunggu ketentuan prodi.</p>
        </x-ui.card>
    @endif
</div>
