@php($completed = $backup->status === \App\Enums\BackupStatus::Completed)
<div>
    <x-ui.page-header :title="$backup->file_name" :back="route('admin.backups.index')" back-label="Cadangan & Pemulihan"
        :description="'Dibuat '.$backup->created_at->translatedFormat('l, d M Y H:i').' · '.$backup->creatorLabel()">
        <x-slot:actions>
            <x-ui.chip :tone="$backup->kind->color()">{{ $backup->kind->label() }}</x-ui.chip>
            @if ($latest)
                <x-ui.chip :tone="$latest->status->color()" dot>{{ $latest->status->label() }}</x-ui.chip>
            @elseif ($completed)
                <x-ui.chip tone="warning" dot>Belum diuji</x-ui.chip>
            @endif
            @if ($completed)
                <flux:button icon="arrow-down-tray" :href="route('admin.backups.download', $backup)">Unduh</flux:button>
                <flux:modal.trigger name="restore-test">
                    <flux:button variant="primary" icon="beaker">Uji pemulihan</flux:button>
                </flux:modal.trigger>
            @endif
            <flux:modal.trigger name="delete-backup">
                <flux:button variant="ghost" icon="trash" class="text-danger-text!">Hapus</flux:button>
            </flux:modal.trigger>
        </x-slot:actions>
    </x-ui.page-header>

    @if (! $completed)
        <x-ui.card class="mb-6 border-danger/40 bg-danger-bg">
            <h2 class="font-bold text-danger-text">Cadangan ini gagal dibuat</h2>
            <p class="mt-1 text-sm text-danger-text">{{ $backup->error }}</p>
            <p class="mt-2 text-sm text-ink-2">Periksa ruang penyimpanan server, lalu buat cadangan baru. Catatan ini boleh dihapus.</p>
        </x-ui.card>
    @else
        @if (! $backup->fileExists())
            <x-ui.card class="mb-6 bg-danger-bg">
                <p class="text-sm font-semibold text-danger-text">Berkas cadangan tidak ditemukan di folder penyimpanan. Cadangan ini tidak bisa diuji, diunduh, atau dipakai.</p>
            </x-ui.card>
        @endif

        <div class="mb-6 grid gap-6 lg:grid-cols-3">
            <x-ui.card>
                <h2 class="text-base font-extrabold text-primary-900">Isi cadangan</h2>
                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-muted">Ukuran</dt><dd class="font-semibold text-ink">{{ $backup->sizeLabel() }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Tabel</dt><dd class="font-semibold text-ink">{{ $backup->tables_count }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Baris data</dt><dd class="font-semibold text-ink">{{ angka($backup->rows_count, 0) }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Dokumen unggahan</dt><dd class="font-semibold text-ink">{{ $backup->files_count }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Basis data asal</dt><dd class="font-semibold text-ink">{{ $backup->manifest['driver'] ?? '–' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Versi basis data</dt><dd class="max-w-48 truncate text-right font-mono text-xs text-ink" title="{{ $backup->lastMigration() }}">{{ $backup->lastMigration() ?? '–' }}</dd></div>
                </dl>
                <h3 class="mt-5 text-sm font-bold text-ink">Ringkasan data praktik</h3>
                <dl class="mt-2 grid grid-cols-2 gap-2">
                    @foreach ($summaryLabels as $table => $label)
                        <div class="rounded-xl bg-surface p-2.5">
                            <dt class="text-[11px] text-muted">{{ $label }}</dt>
                            <dd class="font-bold text-ink">{{ angka($backup->summary()[$table] ?? 0, 0) }}</dd>
                        </div>
                    @endforeach
                </dl>
                <p class="mt-4 text-xs text-muted">Berkas berlabel <span class="font-semibold">DATA SIMULASI – BUKAN DATA PASIEN NYATA</span>.</p>
            </x-ui.card>

            <x-ui.card class="lg:col-span-2">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-extrabold text-primary-900">Uji pemulihan pada ruang uji</h2>
                        <p class="text-sm text-muted">Isi cadangan dipulihkan ke basis data uji yang terpisah dari data aplikasi, lalu dicocokkan. Ruang uji dihapus sesudahnya.</p>
                    </div>
                    @if ($latest)
                        <flux:button size="sm" icon="printer" :href="route('admin.backups.test-print', $latest)" target="_blank">Cetak catatan uji</flux:button>
                    @endif
                </div>

                @if ($latest)
                    <div @class(['mt-4 rounded-xl px-4 py-3 text-sm', 'bg-success-bg text-success-text' => $latest->passed(), 'bg-danger-bg text-danger-text' => ! $latest->passed()])>
                        <span class="font-bold">{{ $latest->status->label() }}</span>
                        · {{ $latest->created_at->translatedFormat('d M Y H:i') }} · {{ angka($latest->duration_ms / 1000, 1) }} detik · oleh {{ $latest->tester?->name ?? 'terminal' }}
                        @if ($latest->notes)
                            <div class="mt-1 text-ink-2">Catatan: {{ $latest->notes }}</div>
                        @endif
                    </div>
                    <ul class="mt-4 divide-y divide-line">
                        @foreach ($latest->checks as $code => $check)
                            <li class="flex gap-3 py-3" wire:key="check-{{ $code }}">
                                @if ($check['passed'])
                                    <flux:icon.check-circle class="size-5 shrink-0 text-success" />
                                @else
                                    <flux:icon.x-circle class="size-5 shrink-0 text-danger" />
                                @endif
                                <div class="min-w-0 flex-1">
                                    <div class="text-sm font-semibold text-ink">{{ $code }} · {{ $check['label'] }}</div>
                                    <p class="text-sm text-ink-2">{{ $check['detail'] }}</p>
                                    @if (! empty($check['items']))
                                        <details class="mt-1 text-xs text-muted" @if (! $check['passed']) open @endif>
                                            <summary class="cursor-pointer font-medium text-primary">Rincian ({{ count($check['items']) }})</summary>
                                            <ul class="mt-1 list-disc space-y-0.5 pl-5">
                                                @foreach (array_slice($check['items'], 0, 30) as $item)
                                                    <li class="break-all">{{ $item }}</li>
                                                @endforeach
                                                @if (count($check['items']) > 30)
                                                    <li>… dan {{ count($check['items']) - 30 }} lainnya (lihat catatan uji cetak).</li>
                                                @endif
                                            </ul>
                                        </details>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <x-ui.empty-state title="Belum diuji" image="kosong-data" class="py-6"
                        description="Jalankan uji pemulihan sebelum cadangan ini dipakai untuk memulihkan sesi praktik. Uji biasanya selesai dalam beberapa detik.">
                        <flux:modal.trigger name="restore-test">
                            <flux:button variant="primary" icon="beaker">Uji pemulihan sekarang</flux:button>
                        </flux:modal.trigger>
                    </x-ui.empty-state>
                @endif

                @if ($tests->count() > 1)
                    <h3 class="mt-4 text-sm font-bold text-ink">Riwayat uji</h3>
                    <ul class="mt-2 divide-y divide-line text-sm">
                        @foreach ($tests as $test)
                            <li class="flex flex-wrap items-center justify-between gap-2 py-2" wire:key="test-{{ $test->id }}">
                                <span class="flex items-center gap-2">
                                    <x-ui.chip :tone="$test->status->color()">{{ $test->status->label() }}</x-ui.chip>
                                    <span class="text-ink-2">{{ $test->created_at->translatedFormat('d M Y H:i') }} · {{ $test->tester?->name ?? 'terminal' }}</span>
                                </span>
                                <a href="{{ route('admin.backups.test-print', $test) }}" target="_blank" class="text-xs font-semibold text-primary hover:text-primary-700">Cetak</a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>
        </div>

        <x-ui.card padding="p-0" class="mb-6 overflow-hidden">
            <div class="px-6 py-4">
                <h2 class="text-base font-extrabold text-primary-900">Pulihkan sesi praktik</h2>
                <p class="text-sm text-muted">Pilih ruang simulasi (kelompok) yang datanya ingin dikembalikan seperti saat cadangan dibuat. Data ruang saat ini disimpan sebagai arsip lebih dulu, pengumpulan dan nilai tidak berubah.</p>
                @unless ($usable)
                    <p class="mt-3 rounded-xl bg-warning-bg px-4 py-3 text-sm text-warning-text">Tombol pulihkan aktif setelah cadangan ini <span class="font-semibold">lulus uji pemulihan</span>.</p>
                @endunless
            </div>
            @if ($sessions === [])
                <p class="border-t border-line px-6 py-6 text-center text-sm text-muted">Cadangan ini tidak memuat ruang simulasi.</p>
            @else
                @foreach ($sessions as $index => $session)
                    <div class="border-t border-line" wire:key="session-{{ $index }}">
                        <div class="bg-surface px-6 py-2 text-sm">
                            <span class="font-semibold text-ink">{{ $session['title'] }}</span>
                            @if ($session['starts_at'])
                                <span class="text-muted"> · {{ \Illuminate\Support\Carbon::parse($session['starts_at'])->timezone(config('app.timezone'))->translatedFormat('d M Y H:i') }}</span>
                            @endif
                        </div>
                        <ul class="divide-y divide-line">
                            @foreach ($session['rows'] as $row)
                                <li class="flex flex-wrap items-center justify-between gap-3 px-6 py-3" wire:key="ws-{{ $row['entry']['id'] }}">
                                    <div>
                                        <div class="font-semibold text-ink">{{ $row['entry']['name'] }} <span class="text-xs font-normal text-muted">· Ruang #{{ $row['entry']['id'] }}</span></div>
                                        <div @class(['text-xs', 'text-muted' => $row['state'] === 'ok', 'text-warning-text' => $row['state'] !== 'ok'])>{{ $row['note'] }}</div>
                                    </div>
                                    @if ($row['state'] === 'ok')
                                        <flux:button size="sm" icon="arrow-uturn-left" wire:click="openRestore({{ $row['entry']['id'] }})" :disabled="! $usable">Pulihkan</flux:button>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            @endif
        </x-ui.card>

        @if ($restores->isNotEmpty())
            <x-ui.card padding="p-0" class="overflow-hidden">
                <h2 class="px-6 py-4 text-base font-extrabold text-primary-900">Pemulihan dari cadangan ini</h2>
                <ul class="divide-y divide-line border-t border-line">
                    @foreach ($restores as $restore)
                        <li class="flex flex-wrap items-start justify-between gap-3 px-6 py-3" wire:key="restore-{{ $restore->id }}">
                            <div>
                                <div class="font-semibold text-ink">{{ \App\Practicum\SessionMonitor::groupName($restore->workspace) }}</div>
                                <div class="text-xs text-muted">{{ angka($restore->rows_restored, 0) }} baris · oleh {{ $restore->restorer?->name ?? '–' }} · Alasan: {{ $restore->reason }}</div>
                            </div>
                            <span class="text-xs text-muted">{{ $restore->created_at->translatedFormat('d M Y H:i') }}</span>
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>
        @endif
    @endif

    {{-- Modal uji pemulihan --}}
    @if ($completed)
        <flux:modal name="restore-test" class="w-full max-w-lg">
            <form wire:submit="runTest" class="space-y-5">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Uji pemulihan pada ruang uji</h2>
                    <p class="text-sm text-muted">Seluruh isi cadangan dipulihkan ke basis data uji yang terpisah, lalu diperiksa: versi, keutuhan berkas, jumlah baris, relasi, dokumen, dan ringkasan data praktik. Data aplikasi tidak berubah.</p>
                </div>
                <flux:textarea wire:model="testNotes" label="Catatan uji (boleh dikosongkan)" rows="3" :maxlength="\App\Actions\Backup\RunRestoreTest::NOTES_MAX"
                    placeholder="mis. Uji rutin sebelum pekan praktikum U-05." />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary" icon="beaker" wire:loading.attr="disabled" wire:target="runTest">
                        <span wire:loading.remove wire:target="runTest">Jalankan uji</span>
                        <span wire:loading wire:target="runTest">Menguji di ruang uji…</span>
                    </flux:button>
                </div>
            </form>
        </flux:modal>

        <flux:modal name="restore-workspace" class="w-full max-w-lg">
            <form wire:submit="restore" class="space-y-5">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Pulihkan {{ $target['name'] ?? 'ruang simulasi' }}</h2>
                    <p class="text-sm text-muted">{{ $target['session'] ?? '' }}</p>
                </div>
                <ul class="list-disc space-y-1 rounded-xl bg-primary-50 py-3 pr-4 pl-8 text-sm text-primary-700">
                    <li>Data ruang saat ini disimpan sebagai arsip (bisa dilihat dosen di halaman kelola sesi).</li>
                    <li>Data simulasi ruang diganti persis seperti saat cadangan dibuat ({{ $backup->created_at->translatedFormat('d M Y H:i') }}).</li>
                    <li>Tindakan sesudah waktu cadangan tidak lagi dihitung di hasil kerja. Pengumpulan dan nilai tidak berubah.</li>
                </ul>
                <flux:textarea wire:model="restoreReason" label="Alasan pemulihan" rows="3" maxlength="500"
                    placeholder="mis. Data kelompok terhapus tidak sengaja saat praktik." />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary" icon="arrow-uturn-left" wire:loading.attr="disabled" wire:target="restore">Arsipkan lalu pulihkan</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif

    <flux:modal name="delete-backup" class="w-full max-w-md">
        <div class="space-y-5">
            <div>
                <h2 class="text-lg font-extrabold text-primary-900">Hapus cadangan?</h2>
                <p class="text-sm text-muted">Berkas {{ $backup->file_name }} dan catatan ujinya dihapus permanen. Riwayat pemulihan tetap tercatat.</p>
            </div>
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button variant="danger" icon="trash" wire:click="delete">Hapus cadangan</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
