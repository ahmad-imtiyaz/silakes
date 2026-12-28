<div>
    <x-ui.page-header title="Cadangan & Pemulihan"
        description="Cadangkan basis data dan dokumen. Uji pemulihan pada ruang uji sebelum data cadangan dipakai untuk memulihkan sesi praktik.">
        <x-slot:actions>
            <flux:button variant="primary" icon="archive-box-arrow-down" wire:click="createBackup" wire:loading.attr="disabled" wire:target="createBackup">
                <span wire:loading.remove wire:target="createBackup">Buat cadangan sekarang</span>
                <span wire:loading wire:target="createBackup">Membuat cadangan…</span>
            </flux:button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Cadangan tersimpan" :value="angka($stats['count'], 0)" icon="archive-box" :hint="'Total '.\App\Support\Bytes::label($stats['size'])" />
        <x-ui.stat label="Cadangan terakhir" :value="$stats['latest']?->created_at->translatedFormat('d M Y') ?? 'Belum ada'" icon="clock" tone="sky"
            :hint="$stats['latest'] ? 'Pukul '.$stats['latest']->created_at->format('H:i').' · '.$stats['latest']->kind->label().' · '.$stats['latest']->sizeLabel() : 'Buat cadangan pertama'" />
        <x-ui.stat label="Uji pemulihan terakhir" :value="$stats['test']?->status->label() ?? 'Belum pernah'" icon="beaker"
            :tone="$stats['test'] === null ? 'warning' : ($stats['test']->passed() ? 'success' : 'danger')"
            :hint="$stats['test'] ? $stats['test']->created_at->translatedFormat('d M Y H:i') : 'Uji sebelum cadangan dipakai'" />
        <x-ui.stat label="Cadangan otomatis tiap hari" value="01.00" icon="calendar-days" tone="teal" :hint="'Disimpan '.$keep.' cadangan terjadwal terbaru'" />
    </div>

    <x-ui.card class="mb-6">
        <h2 class="text-base font-extrabold text-primary-900">Alur cadangan & pemulihan</h2>
        <ol class="mt-4 grid gap-4 md:grid-cols-3">
            <li class="flex gap-3">
                <span class="grid size-9 shrink-0 place-items-center rounded-full bg-primary-50 font-bold text-primary">1</span>
                <div>
                    <div class="font-semibold text-ink">Cadangkan</div>
                    <p class="text-sm text-muted">Basis data (semua tabel) dan dokumen unggahan dikemas dalam satu berkas zip berlabel simulasi. Otomatis tiap malam, atau tekan <span class="font-medium text-ink-2">Buat cadangan sekarang</span>.</p>
                </div>
            </li>
            <li class="flex gap-3">
                <span class="grid size-9 shrink-0 place-items-center rounded-full bg-primary-50 font-bold text-primary">2</span>
                <div>
                    <div class="font-semibold text-ink">Uji pemulihan pada ruang uji</div>
                    <p class="text-sm text-muted">Isi cadangan dipulihkan ke basis data uji yang terpisah, lalu dicocokkan K-1–K-6. Hasilnya menjadi catatan uji pemulihan yang bisa dicetak.</p>
                </div>
            </li>
            <li class="flex gap-3">
                <span class="grid size-9 shrink-0 place-items-center rounded-full bg-primary-50 font-bold text-primary">3</span>
                <div>
                    <div class="font-semibold text-ink">Pulihkan sesi praktik</div>
                    <p class="text-sm text-muted">Hanya dari cadangan yang lulus uji. Data ruang simulasi saat ini diarsipkan dulu, lalu diganti isi cadangan.</p>
                </div>
            </li>
        </ol>
        <p class="mt-4 rounded-xl bg-warning-bg px-4 py-3 text-sm text-warning-text">
            Cadangan disimpan di server yang sama dengan aplikasi. Unduh cadangan secara berkala dan simpan di tempat lain yang aman, karena berkas ini berisi seluruh data aplikasi.
        </p>
    </x-ui.card>

    <x-ui.card padding="p-0" class="mb-6 overflow-hidden">
        <div class="flex items-center justify-between gap-3 px-6 py-4">
            <h2 class="text-base font-extrabold text-primary-900">Daftar cadangan</h2>
        </div>
        @if ($backups->isEmpty())
            <x-ui.empty-state title="Belum ada cadangan" description="Buat cadangan pertama sekarang. Cadangan otomatis akan dibuat tiap malam bila penjadwal server sudah aktif (lihat panduan hosting)." image="kosong-data">
                <flux:button variant="primary" icon="archive-box-arrow-down" wire:click="createBackup">Buat cadangan sekarang</flux:button>
            </x-ui.empty-state>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-6 py-2.5">Berkas</th>
                            <th class="px-4 py-2.5">Dibuat</th>
                            <th class="px-4 py-2.5 text-right">Isi</th>
                            <th class="px-4 py-2.5 text-right">Ukuran</th>
                            <th class="px-4 py-2.5">Uji pemulihan</th>
                            <th class="px-6 py-2.5 text-right"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($backups as $backup)
                            <tr wire:key="backup-{{ $backup->id }}" class="align-top">
                                <td class="px-6 py-3">
                                    <a href="{{ route('admin.backups.show', $backup) }}" wire:navigate class="font-semibold text-primary hover:text-primary-700">{{ $backup->file_name }}</a>
                                    <div class="mt-1 flex flex-wrap gap-1.5">
                                        <x-ui.chip :tone="$backup->kind->color()">{{ $backup->kind->label() }}</x-ui.chip>
                                        @if ($backup->status !== \App\Enums\BackupStatus::Completed)
                                            <x-ui.chip :tone="$backup->status->color()">{{ $backup->status->label() }}</x-ui.chip>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="text-ink">{{ $backup->created_at->translatedFormat('d M Y H:i') }}</div>
                                    <div class="text-xs text-muted">{{ $backup->creatorLabel() }}</div>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    @if ($backup->status === \App\Enums\BackupStatus::Completed)
                                        <div class="text-ink">{{ angka($backup->rows_count, 0) }} baris</div>
                                        <div class="text-xs text-muted">{{ $backup->tables_count }} tabel · {{ $backup->files_count }} dokumen</div>
                                    @else
                                        <span class="text-xs text-danger-text">{{ \Illuminate\Support\Str::limit((string) $backup->error, 60) }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right text-ink-2">{{ $backup->status === \App\Enums\BackupStatus::Completed ? $backup->sizeLabel() : '–' }}</td>
                                <td class="px-4 py-3">
                                    @if ($backup->latestTest)
                                        <x-ui.chip :tone="$backup->latestTest->status->color()" dot>{{ $backup->latestTest->status->label() }}</x-ui.chip>
                                        <div class="mt-1 text-xs text-muted">{{ $backup->latestTest->created_at->translatedFormat('d M Y H:i') }}</div>
                                    @elseif ($backup->status === \App\Enums\BackupStatus::Completed)
                                        <x-ui.chip tone="warning">Belum diuji</x-ui.chip>
                                    @else
                                        <span class="text-xs text-muted">–</span>
                                    @endif
                                </td>
                                <td class="px-6 py-3 text-right whitespace-nowrap">
                                    <flux:button size="sm" variant="ghost" icon:trailing="chevron-right" :href="route('admin.backups.show', $backup)" wire:navigate>Detail</flux:button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($backups->hasPages())
                <div class="border-t border-line px-6 py-3">{{ $backups->links() }}</div>
            @endif
        @endif
    </x-ui.card>

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div class="px-6 py-4">
            <h2 class="text-base font-extrabold text-primary-900">Riwayat pemulihan sesi praktik</h2>
            <p class="text-sm text-muted">Ruang simulasi yang datanya dipulihkan dari cadangan. Data sebelum dipulihkan tersimpan di arsip ruang.</p>
        </div>
        @if ($restores->isEmpty())
            <p class="border-t border-line px-6 py-6 text-center text-sm text-muted">Belum ada ruang simulasi yang dipulihkan.</p>
        @else
            <ul class="divide-y divide-line border-t border-line">
                @foreach ($restores as $restore)
                    <li class="flex flex-wrap items-start justify-between gap-3 px-6 py-3" wire:key="restore-{{ $restore->id }}">
                        <div class="min-w-0">
                            <div class="font-semibold text-ink">{{ \App\Practicum\SessionMonitor::groupName($restore->workspace) }} · {{ $restore->workspace->session->scenario->title }}</div>
                            <div class="text-xs text-muted">Dari {{ $restore->backup_file_name }} · {{ angka($restore->rows_restored, 0) }} baris · oleh {{ $restore->restorer?->name ?? '–' }}</div>
                            <div class="mt-1 text-sm text-ink-2">Alasan: {{ $restore->reason }}</div>
                        </div>
                        <span class="text-xs text-muted">{{ $restore->created_at->translatedFormat('d M Y H:i') }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.card>
</div>
