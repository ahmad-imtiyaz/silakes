<div>
    <x-ui.page-header title="Analisis Jabatan" description="Uraian jabatan berisi tujuan jabatan, tugas, tanggung jawab, hasil kerja, kompetensi, kualifikasi, dan tanggal berlaku. Bagian SDM menyusun dan mengajukan, Pimpinan menyetujui. Uraian yang sudah disetujui tidak diubah; perubahan dibuat sebagai versi baru.">
        <x-slot:actions>
            @if ($canManage)
                <flux:button variant="primary" icon="plus" :href="route('sim.hr.job.create', $workspace)" wire:navigate>Susun uraian jabatan</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-ui.stat label="Uraian jabatan berlaku" :value="$stats['current']" icon="check-badge" tone="success" />
        <x-ui.stat label="Menunggu persetujuan Pimpinan" :value="$stats['submitted']" icon="clock" tone="warning" />
        <x-ui.stat label="Draf & ditolak" :value="$stats['open']" icon="pencil-square" tone="sky" hint="Masih bisa diperbaiki Bagian SDM" />
    </div>

    @if ($canApprove && $stats['submitted'] > 0)
        <div class="mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-warning bg-warning-bg p-4 text-sm text-warning-text">
            <flux:icon.bell-alert class="size-5" />
            <span>{{ $stats['submitted'] }} uraian jabatan menunggu persetujuan Anda sebagai Pimpinan.</span>
            <flux:button size="sm" class="ml-auto" wire:click="showSubmitted">Tampilkan</flux:button>
        </div>
    @endif

    <div class="mb-4 w-60">
        <flux:select wire:model.live="status" aria-label="Status uraian jabatan">
            <flux:select.option value="">Semua uraian jabatan</flux:select.option>
            @foreach ($filters as $key => $label)
                <flux:select.option value="{{ $key }}">{{ $label }}</flux:select.option>
            @endforeach
        </flux:select>
    </div>

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
        @if ($jobs->isEmpty())
            <x-ui.empty-state title="Belum ada uraian jabatan" description="Uraian jabatan yang disusun Bagian SDM akan tampil di sini, lengkap dengan versi dan persetujuannya." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-5 py-2.5">Nomor</th>
                            <th class="px-4 py-2.5">Jabatan &amp; unit</th>
                            <th class="px-4 py-2.5 text-center">Versi</th>
                            <th class="px-4 py-2.5">Tanggal berlaku</th>
                            <th class="px-4 py-2.5">Disusun</th>
                            <th class="px-5 py-2.5">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($jobs as $job)
                            <tr wire:key="job-{{ $job->id }}" class="hover:bg-surface/60">
                                <td class="px-5 py-3"><a href="{{ route('sim.hr.job', [$workspace, $job->id]) }}" wire:navigate class="font-mono text-xs font-semibold text-primary hover:text-primary-700">{{ $job->job_number }}</a></td>
                                <td class="px-4 py-3"><div class="font-medium text-ink">{{ $job->position }}</div><div class="text-xs text-muted">{{ $job->serviceUnit?->name ?? 'Seluruh rumah sakit' }}</div></td>
                                <td class="px-4 py-3 text-center tabular-nums">{{ $job->version }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-ink-2">{{ $job->effective_from->translatedFormat('d M Y') }}</td>
                                <td class="px-4 py-3 text-ink-2">{{ $job->preparer?->name ?? 'Paket data' }}</td>
                                <td class="px-5 py-3">
                                    <div class="flex flex-wrap gap-1.5">
                                        <x-ui.chip :tone="$job->status->color()" dot>{{ $job->status->label() }}</x-ui.chip>
                                        @isset($states[$job->id])
                                            <x-ui.chip :tone="$states[$job->id]->color()">{{ $states[$job->id]->label() }}</x-ui.chip>
                                        @endisset
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>
</div>
