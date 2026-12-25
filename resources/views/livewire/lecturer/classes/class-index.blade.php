<div>
    <x-ui.page-header title="Kelas Praktikum" description="Satu kelas = satu mata kuliah + satu rombel di satu semester. Isi mahasiswanya, bagi kelompok, lalu jadwalkan sesi dari skenario.">
        <x-slot:actions>
            <flux:button variant="primary" icon="plus" wire:click="openCreate">Buat kelas</flux:button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-5 inline-flex flex-wrap rounded-xl bg-white p-1 ring-1 ring-line" role="tablist" aria-label="Saring menurut semester">
        @foreach ($this->terms as $term)
            @if ($term->is_active || ($termCounts[$term->id] ?? 0) > 0)
                <button type="button" role="tab" wire:click="$set('term', '{{ $term->id }}')" aria-selected="{{ $this->term === (string) $term->id ? 'true' : 'false' }}"
                    @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition duration-150', 'bg-primary-50 text-primary-700' => $this->term === (string) $term->id, 'text-muted hover:text-ink' => $this->term !== (string) $term->id])>
                    {{ $term->name }} @if ($term->is_active)<span class="sr-only">(semester aktif)</span>@endif
                    <span class="ml-1 text-xs font-medium opacity-70">{{ $termCounts[$term->id] ?? 0 }}</span>
                </button>
            @endif
        @endforeach
        <button type="button" role="tab" wire:click="$set('term', 'semua')" aria-selected="{{ $this->term === 'semua' ? 'true' : 'false' }}"
            @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition duration-150', 'bg-primary-50 text-primary-700' => $this->term === 'semua', 'text-muted hover:text-ink' => $this->term !== 'semua'])>
            Semua <span class="ml-1 text-xs font-medium opacity-70">{{ $termCounts->sum() }}</span>
        </button>
    </div>

    <div wire:loading.delay.class="opacity-60" wire:target="term" class="transition-opacity">
        @if ($classes->isEmpty())
            <x-ui.card>
                <x-ui.empty-state image="kosong-kelas" title="Belum ada kelas di semester ini"
                    description="Buat kelas untuk mata kuliah yang Anda ampu, lalu tambahkan mahasiswa dan bagi kelompok. Sesi praktikum dijadwalkan untuk kelas ini.">
                    <flux:button variant="primary" icon="plus" wire:click="openCreate">Buat kelas pertama</flux:button>
                </x-ui.empty-state>
            </x-ui.card>
        @else
            <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($classes as $class)
                    @php($progress = $class->sessions_count > 0 ? (int) round($class->finished_sessions_count / $class->sessions_count * 100) : 0)
                    <article wire:key="cls-{{ $class->id }}" class="card card-hover flex flex-col p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex flex-wrap gap-1.5">
                                @forelse ($class->course->units->sortBy('code') as $unit)
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-surface px-2 py-0.5 text-xs font-semibold text-ink-2 ring-1 ring-line">
                                        <span class="size-2 rounded-full" style="background: {{ $unit->color }}" aria-hidden="true"></span>{{ $unit->code }}
                                    </span>
                                @empty
                                    <span class="text-xs text-muted">Belum dipetakan ke unit</span>
                                @endforelse
                            </div>
                            @if ($class->academicTerm->is_active)
                                <x-ui.chip tone="success" dot>Semester aktif</x-ui.chip>
                            @else
                                <x-ui.chip>{{ $class->academicTerm->name }}</x-ui.chip>
                            @endif
                        </div>

                        <h2 class="mt-3 text-base font-bold leading-snug text-ink">
                            <a href="{{ route('lecturer.classes.show', $class) }}" wire:navigate class="hover:text-primary-700">{{ $class->course->code }} · Kelas {{ $class->name }}</a>
                        </h2>
                        <p class="mt-1 text-sm text-muted">{{ $class->course->name }}</p>

                        <dl class="mt-4 grid grid-cols-3 gap-2 text-center">
                            <div class="rounded-xl bg-surface px-2 py-2"><dt class="text-xs text-muted">Mahasiswa</dt><dd class="font-display text-lg font-extrabold text-ink">{{ $class->students_count }}</dd></div>
                            <div class="rounded-xl bg-surface px-2 py-2"><dt class="text-xs text-muted">Kelompok</dt><dd class="font-display text-lg font-extrabold text-ink">{{ $class->groups_count }}</dd></div>
                            <div class="rounded-xl bg-surface px-2 py-2"><dt class="text-xs text-muted">Sesi</dt><dd class="font-display text-lg font-extrabold text-ink">{{ $class->sessions_count }}</dd></div>
                        </dl>

                        <div class="mt-4">
                            <div class="flex justify-between text-xs text-muted"><span>Sesi selesai</span><span>{{ $class->finished_sessions_count }}/{{ $class->sessions_count }}</span></div>
                            <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-primary-50" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress }}" aria-label="Sesi selesai kelas {{ $class->name }}">
                                <div class="h-full rounded-full bg-primary" style="width: {{ $progress }}%"></div>
                            </div>
                        </div>

                        @if ($class->students_count === 0)
                            <p class="mt-4 rounded-xl bg-warning-bg px-3 py-2 text-xs text-warning-text">Kelas belum berisi mahasiswa.</p>
                        @elseif ($class->groups_count === 0)
                            <p class="mt-4 rounded-xl bg-primary-50 px-3 py-2 text-xs text-primary-700">Belum ada kelompok. Bagi kelompok untuk skenario mode kelompok.</p>
                        @endif

                        <div class="mt-auto pt-5"><div class="flex justify-end border-t border-line pt-4">
                            <flux:button size="sm" variant="primary" icon-trailing="arrow-right" :href="route('lecturer.classes.show', $class)" wire:navigate>Kelola</flux:button>
                        </div></div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>

    <flux:modal name="class-form" class="w-full max-w-lg">
        <form wire:submit="save" class="space-y-4">
            <div>
                <h2 class="text-lg font-extrabold text-primary-900">Buat kelas</h2>
                <p class="text-sm text-muted">Anda otomatis menjadi dosen pengampu kelas ini.</p>
            </div>
            <flux:select wire:model="courseId" label="Mata kuliah" placeholder="Pilih mata kuliah" required>
                @foreach ($this->courses as $course)
                    <flux:select.option value="{{ $course->id }}">{{ $course->code }} · {{ $course->name }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model="termId" label="Semester" placeholder="Pilih semester" required>
                @foreach ($this->terms as $term)
                    <flux:select.option value="{{ $term->id }}">{{ $term->name }}{{ $term->is_active ? ' (aktif)' : '' }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:input wire:model="name" label="Nama kelas (rombel)" placeholder="mis. 4A" description="Nama rombel seperti di jadwal kuliah." required maxlength="50" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Buat kelas</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
