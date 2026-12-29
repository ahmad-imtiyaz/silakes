<div>
    <x-ui.page-header title="Laporan Semester"
        description="Satu laporan per semester untuk Prodi/Fakultas: pelaksanaan praktikum, kehadiran, nilai, capaian per CPMK, unit praktik, dan ringkasan kegiatan lab.">
        <x-slot:actions>
            @if ($term)
                <flux:button icon="arrow-down-tray" :href="route('admin.report.semester.export', ['semester' => $term->id])">Unduh Excel</flux:button>
                <flux:button variant="primary" icon="printer" :href="route('admin.report.semester.print', ['semester' => $term->id])" target="_blank">Cetak / PDF</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @include('admin._report-tabs', ['active' => 'semester'])

    @if (! $report)
        <x-ui.card>
            <x-ui.empty-state image="kosong-nilai" title="Belum ada semester akademik"
                description="Tambahkan semester di Data Induk › Semester, lalu laporan semester bisa disusun dari kelas praktikum semester itu." />
        </x-ui.card>
    @else
        <div class="mb-6 flex flex-wrap items-center gap-3">
            <div class="w-full sm:w-72">
                <flux:select wire:model.live="termId" aria-label="Pilih semester akademik">
                    @foreach ($this->terms as $option)
                        <flux:select.option value="{{ $option->id }}">{{ $option->name }}{{ $option->is_active ? ' (aktif)' : '' }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <span class="text-sm text-muted">{{ $report->period() }}</span>
        </div>

        <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.stat label="Sesi terlaksana" :value="$report->summary['sessions_held'].' / '.$report->summary['sessions_planned']" icon="beaker" hint="Ditutup atau dinilai, dari seluruh sesi" />
            <x-ui.stat label="Rata-rata kehadiran" :value="$report->summary['attendance'] === null ? '–' : \App\Grading\GradeRecap::number($report->summary['attendance']).'%'" icon="user-group" tone="teal" />
            <x-ui.stat label="Hasil kerja dinilai" :value="$report->summary['graded'].' / '.$report->summary['submissions']" icon="check-badge" tone="success" />
            <x-ui.stat label="Rata-rata nilai praktikum" :value="\App\Grading\GradeRecap::number($report->summary['average'])" icon="chart-bar" tone="sky" />
        </div>

        <x-ui.card wire:loading.delay.class="opacity-60" wire:target="termId">
            @include('grading._semester-report', ['report' => $report])
        </x-ui.card>
    @endif
</div>
