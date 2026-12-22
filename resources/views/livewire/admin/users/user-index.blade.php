<div>
    <x-ui.page-header title="Kelola Pengguna" description="Akun dosen, mahasiswa, laboran, dan kepala lab dibuat di sini. Pendaftaran mandiri dimatikan agar hanya warga prodi yang bisa masuk.">
        <x-slot:actions>
            <flux:button icon="arrow-up-tray" :href="route('admin.users.import')" wire:navigate>Impor dari Excel</flux:button>
            <flux:button variant="primary" icon="user-plus" wire:click="openCreate">Tambah pengguna</flux:button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex flex-wrap rounded-xl border border-line bg-white p-1" role="tablist" aria-label="Saring menurut peran">
            @foreach ($tabs as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $filter === $key ? 'true' : 'false' }}" wire:click="$set('filter', '{{ $key }}')"
                    @class(['inline-flex min-h-9 items-center gap-2 rounded-lg px-3.5 text-sm font-semibold transition', 'bg-primary text-white' => $filter === $key, 'text-ink-2 hover:text-primary-700' => $filter !== $key])>
                    {{ $label }}
                    <span @class(['rounded-full px-1.5 text-xs', 'bg-white/20' => $filter === $key, 'bg-surface text-muted' => $filter !== $key])>{{ $counts[$key] ?? 0 }}</span>
                </button>
            @endforeach
        </div>
        <div class="w-full sm:w-80">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari nama, email, NIM, atau NIDN" aria-label="Cari pengguna" />
        </div>
    </div>

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
        @if ($users->isEmpty())
            <x-ui.empty-state title="Tidak ada pengguna di daftar ini" description="Ubah kata pencarian atau pilih tab lain. Akun baru bisa ditambahkan satu per satu atau diimpor dari Excel.">
                <flux:button variant="primary" icon="user-plus" wire:click="openCreate">Tambah pengguna</flux:button>
            </x-ui.empty-state>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-5 py-2.5">Pengguna</th>
                            <th class="px-5 py-2.5">NIM / NIDN</th>
                            <th class="px-5 py-2.5">Peran</th>
                            <th class="px-5 py-2.5">Status</th>
                            <th class="px-5 py-2.5">Terakhir masuk</th>
                            <th class="px-5 py-2.5"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($users as $user)
                            <tr wire:key="u-{{ $user->id }}" @class(['hover:bg-surface/60', 'opacity-60' => ! $user->is_active])>
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-3">
                                        <x-ui.avatar :user="$user" />
                                        <div class="min-w-0">
                                            <div class="font-semibold text-ink">{{ $user->name }} @if ($user->is(auth()->user()))<span class="text-xs font-medium text-muted">(Anda)</span>@endif</div>
                                            <div class="truncate text-xs text-muted">{{ $user->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3 font-mono text-xs whitespace-nowrap text-ink">
                                    @if ($user->nim)<div>NIM {{ $user->nim }}</div>@endif
                                    @if ($user->nidn)<div>NIDN {{ $user->nidn }}</div>@endif
                                    @if (! $user->nim && ! $user->nidn)<span class="font-sans text-muted">–</span>@endif
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex flex-wrap gap-1">
                                        @foreach ($user->roles as $role)
                                            <x-ui.chip :tone="match ($role->name) { 'kepala_lab' => 'info', 'dosen' => 'sky', 'laboran' => 'warning', default => 'teal' }">{{ \App\Enums\AppRole::tryFrom($role->name)?->label() ?? $role->name }}</x-ui.chip>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="px-5 py-3">
                                    <x-ui.chip :tone="$user->is_active ? 'success' : 'gray'" dot>{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.chip>
                                </td>
                                <td class="px-5 py-3 text-xs whitespace-nowrap text-muted">{{ $user->last_login_at?->translatedFormat('d M Y H:i') ?? 'Belum pernah' }}</td>
                                <td class="px-5 py-3">
                                    <div class="flex justify-end gap-1">
                                        <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="openEdit({{ $user->id }})">Ubah</flux:button>
                                        {{-- Aksi lain di menu "⋯" agar tabel muat di layar laptop 1366px --}}
                                        <flux:dropdown position="bottom" align="end">
                                            <flux:button size="sm" variant="ghost" icon="ellipsis-horizontal" aria-label="Aksi lain untuk {{ $user->name }}" />
                                            <flux:menu>
                                                <flux:menu.item icon="key" wire:click="resetPassword({{ $user->id }})"
                                                    wire:confirm="Buat kata sandi sementara baru untuk {{ $user->name }}? Kata sandi lamanya langsung tidak berlaku.">Kata sandi baru</flux:menu.item>
                                                @unless ($user->is(auth()->user()))
                                                    @if ($user->is_active)
                                                        <flux:menu.item icon="no-symbol" variant="danger" wire:click="toggleActive({{ $user->id }})"
                                                            wire:confirm="Nonaktifkan akun {{ $user->name }}? Ia tidak bisa masuk sampai diaktifkan lagi. Data dan riwayatnya tetap tersimpan.">Nonaktifkan</flux:menu.item>
                                                    @else
                                                        <flux:menu.item icon="check-circle" wire:click="toggleActive({{ $user->id }})">Aktifkan</flux:menu.item>
                                                    @endif
                                                @endunless
                                            </flux:menu>
                                        </flux:dropdown>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-line px-5 py-3">{{ $users->links() }}</div>
        @endif
    </x-ui.card>

    {{-- Form tambah / ubah --}}
    <flux:modal name="user-form" class="w-full max-w-xl">
        <form wire:submit="save" class="space-y-4">
            <div>
                <h2 class="text-lg font-extrabold text-primary-900">{{ $editingId ? 'Ubah pengguna' : 'Tambah pengguna' }}</h2>
                <p class="text-sm text-muted">Pengguna bisa masuk memakai email, NIM, atau NIDN yang diisi di sini.</p>
            </div>
            <flux:input wire:model="name" label="Nama lengkap" required />
            <flux:input wire:model="email" type="email" label="Email" required />
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="nim" label="NIM" description="Wajib untuk mahasiswa." />
                <flux:input wire:model="nidn" label="NIDN" description="Opsional, untuk dosen." />
            </div>
            <fieldset>
                <legend class="mb-2 text-sm font-medium text-ink">Peran</legend>
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach (\App\Enums\AppRole::cases() as $role)
                        <label class="flex min-h-10 cursor-pointer items-center gap-2 rounded-xl border border-line px-3 text-sm hover:border-primary-200 has-checked:border-primary has-checked:bg-primary-50">
                            <input type="checkbox" wire:model="roles" value="{{ $role->value }}" class="size-4 accent-primary">
                            {{ $role->label() }}
                        </label>
                    @endforeach
                </div>
                <flux:error name="roles" />
                <p class="mt-1 text-xs text-muted">Satu orang boleh punya lebih dari satu peran, mis. Dosen sekaligus Kepala Lab.</p>
            </fieldset>
            <flux:input wire:model="password" type="password" label="Kata sandi (opsional)" viewable
                :description="$editingId ? 'Kosongkan bila kata sandi tidak diganti.' : 'Kosongkan agar sistem membuat kata sandi sementara.'" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">{{ $editingId ? 'Simpan perubahan' : 'Buat akun' }}</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Kata sandi sementara: tampil sekali --}}
    <flux:modal name="issued-password" class="w-full max-w-md" :dismissible="false" :closable="false">
        @if ($issued)
            <div class="space-y-4" x-data="{ copied: false }">
                <div class="flex items-start gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-full bg-success-bg text-success"><flux:icon.key /></span>
                    <div>
                        <h2 class="text-lg font-extrabold text-primary-900">Kata sandi sementara</h2>
                        <p class="text-sm text-muted">Untuk <strong class="text-ink">{{ $issued['name'] }}</strong></p>
                    </div>
                </div>
                <dl class="space-y-3 rounded-2xl bg-surface p-4">
                    <div><dt class="text-xs text-muted">Masuk dengan</dt><dd class="font-mono text-sm font-semibold text-ink">{{ $issued['login'] }}</dd></div>
                    <div>
                        <dt class="text-xs text-muted">Kata sandi</dt>
                        <dd class="flex items-center justify-between gap-3">
                            <span class="font-mono text-2xl font-bold tracking-wider text-primary-800">{{ $issued['password'] }}</span>
                            <flux:button size="sm" icon="clipboard-document" x-on:click="navigator.clipboard.writeText('{{ $issued['password'] }}'); copied = true">
                                <span x-text="copied ? 'Tersalin' : 'Salin'">Salin</span>
                            </flux:button>
                        </dd>
                    </div>
                </dl>
                <p class="rounded-xl bg-warning-bg p-3 text-sm text-warning-text">
                    Kata sandi ini <strong>hanya tampil sekali</strong>. Berikan langsung ke pengguna, lalu minta ia menggantinya lewat menu <strong>Pengaturan akun → Keamanan</strong> setelah masuk.
                </p>
                <div class="flex justify-end"><flux:button variant="primary" wire:click="closeIssued">Sudah dicatat</flux:button></div>
            </div>
        @endif
    </flux:modal>
</div>
