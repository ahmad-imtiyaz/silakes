<div>
    <x-ui.page-header title="Impor pengguna dari Excel" :back="route('admin.users.index')" back-label="Kelola Pengguna"
        description="Buat banyak akun sekaligus, mis. satu angkatan mahasiswa. Setiap baris diperiksa dulu sebelum disimpan." />

    @if ($credentials !== [])
        {{-- Langkah 4: hasil impor --}}
        <x-ui.card class="mb-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="flex items-start gap-3">
                    <span class="grid size-11 shrink-0 place-items-center rounded-full bg-success-bg text-success"><flux:icon.check-circle /></span>
                    <div>
                        <h2 class="text-lg font-extrabold text-primary-900">{{ count($credentials) }} akun berhasil dibuat</h2>
                        <p class="text-sm text-muted">Unduh daftar kata sandi sementara sekarang. Setelah halaman ini ditutup, kata sandi tidak bisa dilihat lagi (hanya bisa dibuat ulang per akun).</p>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <flux:button variant="primary" icon="arrow-down-tray" wire:click="downloadCredentials">Unduh daftar kata sandi (CSV)</flux:button>
                    <flux:button icon="arrow-path" wire:click="startOver">Impor berkas lain</flux:button>
                </div>
            </div>
        </x-ui.card>

        <x-ui.card padding="p-0" class="overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr><th class="px-5 py-2.5">Nama</th><th class="px-5 py-2.5">Masuk dengan</th><th class="px-5 py-2.5">Peran</th><th class="px-5 py-2.5">Kata sandi sementara</th></tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($credentials as $row)
                            <tr wire:key="c-{{ $loop->index }}">
                                <td class="px-5 py-2.5 font-semibold text-ink">{{ $row['name'] }}<div class="text-xs font-normal text-muted">{{ $row['email'] }}</div></td>
                                <td class="px-5 py-2.5 font-mono text-xs">{{ $row['login'] }}</td>
                                <td class="px-5 py-2.5 text-xs">{{ $row['roles'] }}</td>
                                <td class="px-5 py-2.5 font-mono font-semibold text-primary-800">{{ $row['password'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    @else
        {{-- Langkah 1–3 --}}
        <div class="mb-6 grid gap-4 md:grid-cols-3">
            <x-ui.card>
                <div class="flex items-center gap-3">
                    <span class="grid size-9 place-items-center rounded-full bg-primary text-sm font-bold text-white">1</span>
                    <h2 class="font-bold text-ink">Unduh template</h2>
                </div>
                <p class="mt-2 text-sm text-muted">Template berisi kolom <span class="font-mono text-xs">nama, email, nim, nidn, peran</span> dan lembar petunjuk.</p>
                <flux:button class="mt-3" size="sm" icon="document-arrow-down" :href="route('admin.users.template')">Unduh template Excel</flux:button>
            </x-ui.card>
            <x-ui.card>
                <div class="flex items-center gap-3">
                    <span class="grid size-9 place-items-center rounded-full bg-primary text-sm font-bold text-white">2</span>
                    <h2 class="font-bold text-ink">Isi data</h2>
                </div>
                <ul class="mt-2 space-y-1 text-sm text-muted">
                    <li>• Satu baris = satu orang, mulai baris 2.</li>
                    <li>• Peran: Mahasiswa, Dosen, Laboran, atau Kepala Lab.</li>
                    <li>• Mahasiswa wajib punya NIM.</li>
                </ul>
            </x-ui.card>
            <x-ui.card>
                <div class="flex items-center gap-3">
                    <span class="grid size-9 place-items-center rounded-full bg-primary text-sm font-bold text-white">3</span>
                    <h2 class="font-bold text-ink">Unggah &amp; periksa</h2>
                </div>
                <p class="mt-2 text-sm text-muted">Sistem memeriksa setiap baris. Baris bermasalah ditandai merah dan dilewati.</p>
            </x-ui.card>
        </div>

        <x-ui.card class="mb-6">
            <div class="text-sm font-semibold text-ink">Berkas Excel (.xlsx) atau CSV, maks. 2 MB</div>
            <label for="import-file" class="mt-2 flex cursor-pointer flex-wrap items-center gap-3 rounded-xl border border-dashed border-primary-200 bg-primary-50/40 p-3 text-sm text-ink-2 transition hover:border-primary focus-within:ring-2 focus-within:ring-primary-200">
                <span class="inline-flex min-h-9 items-center gap-2 rounded-lg bg-primary px-4 font-semibold text-white"><flux:icon.arrow-up-tray variant="micro" /> Pilih berkas</span>
                <span>{{ $fileName !== '' ? $fileName : 'Belum ada berkas dipilih' }}</span>
                <input id="import-file" type="file" wire:model="file" accept=".xlsx,.csv" class="sr-only">
            </label>
            <div wire:loading wire:target="file" class="mt-2 text-sm text-primary-700">Membaca dan memeriksa berkas…</div>
            <flux:error name="file" />
        </x-ui.card>

        @if ($rows !== [])
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2 text-sm">
                    <span class="font-semibold text-ink">{{ $fileName }}</span>
                    <x-ui.chip tone="success" dot>{{ $validCount }} siap diimpor</x-ui.chip>
                    @if ($errorCount > 0)
                        <x-ui.chip tone="danger" dot>{{ $errorCount }} bermasalah, akan dilewati</x-ui.chip>
                    @endif
                </div>
                <div class="flex gap-2">
                    <flux:button wire:click="startOver">Batal</flux:button>
                    <flux:button variant="primary" icon="user-plus" wire:click="import" :disabled="$validCount === 0"
                        wire:confirm="Buat {{ $validCount }} akun baru sekarang?">Impor {{ $validCount }} akun</flux:button>
                </div>
            </div>

            <x-ui.card padding="p-0" class="overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-4 py-2.5">Baris</th><th class="px-4 py-2.5">Nama</th><th class="px-4 py-2.5">Email</th>
                                <th class="px-4 py-2.5">NIM</th><th class="px-4 py-2.5">NIDN</th><th class="px-4 py-2.5">Peran</th><th class="px-4 py-2.5">Hasil periksa</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($rows as $row)
                                <tr wire:key="r-{{ $row['row'] }}" @class(['bg-danger-bg/40' => $row['errors'] !== []])>
                                    <td class="px-4 py-2.5 text-xs text-muted">{{ $row['row'] }}</td>
                                    <td class="px-4 py-2.5 font-semibold text-ink">{{ $row['name'] ?: '–' }}</td>
                                    <td class="px-4 py-2.5 text-xs">{{ $row['email'] ?: '–' }}</td>
                                    <td class="px-4 py-2.5 font-mono text-xs">{{ $row['nim'] ?? '–' }}</td>
                                    <td class="px-4 py-2.5 font-mono text-xs">{{ $row['nidn'] ?? '–' }}</td>
                                    <td class="px-4 py-2.5 text-xs">{{ implode(', ', array_map(fn ($role) => \App\Enums\AppRole::tryFrom($role)?->label() ?? $role, $row['roles'])) ?: '–' }}</td>
                                    <td class="px-4 py-2.5">
                                        @if ($row['errors'] === [])
                                            <x-ui.chip tone="success" dot>Siap</x-ui.chip>
                                        @else
                                            <ul class="space-y-0.5 text-xs text-danger-text">
                                                @foreach ($row['errors'] as $error)<li>• {{ $error }}</li>@endforeach
                                            </ul>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-ui.card>
        @endif
    @endif
</div>
