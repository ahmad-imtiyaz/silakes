@php($class = $practicumClass)
<div>
    <x-ui.page-header :title="$class->course->code.' · Kelas '.$class->name" :back="$backRoute" back-label="Semua kelas"
        :description="$class->course->name.' · '.$class->academicTerm->name.' · Dosen: '.$class->lecturer->name">
        <x-slot:actions>
            @if ($canManage)
                <flux:button icon="document-text" :href="route('lecturer.scenarios.index')" wire:navigate>Jadwalkan sesi</flux:button>
                <flux:button icon="pencil-square" wire:click="openEdit">Ubah kelas</flux:button>
                <flux:dropdown position="bottom" align="end">
                    <flux:button icon="ellipsis-horizontal" aria-label="Aksi lain untuk kelas ini" />
                    <flux:menu>
                        <flux:menu.item icon="trash" variant="danger" wire:click="deleteClass"
                            wire:confirm="Hapus kelas {{ $class->course->code }} {{ $class->name }}? Daftar mahasiswa dan kelompoknya ikut hilang. Kelas yang sudah punya sesi tidak bisa dihapus.">Hapus kelas</flux:menu.item>
                    </flux:menu>
                </flux:dropdown>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @unless ($canManage)
        <div class="mb-6 flex items-start gap-3 rounded-2xl bg-primary-50 p-4 text-sm text-primary-700">
            <flux:icon.eye class="mt-0.5 size-5 shrink-0" />
            <p><strong>Mode lihat.</strong> Hanya dosen pengampu ({{ $class->lecturer->name }}) yang bisa mengubah mahasiswa dan kelompok kelas ini.</p>
        </div>
    @endunless

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Mahasiswa" :value="$this->roster->count()" icon="users" />
        <x-ui.stat label="Kelompok" :value="$this->groups->count()" icon="user-group" tone="teal" />
        <x-ui.stat label="Belum berkelompok" :value="$unassigned->count()" icon="user-minus" :tone="$unassigned->isEmpty() ? 'success' : 'warning'" />
        <x-ui.stat label="Sesi praktikum" :value="$this->sessions->count()" icon="calendar-days" tone="sky" />
    </div>

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex rounded-xl bg-white p-1 ring-1 ring-line" role="tablist" aria-label="Bagian kelas">
            @foreach (\App\Livewire\Lecturer\Classes\ClassShow::TABS as $key => $label)
                <button type="button" role="tab" wire:click="setTab('{{ $key }}')" aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
                    @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition duration-150', 'bg-primary-50 text-primary-700' => $tab === $key, 'text-muted hover:text-ink' => $tab !== $key])>
                    {{ $label }}
                </button>
            @endforeach
        </div>
        @if ($tab === 'mahasiswa')
            <div class="w-full sm:w-72">
                <flux:input wire:model.live.debounce.300ms="filter" icon="magnifying-glass" placeholder="Cari nama atau NIM di kelas ini" aria-label="Cari mahasiswa di kelas" />
            </div>
        @elseif ($tab === 'kelompok' && $canManage)
            <div class="flex flex-wrap gap-2">
                <flux:button icon="sparkles" wire:click="openGenerate">Bagi otomatis</flux:button>
                <flux:button variant="primary" icon="plus" wire:click="openGroupForm">Tambah kelompok</flux:button>
            </div>
        @elseif ($tab === 'nilai')
            <div class="flex flex-wrap gap-2">
                <flux:button icon="printer" :href="route($area.'.classes.grades.print', $class)" target="_blank">Cetak / PDF</flux:button>
                <flux:button icon="arrow-down-tray" :href="route($area.'.classes.grades.export', [$class, 'xlsx'])">Excel</flux:button>
                <flux:button variant="ghost" :href="route($area.'.classes.grades.export', [$class, 'csv'])">CSV</flux:button>
            </div>
        @endif
    </div>

    {{-- ===================== Mahasiswa ===================== --}}
    @if ($tab === 'mahasiswa')
        @if ($canManage)
            <x-ui.card class="mb-5">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="min-w-0 flex-1">
                        <h2 class="font-bold text-ink">Tambah mahasiswa</h2>
                        <p class="text-sm text-muted">Cari akun mahasiswa yang sudah dibuat Kepala Lab, lalu klik <strong>Tambah</strong>.</p>
                        <div class="mt-3 max-w-xl">
                            <flux:input wire:model.live.debounce.300ms="search" icon="user-plus" placeholder="Ketik nama, NIM, atau email (min. 2 huruf)" aria-label="Cari akun mahasiswa untuk ditambahkan" />
                        </div>
                    </div>
                    <flux:button icon="clipboard-document-list" wire:click="openBulk">Tempel daftar NIM</flux:button>
                </div>
                @if (mb_strlen(trim($search)) >= 2)
                    <div class="mt-3 max-w-xl overflow-hidden rounded-xl border border-line" wire:loading.class="opacity-60" wire:target="search">
                        @forelse ($this->candidates as $candidate)
                            <div wire:key="cand-{{ $candidate->id }}" class="flex items-center justify-between gap-3 border-b border-line px-3 py-2 last:border-0">
                                <div class="flex min-w-0 items-center gap-3">
                                    <x-ui.avatar :user="$candidate" size="size-8" />
                                    <div class="min-w-0"><div class="truncate text-sm font-semibold text-ink">{{ $candidate->name }}</div><div class="font-mono text-xs text-muted">{{ $candidate->nim }}</div></div>
                                </div>
                                <flux:button size="sm" variant="primary" icon="plus" wire:click="addStudent({{ $candidate->id }})">Tambah</flux:button>
                            </div>
                        @empty
                            <p class="px-3 py-3 text-sm text-muted">Tidak ada akun mahasiswa aktif yang cocok dan belum masuk kelas ini.</p>
                        @endforelse
                    </div>
                @endif
            </x-ui.card>
        @endif

        <x-ui.card padding="p-0" class="overflow-hidden">
            @if ($this->roster->isEmpty())
                <x-ui.empty-state image="kosong-kelas" title="Kelas belum berisi mahasiswa"
                    description="{{ $canManage ? 'Tambahkan mahasiswa lewat pencarian di atas atau tempel daftar NIM dari Excel/SIAKAD.' : 'Dosen pengampu belum menambahkan mahasiswa.' }}">
                    @if ($canManage)<flux:button variant="primary" icon="clipboard-document-list" wire:click="openBulk">Tempel daftar NIM</flux:button>@endif
                </x-ui.empty-state>
            @elseif ($this->students->isEmpty())
                <x-ui.empty-state title="Tidak ada yang cocok" description="Tidak ada mahasiswa di kelas ini dengan nama atau NIM tersebut." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="w-12 px-5 py-2.5">No</th>
                                <th class="px-5 py-2.5">Mahasiswa</th>
                                <th class="px-5 py-2.5">NIM</th>
                                <th class="px-5 py-2.5">Kelompok</th>
                                <th class="px-5 py-2.5">Hadir</th>
                                @if ($canManage)<th class="px-5 py-2.5"><span class="sr-only">Aksi</span></th>@endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($this->students as $student)
                                @php($current = $student->practicumGroups->first())
                                <tr wire:key="st-{{ $student->id }}" class="hover:bg-surface/60">
                                    <td class="px-5 py-2.5 text-muted">{{ $loop->iteration }}</td>
                                    <td class="px-5 py-2.5">
                                        <div class="flex items-center gap-3"><x-ui.avatar :user="$student" size="size-8" /><span class="font-semibold text-ink">{{ $student->name }}</span></div>
                                    </td>
                                    <td class="px-5 py-2.5 font-mono text-xs text-ink">{{ $student->nim }}</td>
                                    <td class="px-5 py-2.5">
                                        @if ($canManage)
                                            <select aria-label="Kelompok {{ $student->name }}" wire:change="moveStudent({{ $student->id }}, $event.target.value)"
                                                class="min-h-9 rounded-lg border border-line bg-white px-2 text-sm text-ink focus:border-primary focus:ring-2 focus:ring-primary-200">
                                                <option value="" @selected($current === null)>Belum berkelompok</option>
                                                @foreach ($this->groups as $group)
                                                    <option value="{{ $group->id }}" @selected($current?->id === $group->id)>{{ $group->name }}</option>
                                                @endforeach
                                            </select>
                                        @elseif ($current)
                                            {{ $current->name }}
                                        @else
                                            <span class="text-muted">Belum berkelompok</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-2.5 text-ink-2">{{ $this->attendanceCounts[$student->id] ?? 0 }}/{{ $this->sessions->count() }} sesi</td>
                                    @if ($canManage)
                                        <td class="px-5 py-2.5 text-right">
                                            <flux:button size="sm" variant="ghost" icon="user-minus" wire:click="removeStudent({{ $student->id }})"
                                                wire:confirm="Keluarkan {{ $student->name }} dari kelas ini? Mahasiswa yang sudah ikut sesi tidak bisa dikeluarkan.">Keluarkan</flux:button>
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

    {{-- ===================== Kelompok ===================== --}}
    @if ($tab === 'kelompok')
        <div class="mb-5 flex items-start gap-3 rounded-2xl bg-primary-50 p-4 text-sm text-primary-700">
            <flux:icon.information-circle class="mt-0.5 size-5 shrink-0" />
            <p>Perubahan kelompok berlaku untuk sesi yang <strong>disiapkan sesudahnya</strong>. Sesi yang sudah disiapkan tetap memakai susunan saat itu, sehingga nilai dan hasil kerja lama tidak tertukar. Kelompok kosong tidak ikut sesi.</p>
        </div>

        @if ($this->groups->isEmpty())
            <x-ui.card>
                <x-ui.empty-state image="kosong-kelas" title="Belum ada kelompok"
                    description="{{ $canManage ? 'Bagi seluruh mahasiswa otomatis (mis. 5 orang per kelompok) atau buat kelompok satu per satu.' : 'Dosen pengampu belum membentuk kelompok.' }}">
                    @if ($canManage)<flux:button variant="primary" icon="sparkles" wire:click="openGenerate">Bagi otomatis</flux:button>@endif
                </x-ui.empty-state>
            </x-ui.card>
        @else
            <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($this->groups as $group)
                    <x-ui.card wire:key="grp-{{ $group->id }}" padding="p-5" class="flex flex-col">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h3 class="font-bold text-ink">{{ $group->name }}</h3>
                                <p class="text-xs text-muted">{{ $group->members->count() }} anggota</p>
                            </div>
                            <div class="flex items-center gap-1">
                                @if ($group->workspaces_count > 0)
                                    <x-ui.chip tone="info">Dipakai {{ $group->workspaces_count }} sesi</x-ui.chip>
                                @endif
                                @if ($canManage)
                                    <flux:dropdown position="bottom" align="end">
                                        <flux:button size="sm" variant="ghost" icon="ellipsis-horizontal" aria-label="Aksi untuk {{ $group->name }}" />
                                        <flux:menu>
                                            <flux:menu.item icon="pencil-square" wire:click="openGroupForm({{ $group->id }})">Ganti nama</flux:menu.item>
                                            <flux:menu.item icon="trash" variant="danger" wire:click="deleteGroup({{ $group->id }})"
                                                wire:confirm="Hapus {{ $group->name }}? Anggotanya menjadi belum berkelompok.">Hapus kelompok</flux:menu.item>
                                        </flux:menu>
                                    </flux:dropdown>
                                @endif
                            </div>
                        </div>
                        @if ($group->members->isEmpty())
                            <p class="mt-4 rounded-xl border border-dashed border-line px-3 py-4 text-center text-sm text-muted">Belum ada anggota. Pindahkan mahasiswa dari tab Mahasiswa atau kartu "Belum berkelompok".</p>
                        @else
                            <ul class="mt-4 space-y-2">
                                @foreach ($group->members as $member)
                                    <li wire:key="gm-{{ $group->id }}-{{ $member->id }}" class="flex items-center justify-between gap-2">
                                        <div class="flex min-w-0 items-center gap-2.5">
                                            <x-ui.avatar :user="$member" size="size-8" />
                                            <div class="min-w-0"><div class="truncate text-sm font-semibold text-ink">{{ $member->name }}</div><div class="font-mono text-xs text-muted">{{ $member->nim }}</div></div>
                                        </div>
                                        @if ($canManage)
                                            <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="ungroup({{ $member->id }})" aria-label="Keluarkan {{ $member->name }} dari {{ $group->name }}" />
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </x-ui.card>
                @endforeach

                @if ($unassigned->isNotEmpty())
                    <x-ui.card padding="p-5" class="border-warning/40 bg-warning-bg/40">
                        <h3 class="font-bold text-warning-text">Belum berkelompok</h3>
                        <p class="text-xs text-warning-text">{{ $unassigned->count() }} mahasiswa tidak ikut sesi mode kelompok sampai dimasukkan ke kelompok.</p>
                        <ul class="mt-4 space-y-2">
                            @foreach ($unassigned as $student)
                                <li wire:key="un-{{ $student->id }}" class="flex items-center justify-between gap-2">
                                    <div class="min-w-0"><div class="truncate text-sm font-semibold text-ink">{{ $student->name }}</div><div class="font-mono text-xs text-muted">{{ $student->nim }}</div></div>
                                    @if ($canManage)
                                        <select aria-label="Masukkan {{ $student->name }} ke kelompok" wire:change="moveStudent({{ $student->id }}, $event.target.value)"
                                            class="min-h-9 rounded-lg border border-line bg-white px-2 text-sm text-ink focus:border-primary focus:ring-2 focus:ring-primary-200">
                                            <option value="">Pilih kelompok</option>
                                            @foreach ($this->groups as $group)
                                                <option value="{{ $group->id }}">{{ $group->name }}</option>
                                            @endforeach
                                        </select>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </x-ui.card>
                @endif
            </div>
        @endif
    @endif

    {{-- ===================== Sesi ===================== --}}
    @if ($tab === 'sesi')
        <x-ui.card padding="p-0" class="overflow-hidden">
            @if ($this->sessions->isEmpty())
                <x-ui.empty-state image="kosong-skenario" title="Belum ada sesi untuk kelas ini"
                    description="Sesi dijadwalkan dari skenario yang sudah terbit: buka Skenario › pilih skenario › langkah Jadwal & Kelompok.">
                    @if ($canManage)<flux:button variant="primary" icon="document-text" :href="route('lecturer.scenarios.index')" wire:navigate>Ke Skenario</flux:button>@endif
                </x-ui.empty-state>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5">Jadwal</th>
                                <th class="px-5 py-2.5">Skenario</th>
                                <th class="px-5 py-2.5">Ruang</th>
                                <th class="px-5 py-2.5">Status</th>
                                <th class="px-5 py-2.5">Hadir</th>
                                @if ($canManage)<th class="px-5 py-2.5"><span class="sr-only">Aksi</span></th>@endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($this->sessions as $session)
                                <tr wire:key="ses-{{ $session->id }}" class="hover:bg-surface/60">
                                    <td class="px-5 py-2.5 whitespace-nowrap text-ink">{{ $session->starts_at->translatedFormat('d M Y') }}<div class="text-xs text-muted">{{ $session->starts_at->format('H:i') }}–{{ $session->ends_at->format('H:i') }}</div></td>
                                    <td class="px-5 py-2.5 font-semibold text-ink">{{ $session->scenario->title }}</td>
                                    <td class="px-5 py-2.5 text-ink-2">{{ $session->room?->name ?? '–' }}</td>
                                    <td class="px-5 py-2.5"><x-ui.chip :tone="$session->status->color()" dot>{{ $session->status->label() }}</x-ui.chip></td>
                                    <td class="px-5 py-2.5 text-ink-2">{{ $session->attendances_count }}/{{ $this->roster->count() }}</td>
                                    @if ($canManage)
                                        <td class="px-5 py-2.5 text-right"><flux:button size="sm" variant="ghost" icon-trailing="arrow-right" :href="route('lecturer.sessions.show', $session)" wire:navigate>Buka</flux:button></td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>
    @endif

    {{-- ===================== Nilai & CPMK ===================== --}}
    @if ($tab === 'nilai')
        @php($recap = $this->gradeRecap)
        @php($n = fn ($v) => \App\Grading\GradeRecap::number($v))
        <div class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.stat label="Mahasiswa dinilai" :value="$recap->stats['graded_students'].' / '.$recap->stats['students']" icon="users" />
            <x-ui.stat label="Sesi dinilai" :value="$recap->stats['graded_sessions'].' / '.$recap->stats['sessions']" icon="calendar-days" tone="teal" hint="Sesi dengan minimal satu hasil kerja dinilai" />
            <x-ui.stat label="Rata-rata kelas" :value="$n($recap->stats['average'])" icon="chart-bar" tone="sky" hint="Rata-rata nilai praktikum mahasiswa" />
            <x-ui.stat label="Tertinggi · terendah" :value="$n($recap->stats['max']).' · '.$n($recap->stats['min'])" icon="arrows-up-down" tone="warning" />
        </div>
        <x-ui.card>
            @if ($recap->sessions->isEmpty())
                <x-ui.empty-state image="kosong-nilai" title="Belum ada nilai untuk kelas ini"
                    description="Rekap nilai & CPMK terisi setelah sesi praktikum kelas ini berjalan dan hasil kerja kelompok dinilai dengan rubrik." />
            @else
                @if ($recap->stats['graded_students'] === 0)
                    <p class="mb-5 flex items-start gap-2 rounded-xl bg-sky-bg p-3 text-sm text-ink-2"><flux:icon.information-circle variant="mini" class="mt-0.5 shrink-0 text-sky" /> Belum ada hasil kerja yang dinilai. Nilai muncul di sini setelah {{ $canManage ? 'Anda menilai hasil kerja di menu Penilaian' : 'dosen pengampu menilai hasil kerja' }}.</p>
                @endif
                @include('grading._class-recap', ['recap' => $recap])
            @endif
        </x-ui.card>
    @endif

    @if ($canManage)
        {{-- Ubah kelas --}}
        <flux:modal name="class-form" class="w-full max-w-lg">
            <form wire:submit="saveClass" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Ubah kelas</h2>
                    <p class="text-sm text-muted">Mata kuliah dan semester terkunci setelah kelas punya sesi.</p>
                </div>
                <flux:select wire:model="courseId" label="Mata kuliah" required>
                    @foreach ($courses as $course)
                        <flux:select.option value="{{ $course->id }}">{{ $course->code }} · {{ $course->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model="termId" label="Semester" required>
                    @foreach ($terms as $term)
                        <flux:select.option value="{{ $term->id }}">{{ $term->name }}{{ $term->is_active ? ' (aktif)' : '' }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="name" label="Nama kelas (rombel)" required maxlength="50" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Simpan perubahan</flux:button>
                </div>
            </form>
        </flux:modal>

        {{-- Tempel daftar NIM --}}
        <flux:modal name="bulk-add" class="w-full max-w-lg">
            <div class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Tempel daftar NIM</h2>
                    <p class="text-sm text-muted">Salin kolom NIM dari Excel atau SIAKAD, lalu tempel di sini. Boleh dipisah baris baru, koma, atau spasi. Email juga bisa.</p>
                </div>
                @if ($bulkResult)
                    <div class="space-y-2 rounded-2xl bg-surface p-4 text-sm">
                        <p class="font-semibold text-success-text">{{ count($bulkResult['added']) }} mahasiswa ditambahkan.</p>
                        @if ($bulkResult['already'] !== [])
                            <p class="text-ink-2">{{ count($bulkResult['already']) }} sudah ada di kelas: {{ implode(', ', $bulkResult['already']) }}.</p>
                        @endif
                        @if ($bulkResult['skipped'] !== [])
                            <div class="text-danger-text">
                                <p class="font-semibold">{{ count($bulkResult['skipped']) }} dilewati:</p>
                                <ul class="mt-1 list-inside list-disc">
                                    @foreach ($bulkResult['skipped'] as $row)
                                        <li><span class="font-mono">{{ $row['value'] }}</span>: {{ $row['reason'] }}</li>
                                    @endforeach
                                </ul>
                                <p class="mt-1 text-xs text-muted">Akun yang belum ada dibuat dulu oleh Kepala Lab di menu Pengguna.</p>
                            </div>
                        @endif
                    </div>
                @endif
                <form wire:submit="addBulk" class="space-y-4">
                    <flux:textarea wire:model="bulk" rows="6" label="NIM atau email" placeholder="9926010001&#10;9926010002&#10;9926010003" />
                    <div class="flex justify-end gap-2">
                        <flux:modal.close><flux:button variant="ghost">Tutup</flux:button></flux:modal.close>
                        <flux:button type="submit" variant="primary" icon="user-plus">Tambahkan</flux:button>
                    </div>
                </form>
            </div>
        </flux:modal>

        {{-- Tambah / ganti nama kelompok --}}
        <flux:modal name="group-form" class="w-full max-w-md">
            <form wire:submit="saveGroup" class="space-y-4">
                <h2 class="text-lg font-extrabold text-primary-900">{{ $editingGroupId ? 'Ganti nama kelompok' : 'Tambah kelompok' }}</h2>
                <flux:input wire:model="groupName" label="Nama kelompok" required maxlength="50" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Simpan</flux:button>
                </div>
            </form>
        </flux:modal>

        {{-- Bagi otomatis --}}
        <flux:modal name="generate-groups" class="w-full max-w-md">
            <form wire:submit="generate" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Bagi kelompok otomatis</h2>
                    <p class="text-sm text-muted">{{ $this->roster->count() }} mahasiswa dibagi rata. Bila tidak habis dibagi, sebagian kelompok kurang satu orang.</p>
                </div>
                <flux:input type="number" wire:model.live="size" label="Anggota per kelompok" min="{{ \App\Actions\Classes\GenerateGroups::MIN_SIZE }}" max="{{ \App\Actions\Classes\GenerateGroups::MAX_SIZE }}" required />
                @if ((int) $size >= \App\Actions\Classes\GenerateGroups::MIN_SIZE && $this->roster->count() > 0)
                    <p class="-mt-2 text-sm text-ink-2">Hasilnya ± <strong>{{ (int) ceil($this->roster->count() / max(1, (int) $size)) }} kelompok</strong>.</p>
                @endif
                <flux:radio.group wire:model="order" label="Urutan pembagian">
                    <flux:radio value="name" label="Urut nama (abjad)" />
                    <flux:radio value="random" label="Acak" />
                </flux:radio.group>
                @if ($this->groups->isNotEmpty())
                    <p class="rounded-xl bg-warning-bg p-3 text-sm text-warning-text">Susunan kelompok yang sekarang akan <strong>diganti</strong>. Kelompok yang sudah dipakai sesi tidak dihapus, hanya dikosongkan atau diisi ulang.</p>
                @endif
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary" icon="sparkles">Bagi sekarang</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
