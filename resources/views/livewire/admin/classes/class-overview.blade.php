<div>
    <x-ui.page-header title="Kelas Praktikum" description="Semua kelas di laboratorium. Kelas dibuat dan diisi oleh dosen pengampu; Kepala Lab memantau dari sini." />

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="w-full sm:w-64">
            <flux:select wire:model.live="term" aria-label="Semester">
                @foreach ($terms as $item)
                    <flux:select.option value="{{ $item->id }}">{{ $item->name }}{{ $item->is_active ? ' (aktif)' : '' }}</flux:select.option>
                @endforeach
                <flux:select.option value="semua">Semua semester</flux:select.option>
            </flux:select>
        </div>
        <div class="w-full sm:w-80">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari mata kuliah, kelas, atau dosen" aria-label="Cari kelas" />
        </div>
    </div>

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
        @if ($classes->isEmpty())
            <x-ui.empty-state image="kosong-kelas" title="Belum ada kelas di daftar ini" description="Dosen membuat kelas dari menu Kelas di akun dosennya. Coba pilih semester lain atau ubah kata pencarian." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-5 py-2.5">Mata kuliah</th>
                            <th class="px-5 py-2.5">Kelas</th>
                            <th class="px-5 py-2.5">Dosen pengampu</th>
                            <th class="px-5 py-2.5">Semester</th>
                            <th class="px-5 py-2.5 text-right">Mahasiswa</th>
                            <th class="px-5 py-2.5 text-right">Kelompok</th>
                            <th class="px-5 py-2.5 text-right">Sesi</th>
                            <th class="px-5 py-2.5"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($classes as $class)
                            <tr wire:key="c-{{ $class->id }}" class="hover:bg-surface/60">
                                <td class="px-5 py-3"><div class="font-semibold text-ink">{{ $class->course->code }}</div><div class="text-xs text-muted">{{ $class->course->name }}</div></td>
                                <td class="px-5 py-3 font-semibold text-ink">{{ $class->name }}</td>
                                <td class="px-5 py-3 text-ink-2">{{ $class->lecturer->name }}</td>
                                <td class="px-5 py-3 whitespace-nowrap text-ink-2">{{ $class->academicTerm->name }}</td>
                                <td class="px-5 py-3 text-right text-ink">{{ $class->students_count }}</td>
                                <td class="px-5 py-3 text-right text-ink">{{ $class->groups_count }}</td>
                                <td class="px-5 py-3 text-right text-ink">{{ $class->sessions_count }}</td>
                                <td class="px-5 py-3 text-right"><flux:button size="sm" variant="ghost" icon-trailing="arrow-right" :href="route('admin.classes.show', $class)" wire:navigate>Lihat</flux:button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-line px-5 py-3">{{ $classes->links() }}</div>
        @endif
    </x-ui.card>
</div>
