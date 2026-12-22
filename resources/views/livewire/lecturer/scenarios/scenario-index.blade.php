<div>
    <x-ui.page-header title="Skenario" description="Susun skenario praktikum langkah demi langkah, lalu jadwalkan untuk kelas Anda.">
        <x-slot:actions>
            <flux:button variant="primary" icon="plus" :href="route('lecturer.scenarios.create')" wire:navigate>Buat skenario</flux:button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex rounded-xl bg-white p-1 ring-1 ring-line" role="tablist" aria-label="Kelompok skenario">
            @foreach (\App\Livewire\Lecturer\Scenarios\ScenarioIndex::TABS as $key => $label)
                <button type="button" role="tab" wire:click="setTab('{{ $key }}')" aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
                    @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition duration-150', 'bg-primary-50 text-primary-700' => $tab === $key, 'text-muted hover:text-ink' => $tab !== $key])>
                    {{ $label }} <span class="ml-1 text-xs font-medium opacity-70">{{ $counts[$key] }}</span>
                </button>
            @endforeach
        </div>
        <div class="w-full sm:w-72">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari judul atau mata kuliah" aria-label="Cari skenario" />
        </div>
    </div>

    <div wire:loading.delay.class="opacity-60" wire:target="setTab, search" class="transition-opacity">
        @if ($scenarios->isEmpty())
            <x-ui.card>
                @if ($tab === 'saya' && trim($search) === '')
                    <x-ui.empty-state image="kosong-skenario" title="Belum ada skenario" description="Skenario berisi briefing kasus, paket data, langkah tugas, dan rubrik. Mulai dari nol atau salin skenario terbit milik dosen lain.">
                        <flux:button variant="primary" icon="plus" :href="route('lecturer.scenarios.create')" wire:navigate>Buat skenario pertama</flux:button>
                    </x-ui.empty-state>
                @else
                    <x-ui.empty-state image="kosong-skenario" title="Tidak ada skenario yang cocok" description="{{ $tab === 'lain' ? 'Belum ada skenario terbit dari dosen lain, atau kata kunci tidak ditemukan.' : 'Coba kata kunci lain.' }}" />
                @endif
            </x-ui.card>
        @else
            <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($scenarios as $scenario)
                    @php($readiness = \App\Scenarios\ScenarioReadiness::for($scenario, fresh: false))
                    @php($mine = $scenario->owner_id === auth()->id())
                    <article wire:key="sc-{{ $scenario->id }}" class="card card-hover flex flex-col p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex flex-wrap gap-1.5">
                                @forelse ($scenario->units->sortBy('code') as $unit)
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-surface px-2 py-0.5 text-xs font-semibold text-ink-2 ring-1 ring-line">
                                        <span class="size-2 rounded-full" style="background: {{ $unit->color }}" aria-hidden="true"></span>{{ $unit->code }}
                                    </span>
                                @empty
                                    <span class="text-xs text-muted">Unit belum dipilih</span>
                                @endforelse
                            </div>
                            <x-ui.chip :tone="$scenario->status->color()" dot>{{ $scenario->status->label() }}</x-ui.chip>
                        </div>

                        <h2 class="mt-3 text-base font-bold leading-snug text-ink">
                            <a href="{{ route('lecturer.scenarios.show', $scenario) }}" wire:navigate class="hover:text-primary-700">{{ $scenario->title }}</a>
                        </h2>
                        <p class="mt-1 text-sm text-muted">{{ $scenario->course->code }} · {{ $scenario->course->name }}</p>
                        @unless ($mine)
                            <p class="mt-1 text-xs text-muted">Oleh {{ $scenario->owner?->name }}</p>
                        @endunless

                        <dl class="mt-4 grid grid-cols-2 gap-x-4 gap-y-2 text-sm text-ink-2">
                            <div class="flex items-center gap-2"><flux:icon.user-group variant="micro" class="text-primary-500" /><dt class="sr-only">Mode</dt><dd>{{ $scenario->mode->label() }}</dd></div>
                            <div class="flex items-center gap-2"><flux:icon.clock variant="micro" class="text-primary-500" /><dt class="sr-only">Durasi</dt><dd>{{ $scenario->duration_minutes }} menit</dd></div>
                            <div class="flex items-center gap-2"><flux:icon.list-bullet variant="micro" class="text-primary-500" /><dt class="sr-only">Langkah</dt><dd>{{ $scenario->steps->count() }} langkah</dd></div>
                            <div class="flex items-center gap-2"><flux:icon.calendar-days variant="micro" class="text-primary-500" /><dt class="sr-only">Sesi</dt><dd>{{ $scenario->sessions_count }} sesi</dd></div>
                        </dl>

                        @if ($mine && $scenario->status === \App\Enums\ScenarioStatus::Draft)
                            <div class="mt-4">
                                <div class="flex justify-between text-xs text-muted"><span>Kelengkapan</span><span>{{ $readiness->completedCount() }}/5 bagian</span></div>
                                <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-primary-50" role="progressbar" aria-valuemin="0" aria-valuemax="5" aria-valuenow="{{ $readiness->completedCount() }}" aria-label="Kelengkapan {{ $scenario->title }}">
                                    <div class="h-full rounded-full bg-primary" style="width: {{ $readiness->completedCount() * 20 }}%"></div>
                                </div>
                            </div>
                        @endif

                        <div class="mt-auto pt-5"><div class="flex items-center justify-between gap-2 border-t border-line pt-4">
                            @if ($mine)
                                @if ($scenario->status === \App\Enums\ScenarioStatus::Draft)
                                    <flux:button size="sm" variant="primary" icon="pencil-square" :href="route('lecturer.scenarios.edit', $scenario)" wire:navigate>Lanjutkan</flux:button>
                                @else
                                    <flux:button size="sm" variant="outline" icon="calendar-days" :href="route('lecturer.scenarios.edit', ['scenario' => $scenario, 'langkah' => 'jadwal'])" wire:navigate>Jadwalkan</flux:button>
                                @endif
                                <flux:dropdown position="bottom" align="end">
                                    <flux:button size="sm" variant="ghost" icon="ellipsis-horizontal" aria-label="Aksi lain untuk {{ $scenario->title }}" />
                                    <flux:menu>
                                        <flux:menu.item icon="eye" :href="route('lecturer.scenarios.show', $scenario)" wire:navigate>Pratinjau</flux:menu.item>
                                        <flux:menu.item icon="pencil-square" :href="route('lecturer.scenarios.edit', $scenario)" wire:navigate>Ubah</flux:menu.item>
                                        <flux:menu.item icon="document-duplicate" wire:click="duplicate({{ $scenario->id }})">Buat salinan</flux:menu.item>
                                        @if ($scenario->sessions_count === 0)
                                            <flux:menu.separator />
                                            <flux:menu.item icon="trash" variant="danger" wire:click="confirmDelete({{ $scenario->id }})">Hapus</flux:menu.item>
                                        @endif
                                    </flux:menu>
                                </flux:dropdown>
                            @else
                                <flux:button size="sm" variant="ghost" icon="eye" :href="route('lecturer.scenarios.show', $scenario)" wire:navigate>Pratinjau</flux:button>
                                <flux:button size="sm" variant="outline" icon="document-duplicate" wire:click="duplicate({{ $scenario->id }})">Salin ke skenario saya</flux:button>
                            @endif
                        </div></div>
                    </article>
                @endforeach
            </div>
            <div class="mt-6">{{ $scenarios->links() }}</div>
        @endif
    </div>

    <flux:modal name="delete-scenario" class="w-full max-w-md">
        <flux:heading size="lg">Hapus skenario?</flux:heading>
        <p class="mt-2 text-sm text-ink-2">Skenario <strong>{{ $deleting?->title }}</strong> akan dihapus dari daftar. Skenario yang sudah dijadwalkan tidak bisa dihapus.</p>
        <div class="mt-6 flex justify-end gap-2">
            <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
            <flux:button variant="danger" wire:click="delete">Ya, hapus</flux:button>
        </div>
    </flux:modal>
</div>
