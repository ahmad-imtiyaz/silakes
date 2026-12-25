<div>
    <x-ui.page-header title="Data Induk Akademik"
        description="Data dasar yang dipakai seluruh web: unit praktik, mata kuliah dan CPMK, semester, serta ruang lab.">
        @if ($canManage)
            <x-slot:actions>
                @if ($tab === 'mata-kuliah')
                    <flux:button variant="primary" icon="plus" wire:click="openCourse">Tambah mata kuliah</flux:button>
                @elseif ($tab === 'semester')
                    <flux:button variant="primary" icon="plus" wire:click="openTerm">Tambah semester</flux:button>
                @elseif ($tab === 'ruang')
                    <flux:button variant="primary" icon="plus" wire:click="openRoom">Tambah ruang</flux:button>
                @endif
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    @unless ($canManage)
        <div class="mb-5 flex items-start gap-3 rounded-2xl bg-primary-50 p-4 text-sm text-primary-700">
            <flux:icon.eye class="mt-0.5 size-5 shrink-0" />
            <p><strong>Mode lihat.</strong> Data induk dikelola Kepala Lab. Bila ada yang perlu diubah (mis. CPMK atau ruang), sampaikan ke Kepala Lab.</p>
        </div>
    @endunless

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <nav class="inline-flex flex-wrap rounded-xl bg-white p-1 ring-1 ring-line" aria-label="Bagian data induk">
            @foreach (\App\Livewire\Academic\AcademicData::TABS as $key => $label)
                <a href="{{ route($routeName, ['tab' => $key]) }}" wire:navigate @if ($tab === $key) aria-current="page" @endif
                    @class(['inline-flex min-h-9 items-center rounded-lg px-4 text-sm font-semibold transition duration-150', 'bg-primary-50 text-primary-700' => $tab === $key, 'text-muted hover:text-ink' => $tab !== $key])>{{ $label }}</a>
            @endforeach
        </nav>
        @if ($tab === 'mata-kuliah')
            <div class="w-full sm:w-72">
                <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari kode atau nama mata kuliah" aria-label="Cari mata kuliah" />
            </div>
        @endif
    </div>

    {{-- ===================== Unit ===================== --}}
    @if ($tab === 'unit')
        <p class="mb-4 text-sm text-muted">Enam unit fungsi praktik sesuai Panduan Bab 2.3. Kode unit tetap; nama, fokus, keterangan, dan warnanya bisa disesuaikan.</p>
        <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($units as $unit)
                <x-ui.card wire:key="unit-{{ $unit->id }}" padding="p-5" class="flex flex-col">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="grid size-11 shrink-0 place-items-center rounded-xl font-display text-sm font-extrabold text-white" style="background: {{ $unit->color }}">{{ $unit->code }}</span>
                            <h2 class="font-bold leading-snug text-ink">{{ $unit->name }}</h2>
                        </div>
                        @if ($unit->code === 'U-04')
                            <x-ui.chip tone="warning">Ditunda</x-ui.chip>
                        @endif
                    </div>
                    <p class="mt-3 text-sm text-ink-2">{{ $unit->focus }}</p>
                    @if ($unit->description)<p class="mt-2 text-sm text-muted">{{ $unit->description }}</p>@endif
                    <div class="mt-3 flex flex-wrap gap-1">
                        @forelse ($unit->courses->sortBy('code') as $course)
                            <x-ui.chip>{{ $course->code }}</x-ui.chip>
                        @empty
                            <span class="text-xs text-muted">Belum ada mata kuliah yang dipetakan.</span>
                        @endforelse
                    </div>
                    <div class="mt-auto pt-4"><div class="flex items-center justify-between gap-2 border-t border-line pt-3 text-xs text-muted">
                        <span>{{ $unit->courses_count }} mata kuliah · {{ $unit->scenarios_count }} skenario · {{ $unit->inventory_items_count }} jenis alat</span>
                        @if ($canManage)
                            <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="editUnit({{ $unit->id }})">Ubah</flux:button>
                        @endif
                    </div></div>
                </x-ui.card>
            @endforeach
        </div>
    @endif

    {{-- ===================== Mata kuliah ===================== --}}
    @if ($tab === 'mata-kuliah')
        <x-ui.card padding="p-0" class="overflow-hidden">
            <div wire:loading.delay wire:target="search" class="h-1 w-full animate-pulse bg-primary-200"></div>
            @if ($courses->isEmpty())
                <x-ui.empty-state title="Tidak ada mata kuliah" description="{{ trim($search) !== '' ? 'Coba kata kunci lain.' : 'Tambahkan mata kuliah yang memakai laboratorium beserta CPMK-nya.' }}">
                    @if ($canManage && trim($search) === '')<flux:button variant="primary" icon="plus" wire:click="openCourse">Tambah mata kuliah</flux:button>@endif
                </x-ui.empty-state>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5">Kode</th>
                                <th class="px-5 py-2.5">Mata kuliah</th>
                                <th class="px-5 py-2.5 text-center">SKS</th>
                                <th class="px-5 py-2.5">Unit praktik</th>
                                <th class="px-5 py-2.5 text-center">CPMK</th>
                                <th class="px-5 py-2.5 text-center">Kelas</th>
                                <th class="px-5 py-2.5"><span class="sr-only">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($courses as $course)
                                <tr wire:key="crs-{{ $course->id }}" class="hover:bg-surface/60">
                                    <td class="px-5 py-3 font-mono text-xs font-semibold whitespace-nowrap text-ink">{{ $course->code }}</td>
                                    <td class="px-5 py-3 font-semibold text-ink">{{ $course->name }}</td>
                                    <td class="px-5 py-3 text-center text-ink-2">{{ $course->credits }}</td>
                                    <td class="px-5 py-3">
                                        <div class="flex flex-wrap gap-1">
                                            @forelse ($course->units->sortBy('code') as $unit)
                                                <span class="inline-flex items-center gap-1.5 rounded-full bg-surface px-2 py-0.5 text-xs font-semibold text-ink-2 ring-1 ring-line">
                                                    <span class="size-2 rounded-full" style="background: {{ $unit->color }}" aria-hidden="true"></span>{{ $unit->code }}
                                                </span>
                                            @empty
                                                <span class="text-xs text-muted">–</span>
                                            @endforelse
                                        </div>
                                    </td>
                                    <td class="px-5 py-3 text-center">
                                        <flux:button size="sm" variant="ghost" wire:click="openCpmks({{ $course->id }})" aria-label="CPMK {{ $course->code }}">
                                            <span @class(['font-bold', 'text-danger-text' => $course->cpmks_count === 0])>{{ $course->cpmks_count }}</span>
                                        </flux:button>
                                    </td>
                                    <td class="px-5 py-3 text-center text-ink-2">{{ $course->practicum_classes_count }}</td>
                                    <td class="px-5 py-3">
                                        <div class="flex justify-end gap-1">
                                            <flux:button size="sm" variant="ghost" icon="list-bullet" wire:click="openCpmks({{ $course->id }})">CPMK</flux:button>
                                            @if ($canManage)
                                                <flux:dropdown position="bottom" align="end">
                                                    <flux:button size="sm" variant="ghost" icon="ellipsis-horizontal" aria-label="Aksi lain untuk {{ $course->code }}" />
                                                    <flux:menu>
                                                        <flux:menu.item icon="pencil-square" wire:click="openCourse({{ $course->id }})">Ubah</flux:menu.item>
                                                        <flux:menu.item icon="trash" variant="danger" wire:click="deleteCourse({{ $course->id }})"
                                                            wire:confirm="Hapus mata kuliah {{ $course->code }}? Mata kuliah yang sudah dipakai kelas atau skenario tidak bisa dihapus.">Hapus</flux:menu.item>
                                                    </flux:menu>
                                                </flux:dropdown>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>
        <p class="mt-3 text-xs text-muted">Pemetaan mata kuliah ke unit mengikuti Panduan Bab 6.3 dan dipakai untuk menandai unit di kelas dan skenario. Angka CPMK merah berarti mata kuliah belum punya CPMK, padahal skenario wajib menautkan CPMK.</p>
    @endif

    {{-- ===================== Semester ===================== --}}
    @if ($tab === 'semester')
        <x-ui.card padding="p-0" class="overflow-hidden">
            @if ($terms->isEmpty())
                <x-ui.empty-state title="Belum ada semester" description="Tambahkan semester berjalan. Semester pertama otomatis menjadi semester aktif.">
                    @if ($canManage)<flux:button variant="primary" icon="plus" wire:click="openTerm">Tambah semester</flux:button>@endif
                </x-ui.empty-state>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5">Semester</th>
                                <th class="px-5 py-2.5">Mulai</th>
                                <th class="px-5 py-2.5">Selesai</th>
                                <th class="px-5 py-2.5">Status</th>
                                <th class="px-5 py-2.5 text-center">Kelas</th>
                                @if ($canManage)<th class="px-5 py-2.5"><span class="sr-only">Aksi</span></th>@endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($terms as $term)
                                <tr wire:key="term-{{ $term->id }}" class="hover:bg-surface/60">
                                    <td class="px-5 py-3 font-semibold text-ink">{{ $term->name }}</td>
                                    <td class="px-5 py-3 whitespace-nowrap text-ink-2">{{ $term->starts_on->translatedFormat('d M Y') }}</td>
                                    <td class="px-5 py-3 whitespace-nowrap text-ink-2">{{ $term->ends_on->translatedFormat('d M Y') }}</td>
                                    <td class="px-5 py-3">
                                        @if ($term->is_active)
                                            <x-ui.chip tone="success" dot>Aktif</x-ui.chip>
                                        @else
                                            <x-ui.chip>Tidak aktif</x-ui.chip>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 text-center text-ink-2">{{ $term->practicum_classes_count }}</td>
                                    @if ($canManage)
                                        <td class="px-5 py-3">
                                            <div class="flex justify-end gap-1">
                                                @unless ($term->is_active)
                                                    <flux:button size="sm" variant="ghost" icon="check-circle" wire:click="activateTerm({{ $term->id }})"
                                                        wire:confirm="Jadikan {{ $term->name }} semester aktif? Semester aktif tampil di bagian atas setiap halaman dan menjadi saringan bawaan kelas.">Jadikan aktif</flux:button>
                                                @endunless
                                                <flux:dropdown position="bottom" align="end">
                                                    <flux:button size="sm" variant="ghost" icon="ellipsis-horizontal" aria-label="Aksi lain untuk {{ $term->name }}" />
                                                    <flux:menu>
                                                        <flux:menu.item icon="pencil-square" wire:click="openTerm({{ $term->id }})">Ubah</flux:menu.item>
                                                        <flux:menu.item icon="trash" variant="danger" wire:click="deleteTerm({{ $term->id }})"
                                                            wire:confirm="Hapus {{ $term->name }}? Semester aktif atau yang sudah punya kelas tidak bisa dihapus.">Hapus</flux:menu.item>
                                                    </flux:menu>
                                                </flux:dropdown>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>
    @endif

    {{-- ===================== Ruang ===================== --}}
    @if ($tab === 'ruang')
        <p class="mb-4 text-sm text-muted">Panduan Bab 3.2: ruang praktik butuh ±2,5 m² per mahasiswa (contoh 50 m² untuk 20 orang). Kapasitas dipakai saat menjadwalkan sesi dan memesan ruang.</p>
        @if ($rooms->isEmpty())
            <x-ui.card>
                <x-ui.empty-state title="Belum ada ruang" description="Tambahkan ruang praktik dan area komputer lab.">
                    @if ($canManage)<flux:button variant="primary" icon="plus" wire:click="openRoom">Tambah ruang</flux:button>@endif
                </x-ui.empty-state>
            </x-ui.card>
        @else
            <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($rooms as $room)
                    @php($max = $room->area_m2 !== null ? \App\Actions\Academic\SaveRoom::maxCapacity((float) $room->area_m2) : null)
                    <x-ui.card wire:key="room-{{ $room->id }}" padding="p-5" class="flex flex-col">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-sky-bg text-sky"><flux:icon.building-office class="size-6" /></span>
                                <div><h2 class="font-bold text-ink">{{ $room->name }}</h2><p class="text-xs text-muted">{{ $room->zone ?: 'Zona belum diisi' }}</p></div>
                            </div>
                            @if ($canManage)
                                <flux:dropdown position="bottom" align="end">
                                    <flux:button size="sm" variant="ghost" icon="ellipsis-horizontal" aria-label="Aksi untuk {{ $room->name }}" />
                                    <flux:menu>
                                        <flux:menu.item icon="pencil-square" wire:click="openRoom({{ $room->id }})">Ubah</flux:menu.item>
                                        <flux:menu.item icon="trash" variant="danger" wire:click="deleteRoom({{ $room->id }})"
                                            wire:confirm="Hapus {{ $room->name }}? Ruang yang masih punya sesi atau pemesanan yang akan datang tidak bisa dihapus.">Hapus</flux:menu.item>
                                    </flux:menu>
                                </flux:dropdown>
                            @endif
                        </div>
                        <dl class="mt-4 grid grid-cols-3 gap-2 text-center">
                            <div class="rounded-xl bg-surface px-2 py-2"><dt class="text-xs text-muted">Kapasitas</dt><dd class="font-display text-lg font-extrabold text-ink">{{ $room->capacity }}</dd></div>
                            <div class="rounded-xl bg-surface px-2 py-2"><dt class="text-xs text-muted">Luas</dt><dd class="font-display text-lg font-extrabold text-ink">{{ $room->area_m2 !== null ? rtrim(rtrim(number_format((float) $room->area_m2, 2, ',', '.'), '0'), ',') : '–' }}<span class="text-xs font-semibold text-muted"> m²</span></dd></div>
                            <div class="rounded-xl bg-surface px-2 py-2"><dt class="text-xs text-muted">Sesi mendatang</dt><dd class="font-display text-lg font-extrabold text-ink">{{ $room->upcoming_sessions_count }}</dd></div>
                        </dl>
                        @if ($max !== null)
                            <p class="mt-3 text-xs text-muted">Batas menurut luas: <strong class="text-ink">{{ $max }} orang</strong>.</p>
                        @endif
                        @if ($room->notes)<p class="mt-2 text-sm text-ink-2">{{ $room->notes }}</p>@endif
                    </x-ui.card>
                @endforeach
            </div>
        @endif
    @endif

    {{-- ===================== Modal ===================== --}}
    <flux:modal name="cpmk-list" class="w-full max-w-2xl">
        @if ($this->cpmkCourse)
            <div class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">CPMK {{ $this->cpmkCourse->code }}</h2>
                    <p class="text-sm text-muted">{{ $this->cpmkCourse->name }}. CPMK dipilih dosen saat menyusun skenario dan dipakai untuk melihat capaian per CPMK.</p>
                </div>
                @if ($this->cpmkCourse->cpmks->isEmpty())
                    <p class="rounded-xl border border-dashed border-line px-4 py-6 text-center text-sm text-muted">Belum ada CPMK untuk mata kuliah ini.</p>
                @else
                    <ul class="divide-y divide-line rounded-2xl border border-line">
                        @foreach ($this->cpmkCourse->cpmks as $cpmk)
                            <li wire:key="cpmk-{{ $cpmk->id }}" @class(['flex items-start justify-between gap-3 px-4 py-3', 'bg-primary-50' => $cpmkId === $cpmk->id])>
                                <div class="min-w-0">
                                    <div class="font-mono text-xs font-bold text-primary-700">{{ $cpmk->code }}</div>
                                    <p class="text-sm text-ink">{{ $cpmk->description }}</p>
                                    @if ($cpmk->scenarios_count > 0)<p class="mt-0.5 text-xs text-muted">Ditautkan ke {{ $cpmk->scenarios_count }} skenario</p>@endif
                                </div>
                                @if ($canManage)
                                    <div class="flex shrink-0 gap-1">
                                        <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="editCpmk({{ $cpmk->id }})" aria-label="Ubah {{ $cpmk->code }}" />
                                        <flux:button size="sm" variant="ghost" icon="trash" wire:click="deleteCpmk({{ $cpmk->id }})" wire:confirm="Hapus {{ $cpmk->code }}?" aria-label="Hapus {{ $cpmk->code }}" />
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if ($canManage)
                    <form wire:submit="saveCpmk" class="space-y-3 rounded-2xl bg-surface p-4">
                        <h3 class="text-sm font-bold text-ink">{{ $cpmkId ? 'Ubah CPMK' : 'Tambah CPMK' }}</h3>
                        <div class="grid gap-3 sm:grid-cols-[8rem_1fr]">
                            <flux:input wire:model="cpmkCode" label="Kode" placeholder="CPMK4" maxlength="20" required />
                            <flux:textarea wire:model="cpmkDescription" label="Rumusan" rows="2" placeholder="Mahasiswa mampu ..." required />
                        </div>
                        <div class="flex justify-end gap-2">
                            @if ($cpmkId)<flux:button variant="ghost" wire:click="cancelCpmk">Batal ubah</flux:button>@endif
                            <flux:button type="submit" variant="primary">{{ $cpmkId ? 'Simpan CPMK' : 'Tambah CPMK' }}</flux:button>
                        </div>
                    </form>
                @endif
            </div>
        @endif
    </flux:modal>

    @if ($canManage)
        <flux:modal name="unit-form" class="w-full max-w-lg">
            <form wire:submit="saveUnit" class="space-y-4">
                <h2 class="text-lg font-extrabold text-primary-900">Ubah unit praktik</h2>
                <flux:input wire:model="unitName" label="Nama unit" required maxlength="120" />
                <flux:textarea wire:model="unitFocus" label="Fokus kegiatan" rows="3" maxlength="500" />
                <flux:textarea wire:model="unitDescription" label="Keterangan (opsional)" rows="2" maxlength="2000" />
                <fieldset>
                    <legend class="mb-2 text-sm font-medium text-ink">Warna penanda</legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach (\App\Models\Unit::PALETTE as $hex => $label)
                            <label class="flex min-h-9 cursor-pointer items-center gap-2 rounded-xl border border-line px-3 text-sm has-checked:border-primary has-checked:bg-primary-50">
                                <input type="radio" wire:model="unitColor" value="{{ $hex }}" class="sr-only">
                                <span class="size-4 rounded-full" style="background: {{ $hex }}" aria-hidden="true"></span>{{ $label }}
                            </label>
                        @endforeach
                    </div>
                    <flux:error name="unitColor" />
                </fieldset>
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Simpan</flux:button>
                </div>
            </form>
        </flux:modal>

        <flux:modal name="course-form" class="w-full max-w-lg">
            <form wire:submit="saveCourse" class="space-y-4">
                <h2 class="text-lg font-extrabold text-primary-900">{{ $courseId ? 'Ubah mata kuliah' : 'Tambah mata kuliah' }}</h2>
                <div class="grid gap-4 sm:grid-cols-[1fr_6rem]">
                    <flux:input wire:model="courseCode" label="Kode" placeholder="ADK-213" required maxlength="20" />
                    <flux:input wire:model="courseCredits" type="number" min="1" max="6" label="SKS" required />
                </div>
                <flux:input wire:model="courseName" label="Nama mata kuliah" required maxlength="150" />
                <fieldset>
                    <legend class="mb-2 text-sm font-medium text-ink">Unit praktik yang dipakai</legend>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($units ?? [] as $unit)
                            <label class="flex min-h-10 cursor-pointer items-center gap-2 rounded-xl border border-line px-3 text-sm hover:border-primary-200 has-checked:border-primary has-checked:bg-primary-50">
                                <input type="checkbox" wire:model="courseUnitIds" value="{{ $unit->id }}" class="size-4 accent-primary">
                                <span><strong>{{ $unit->code }}</strong> <span class="text-muted">{{ \Illuminate\Support\Str::limit($unit->name, 32) }}</span></span>
                            </label>
                        @endforeach
                    </div>
                    <flux:error name="courseUnitIds" />
                </fieldset>
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Simpan</flux:button>
                </div>
            </form>
        </flux:modal>

        <flux:modal name="term-form" class="w-full max-w-md">
            <form wire:submit="saveTerm" class="space-y-4">
                <h2 class="text-lg font-extrabold text-primary-900">{{ $termId ? 'Ubah semester' : 'Tambah semester' }}</h2>
                <flux:input wire:model="termName" label="Nama semester" placeholder="Ganjil 2027/2028" required maxlength="60" />
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input wire:model="termStartsOn" type="date" label="Mulai" required />
                    <flux:input wire:model="termEndsOn" type="date" label="Selesai" required />
                </div>
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Simpan</flux:button>
                </div>
            </form>
        </flux:modal>

        <flux:modal name="room-form" class="w-full max-w-lg">
            <form wire:submit="saveRoom" class="space-y-4">
                <h2 class="text-lg font-extrabold text-primary-900">{{ $roomId ? 'Ubah ruang' : 'Tambah ruang' }}</h2>
                <flux:input wire:model="roomName" label="Nama ruang" required maxlength="100" />
                <flux:input wire:model="roomZone" label="Zona / pemakaian (opsional)" placeholder="mis. Zona U-01, U-02" maxlength="200" />
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input wire:model.live.debounce.400ms="roomArea" label="Luas (m²)" inputmode="decimal" placeholder="50" />
                    <flux:input wire:model="roomCapacity" type="number" min="1" max="500" label="Kapasitas (orang)" required />
                </div>
                @if (is_numeric(str_replace(',', '.', $roomArea)) && (float) str_replace(',', '.', $roomArea) > 0)
                    <p class="-mt-2 text-sm text-ink-2">Menurut luasnya, ruang ini muat paling banyak <strong>{{ \App\Actions\Academic\SaveRoom::maxCapacity((float) str_replace(',', '.', $roomArea)) }} orang</strong>.</p>
                @endif
                <flux:textarea wire:model="roomNotes" label="Catatan (opsional)" rows="2" maxlength="1000" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Simpan</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
