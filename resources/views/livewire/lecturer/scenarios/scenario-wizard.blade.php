@php
    $scenario = $this->scenario;
    $readiness = $this->readiness;
    $locked = $this->locked;
    $keys = array_keys($stepLabels);
    $position = array_search($step, $keys, true);
    $tips = [
        'identitas' => [
            'Tiap skenario wajib menautkan CPMK, sehingga nilai bisa direkap per capaian pembelajaran.',
            'Mode kelompok: satu ruang simulasi per kelompok. Mode individu: satu ruang per mahasiswa.',
        ],
        'briefing' => [
            'Tulis kasus dengan bahasa sederhana: siapa pasiennya, apa yang terjadi, apa yang perlu diperhatikan.',
            'Lampiran (SOP, formulir, lembar kasus) bisa diunduh mahasiswa di halaman praktikum.',
        ],
        'data' => [
            'Paket data disalin ke setiap ruang simulasi saat sesi disiapkan. Semua data fiktif dan berlabel simulasi.',
            'Jebakan adalah kesalahan yang sengaja ditanam agar mahasiswa terlatih teliti.',
        ],
        'langkah' => [
            'Langkah tugas menjadi checklist mahasiswa di halaman praktikum.',
            'Peran yang dipilih dibagikan otomatis saat sesi disiapkan. Anda masih bisa mengubahnya per mahasiswa.',
        ],
        'rubrik' => [
            'Skala skor 1–4 (Panduan Bab 6.4). Nilai akhir = jumlah (skor ÷ 4 × bobot).',
            'Contoh: skor 3, 2, 4, 4 dengan bobot 30/30/20/20 menghasilkan 77,5.',
        ],
        'jadwal' => [
            'Sesi baru berstatus Direncanakan. Pada hari praktik, buka Sesi Praktikum → Kelola untuk menyiapkan ruang simulasi.',
            'Kapasitas ruang mengikuti standar 2,5 m² per mahasiswa (Panduan Bab 3.2).',
        ],
    ];
@endphp

<div>
    <x-ui.page-header :title="$scenario?->title ?? 'Skenario Baru'" :back="route('lecturer.scenarios.index')" back-label="Daftar skenario"
        :description="$scenario ? $scenario->course->code.' · '.$scenario->course->name : 'Isi identitas skenario dulu. Langkah berikutnya terbuka setelah draf tersimpan.'">
        <x-slot:actions>
            @if ($scenario)
                <x-ui.chip :tone="$scenario->status->color()" dot>{{ $scenario->status->label() }}</x-ui.chip>
                <flux:button variant="ghost" icon="eye" :href="route('lecturer.scenarios.show', $scenario)" wire:navigate>Pratinjau</flux:button>
            @endif
            @unless ($locked)
                @if ($step !== 'jadwal')
                    <flux:button variant="outline" icon="bookmark" wire:click="save(false)">Simpan draf</flux:button>
                @endif
                @if (! $published)
                    <flux:button variant="primary" icon="paper-airplane" wire:click="confirmPublish" :disabled="! $scenario">Terbitkan</flux:button>
                @endif
            @endunless
        </x-slot:actions>
    </x-ui.page-header>

    @if ($locked)
        <div class="mb-6 flex flex-wrap items-center gap-4 rounded-2xl border border-warning/30 bg-warning-bg px-5 py-4" role="status">
            <flux:icon.lock-closed class="size-6 shrink-0 text-warning-text" />
            <div class="min-w-0 flex-1 text-sm text-warning-text">
                <p class="font-semibold">Isi skenario ini dikunci</p>
                <p>Skenario sudah dipakai sesi yang disiapkan atau berjalan, sehingga langkah, rubrik, dan paket datanya tidak boleh berubah. Anda tetap bisa menjadwalkan sesi baru. Untuk versi revisi, buat salinan.</p>
            </div>
            <flux:button variant="outline" icon="document-duplicate" wire:click="duplicate">Buat salinan</flux:button>
        </div>
    @endif

    {{-- Langkah wizard --}}
    <nav aria-label="Langkah wizard skenario" class="card mb-6 p-2">
        <ol class="grid grid-cols-2 gap-1 sm:grid-cols-3 xl:grid-cols-6">
            @foreach ($stepLabels as $key => $label)
                @php($current = $step === $key)
                @php($complete = $readiness?->isComplete($key) ?? false)
                <li>
                    <button type="button" wire:click="goTo('{{ $key }}')" @disabled(! $scenario && $key !== 'identitas') @if ($current) aria-current="step" @endif
                        @class([
                            'flex min-h-11 w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left text-sm transition duration-150 disabled:cursor-not-allowed disabled:opacity-50',
                            'bg-primary-50 ring-1 ring-primary-200' => $current,
                            'hover:bg-surface' => ! $current,
                        ])>
                        <span @class([
                            'grid size-7 shrink-0 place-items-center rounded-full text-xs font-bold',
                            'bg-primary text-white' => $current,
                            'bg-success text-white' => ! $current && $complete,
                            'bg-zinc-100 text-muted' => ! $current && ! $complete,
                        ])>
                            @if ($complete && ! $current) <flux:icon.check variant="micro" /> @else {{ $loop->iteration }} @endif
                        </span>
                        <span @class(['font-semibold leading-tight', 'text-primary-700' => $current, 'text-ink-2' => ! $current])>{{ $label }}</span>
                    </button>
                </li>
            @endforeach
        </ol>
    </nav>

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_300px]">
        <x-ui.card class="min-w-0">
          <div x-data="{ changed: $wire.entangle('dirty') }"
            @if ($step !== 'jadwal') x-on:input="if (! $event.target.matches('[type=file]')) changed = true" x-on:change="if (! $event.target.matches('[type=file]')) changed = true" @endif>
            <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-primary-700">Langkah {{ $position + 1 }} dari 6</p>
                    <h2 class="mt-1 text-xl font-extrabold text-primary-900">{{ $stepLabels[$step] }}</h2>
                </div>
                <div wire:loading.flex wire:target="save, goTo, confirmPublish" class="items-center gap-2 text-sm text-muted">
                    <flux:icon.arrow-path variant="micro" class="animate-spin" /> Menyimpan…
                </div>
                <span x-show="changed" x-cloak wire:loading.remove wire:target="save, goTo, confirmPublish"><x-ui.chip tone="warning">Belum disimpan</x-ui.chip></span>
            </div>

            @if ($step !== 'jadwal')
                <fieldset @disabled($locked) class="min-w-0">
                    <legend class="sr-only">{{ $stepLabels[$step] }}</legend>

                    @if ($step === 'identitas')
                        <div class="grid gap-5">
                            <flux:input wire:model="title" label="Judul skenario" placeholder="mis. Registrasi pasien rawat jalan peserta JKN" maxlength="160" />

                            <flux:select wire:model.live="courseId" label="Mata kuliah" placeholder="Pilih mata kuliah">
                                @foreach ($this->courses as $course)
                                    <flux:select.option :value="$course->id">{{ $course->code }} · {{ $course->name }}</flux:select.option>
                                @endforeach
                            </flux:select>

                            <flux:field>
                                <flux:label>Unit praktik</flux:label>
                                <flux:description>Skenario boleh lintas unit. Unit yang modulnya belum tersedia tidak ditampilkan.</flux:description>
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($this->units as $unit)
                                        <label class="flex min-h-10 cursor-pointer items-center gap-2 rounded-xl border border-line px-3 text-sm hover:border-primary-200 has-checked:border-primary has-checked:bg-primary-50">
                                            <input type="checkbox" wire:model="unitIds" value="{{ $unit->id }}" class="size-4 accent-primary">
                                            <span class="size-2 rounded-full" style="background: {{ $unit->color }}" aria-hidden="true"></span>
                                            <span><span class="font-semibold">{{ $unit->code }}</span> {{ \Illuminate\Support\Str::limit($unit->name, 34) }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                <flux:error name="unitIds" />
                            </flux:field>

                            <flux:field>
                                <flux:label>CPMK yang dilatih</flux:label>
                                @if ($courseId === '')
                                    <p class="rounded-xl bg-surface px-4 py-3 text-sm text-muted">Pilih mata kuliah dulu.</p>
                                @elseif ($this->courseCpmks->isEmpty())
                                    <p class="rounded-xl bg-warning-bg px-4 py-3 text-sm text-warning-text">Mata kuliah ini belum punya CPMK. Minta Kepala Lab menambahkannya agar skenario bisa diterbitkan.</p>
                                @else
                                    <div class="grid gap-2">
                                        @foreach ($this->courseCpmks as $cpmk)
                                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-line px-3 py-2.5 text-sm hover:border-primary-200 has-checked:border-primary has-checked:bg-primary-50">
                                                <input type="checkbox" wire:model="cpmkIds" value="{{ $cpmk->id }}" class="mt-0.5 size-4 shrink-0 accent-primary">
                                                <span><span class="font-semibold text-primary-700">{{ $cpmk->code }}</span> {{ $cpmk->description }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                @endif
                                <flux:error name="cpmkIds" />
                            </flux:field>

                            <div class="grid gap-5 sm:grid-cols-3">
                                <flux:select wire:model="mode" label="Mode">
                                    @foreach ($modes as $option)
                                        <flux:select.option :value="$option->value">{{ $option->label() }}</flux:select.option>
                                    @endforeach
                                </flux:select>
                                <flux:input type="number" wire:model="duration" label="Durasi (menit)" min="30" max="480" step="10" />
                                <flux:select wire:model="type" label="Jenis">
                                    @foreach ($types as $option)
                                        <flux:select.option :value="$option->value">{{ $option->label() }}</flux:select.option>
                                    @endforeach
                                </flux:select>
                            </div>

                            <flux:textarea wire:model="objective" label="Tujuan praktik" rows="3" placeholder="Mahasiswa mampu …" />
                        </div>
                    @endif

                    @if ($step === 'briefing')
                        <div x-data="{ tab: 'tulis' }" class="grid gap-5">
                            <div>
                                <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                                    <label for="briefing" class="text-sm font-medium text-ink">Briefing kasus</label>
                                    <div class="inline-flex rounded-lg bg-surface p-1 text-sm" role="tablist">
                                        <button type="button" role="tab" x-on:click="tab = 'tulis'" :aria-selected="tab === 'tulis'" :class="tab === 'tulis' ? 'bg-white shadow-sm text-primary-700' : 'text-muted'" class="min-h-8 rounded-md px-3 font-medium">Tulis</button>
                                        <button type="button" role="tab" x-on:click="tab = 'pratinjau'; $wire.$refresh()" :aria-selected="tab === 'pratinjau'" :class="tab === 'pratinjau' ? 'bg-white shadow-sm text-primary-700' : 'text-muted'" class="min-h-8 rounded-md px-3 font-medium">Pratinjau</button>
                                    </div>
                                </div>
                                <div x-show="tab === 'tulis'">
                                    <textarea id="briefing" wire:model="briefing" rows="12" maxlength="{{ \App\Actions\Scenarios\SaveScenarioBriefing::MAX_LENGTH }}" placeholder="**Kasus.** Ibu A datang ke Poli Umum …&#10;&#10;**Yang perlu diperhatikan:**&#10;- …"
                                        class="block w-full rounded-lg border border-line bg-white px-3 py-2 font-mono text-sm leading-relaxed text-ink shadow-xs focus:outline-hidden focus:ring-2 focus:ring-primary-200 focus:ring-offset-1 disabled:bg-surface"></textarea>
                                    <p class="mt-2 text-xs text-muted">Format: <code class="rounded bg-surface px-1">**tebal**</code> · baris diawali <code class="rounded bg-surface px-1">- </code> untuk daftar · <code class="rounded bg-surface px-1">1. </code> untuk daftar bernomor · baris kosong untuk paragraf baru.</p>
                                </div>
                                <div x-show="tab === 'pratinjau'" x-cloak class="min-h-40 rounded-lg border border-line bg-surface/60 px-4 py-3">
                                    @if (blank($briefing))
                                        <p class="text-sm text-muted">Belum ada isi.</p>
                                    @else
                                        <div class="md text-sm text-ink-2">{{ $briefingPreview }}</div>
                                    @endif
                                </div>
                                <flux:error name="briefing" />
                            </div>

                            <div>
                                <p class="text-sm font-medium text-ink">Lampiran <span class="font-normal text-muted">(opsional, maks. 5 berkas · 10 MB)</span></p>
                                <ul class="mt-2 grid gap-2">
                                    @foreach ($scenario?->attachments ?? [] as $attachment)
                                        <li wire:key="att-{{ $attachment->id }}" class="flex items-center gap-3 rounded-xl border border-line px-3 py-2 text-sm">
                                            <flux:icon.paper-clip variant="mini" class="text-primary-500" />
                                            <a href="{{ route('scenarios.attachment', $attachment) }}" class="min-w-0 flex-1 truncate font-medium text-primary hover:text-primary-700">{{ $attachment->original_name }}</a>
                                            @unless ($locked)
                                                <flux:button size="sm" variant="ghost" icon="trash" wire:click="removeAttachment({{ $attachment->id }})" aria-label="Hapus lampiran {{ $attachment->original_name }}" />
                                            @endunless
                                        </li>
                                    @endforeach
                                </ul>
                                @if (! $locked && ($scenario?->attachments->count() ?? 0) < \App\Actions\Scenarios\AddScenarioAttachment::MAX_FILES)
                                    <label class="mt-2 flex min-h-16 cursor-pointer items-center justify-center gap-2 rounded-xl border-2 border-dashed border-primary-200 bg-primary-50/50 px-4 text-sm font-medium text-primary-700 hover:bg-primary-50">
                                        <flux:icon.arrow-up-tray variant="mini" />
                                        <span wire:loading.remove wire:target="upload">Unggah SOP, formulir, atau lembar kasus (PDF, Word, Excel, PowerPoint, JPG, PNG)</span>
                                        <span wire:loading wire:target="upload">Mengunggah…</span>
                                        <input type="file" wire:model="upload" class="sr-only" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png">
                                    </label>
                                @endif
                                <flux:error name="upload" />
                            </div>
                        </div>
                    @endif

                    @if ($step === 'data')
                        <div class="grid gap-3" role="radiogroup" aria-label="Paket data simulasi">
                            @foreach ($this->datasets as $dataset)
                                @php($payload = $dataset->payload ?? [])
                                <label wire:key="ds-{{ $dataset->id }}" class="block cursor-pointer rounded-2xl border border-line p-4 transition duration-150 hover:border-primary-200 has-checked:border-primary has-checked:bg-primary-50/60 has-checked:ring-1 has-checked:ring-primary-200">
                                    <div class="flex items-start gap-4">
                                        <input type="radio" wire:model="datasetId" value="{{ $dataset->id }}" class="mt-1 size-4 shrink-0 accent-primary">
                                        @if ($dataset->facility_type === \App\Enums\FacilityType::Hospital)
                                            <x-ui.image name="fasilitas-rs" alt="" class="hidden h-16 w-24 shrink-0 rounded-lg object-cover sm:block" width="96" height="64" />
                                        @endif
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="font-bold text-ink">{{ $dataset->name }}</span>
                                                <x-ui.chip tone="info">{{ $dataset->facility_type->label() }}</x-ui.chip>
                                                <x-ui.chip>{{ $dataset->source->label() }}</x-ui.chip>
                                            </div>
                                            <dl class="mt-2 flex flex-wrap gap-x-5 gap-y-1 text-sm text-ink-2">
                                                <div><dt class="inline text-muted">Pasien</dt> <dd class="inline font-semibold">{{ count($payload['patients'] ?? []) }}</dd></div>
                                                <div><dt class="inline text-muted">Unit layanan</dt> <dd class="inline font-semibold">{{ count($payload['service_units'] ?? []) }}</dd></div>
                                                <div><dt class="inline text-muted">Tempat tidur</dt> <dd class="inline font-semibold">{{ count($payload['beds'] ?? []) }}</dd></div>
                                                <div><dt class="inline text-muted">Pegawai</dt> <dd class="inline font-semibold">{{ count($payload['employees'] ?? []) }}</dd></div>
                                                <div><dt class="inline text-muted">Tarif</dt> <dd class="inline font-semibold">{{ count($payload['tariffs'] ?? []) }}</dd></div>
                                                <div><dt class="inline text-muted">Riwayat kunjungan</dt> <dd class="inline font-semibold">{{ count($payload['record_history'] ?? []) + count($payload['bulk_history'] ?? []) }}</dd></div>
                                            </dl>
                                            @if (! empty($dataset->traps))
                                                <details class="mt-2 text-sm">
                                                    <summary class="cursor-pointer font-medium text-primary-700">{{ count($dataset->traps) }} jebakan untuk latihan (hanya terlihat dosen)</summary>
                                                    <ul class="mt-2 list-disc space-y-1 pl-5 text-ink-2">
                                                        @foreach ($dataset->traps as $trap)
                                                            <li><span class="font-semibold">{{ $trap['unit'] ?? '' }}</span> {{ $trap['message'] ?? '' }}</li>
                                                        @endforeach
                                                    </ul>
                                                </details>
                                            @endif
                                        </div>
                                    </div>
                                </label>
                            @endforeach
                            <flux:error name="datasetId" />
                        </div>
                    @endif

                    @if ($step === 'langkah')
                        <div class="grid gap-6">
                            <div>
                                <p class="text-sm font-medium text-ink">Langkah tugas</p>
                                <p class="text-sm text-muted">Urutkan sesuai alur kerja. Pilih peran bila langkah itu dikerjakan petugas tertentu.</p>
                                <ol class="mt-3 grid gap-3">
                                    @forelse ($steps as $i => $item)
                                        <li wire:key="step-{{ $item['id'] ?? 'baru' }}-{{ $i }}" class="flex gap-3 rounded-xl border border-line bg-white p-3">
                                            <span class="mt-1 grid size-7 shrink-0 place-items-center rounded-full bg-primary-50 text-xs font-bold text-primary-700">{{ $i + 1 }}</span>
                                            <div class="grid min-w-0 flex-1 gap-2 md:grid-cols-[minmax(0,1fr)_200px]">
                                                <div>
                                                    <flux:textarea wire:model="steps.{{ $i }}.instruction" rows="auto" resize="none" placeholder="mis. Daftarkan 3 pasien baru" aria-label="Instruksi langkah {{ $i + 1 }}" />
                                                    <flux:error name="steps.{{ $i }}.instruction" />
                                                </div>
                                                <flux:select wire:model="steps.{{ $i }}.role" aria-label="Peran langkah {{ $i + 1 }}">
                                                    <flux:select.option value="">Semua anggota</flux:select.option>
                                                    @foreach ($rolesByUnit as $unitCode => $unitRoles)
                                                        @foreach ($unitRoles as $role)
                                                            <flux:select.option :value="$role->value">{{ $unitCode }} · {{ $role->label() }}</flux:select.option>
                                                        @endforeach
                                                    @endforeach
                                                </flux:select>
                                            </div>
                                            @unless ($locked)
                                                <div class="flex shrink-0 items-start gap-0.5">
                                                    <flux:button size="sm" variant="ghost" icon="chevron-up" wire:click="moveStep({{ $i }}, -1)" :disabled="$i === 0" aria-label="Naikkan langkah {{ $i + 1 }}" />
                                                    <flux:button size="sm" variant="ghost" icon="chevron-down" wire:click="moveStep({{ $i }}, 1)" :disabled="$loop->last" aria-label="Turunkan langkah {{ $i + 1 }}" />
                                                    <flux:button size="sm" variant="ghost" icon="trash" wire:click="removeStep({{ $i }})" aria-label="Hapus langkah {{ $i + 1 }}" />
                                                </div>
                                            @endunless
                                        </li>
                                    @empty
                                        <li class="rounded-xl border border-dashed border-line px-4 py-6 text-center text-sm text-muted">Belum ada langkah. Klik <strong>Tambah langkah</strong>.</li>
                                    @endforelse
                                </ol>
                                @unless ($locked)
                                    <flux:button class="mt-3" variant="outline" icon="plus" wire:click="addStep">Tambah langkah</flux:button>
                                @endunless
                                <flux:error name="steps" :deep="false" />
                            </div>

                            <div>
                                <p class="text-sm font-medium text-ink">Peran simulasi yang dibutuhkan</p>
                                <p class="text-sm text-muted">Dibagikan ke anggota saat sesi disiapkan. Peran yang dipakai di langkah otomatis ikut terpilih saat disimpan.</p>
                                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                    @foreach ($rolesByUnit as $unitCode => $unitRoles)
                                        <div class="rounded-xl bg-surface p-3">
                                            <p class="text-xs font-bold uppercase tracking-wide text-muted">{{ $unitCode }}</p>
                                            <div class="mt-2 grid gap-1.5">
                                                @foreach ($unitRoles as $role)
                                                    <label class="flex min-h-9 cursor-pointer items-center gap-2 rounded-lg bg-white px-3 text-sm ring-1 ring-line hover:ring-primary-200 has-checked:bg-primary-50 has-checked:ring-primary">
                                                        <input type="checkbox" wire:model="roles" value="{{ $role->value }}" class="size-4 accent-primary">
                                                        {{ $role->label() }}
                                                    </label>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                <flux:error name="roles" />
                            </div>
                        </div>
                    @endif

                    @if ($step === 'rubrik')
                        <div class="grid gap-6">
                            @unless ($locked)
                                <div>
                                    <p class="text-sm font-medium text-ink">Mulai dari templat</p>
                                    <div class="mt-2 flex flex-wrap gap-2">
                                        @forelse ($this->templates as $template)
                                            <button type="button" wire:click="useTemplate({{ $template->id }})" class="flex min-h-11 items-center gap-2 rounded-xl border border-line bg-white px-3 py-2 text-left text-sm transition duration-150 hover:border-primary-200 hover:bg-primary-50">
                                                <flux:icon.clipboard-document-list variant="mini" class="text-primary-500" />
                                                <span>
                                                    <span class="block font-semibold text-ink">{{ $template->name }}</span>
                                                    <span class="block text-xs text-muted">{{ $template->criteria->count() }} kriteria · {{ $template->owner?->name }}</span>
                                                </span>
                                            </button>
                                        @empty
                                            <p class="text-sm text-muted">Belum ada templat. Susun kriteria di bawah, lalu centang "Simpan juga sebagai templat".</p>
                                        @endforelse
                                    </div>
                                </div>
                            @endunless

                            <div>
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <p class="text-sm font-medium text-ink">Kriteria penilaian <span class="font-normal text-muted">· skala 1–4</span></p>
                                    <span @class(['inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-sm font-semibold', 'bg-success-bg text-success-text' => $weightTotal === 100, 'bg-warning-bg text-warning-text' => $weightTotal !== 100])>
                                        @if ($weightTotal === 100) <flux:icon.check-circle variant="micro" /> @else <flux:icon.exclamation-triangle variant="micro" /> @endif
                                        Total bobot {{ $weightTotal }}%
                                    </span>
                                </div>
                                <flux:error name="criteria" :deep="false" />

                                <div class="mt-3 grid gap-4">
                                    @forelse ($criteria as $i => $criterion)
                                        <div wire:key="crit-{{ $i }}" class="rounded-2xl border border-line p-4">
                                            <div class="flex items-start gap-3">
                                                <span class="mt-2 grid size-7 shrink-0 place-items-center rounded-full bg-primary-50 text-xs font-bold text-primary-700">{{ $i + 1 }}</span>
                                                <div class="grid min-w-0 flex-1 gap-3 sm:grid-cols-[minmax(0,1fr)_120px]">
                                                    <div>
                                                        <flux:input wire:model="criteria.{{ $i }}.name" placeholder="mis. Ketepatan prosedur administrasi" aria-label="Nama kriteria {{ $i + 1 }}" />
                                                        <flux:error name="criteria.{{ $i }}.name" />
                                                    </div>
                                                    <div>
                                                        <flux:input type="number" wire:model.live.debounce.400ms="criteria.{{ $i }}.weight" min="1" max="100" aria-label="Bobot kriteria {{ $i + 1 }} dalam persen" placeholder="Bobot %" />
                                                        <flux:error name="criteria.{{ $i }}.weight" />
                                                    </div>
                                                </div>
                                                @unless ($locked)
                                                    <flux:button size="sm" variant="ghost" icon="trash" class="mt-1" wire:click="removeCriterion({{ $i }})" aria-label="Hapus kriteria {{ $i + 1 }}" />
                                                @endunless
                                            </div>
                                            <div class="mt-3 grid gap-2 sm:grid-cols-2 xl:grid-cols-4">
                                                @foreach ([1 => 'Belum memenuhi', 2 => 'Cukup', 3 => 'Baik', 4 => 'Sangat baik'] as $score => $hint)
                                                    <div>
                                                        <label for="lvl-{{ $i }}-{{ $score }}" class="mb-1 block text-xs font-semibold text-muted">Skor {{ $score }} · {{ $hint }}</label>
                                                        <textarea id="lvl-{{ $i }}-{{ $score }}" wire:model="criteria.{{ $i }}.levels.{{ $score }}" rows="3"
                                                            class="block min-h-24 w-full resize-none rounded-lg border border-line bg-white px-2.5 py-2 text-sm text-ink shadow-xs field-sizing-content focus:outline-hidden focus:ring-2 focus:ring-primary-200 disabled:bg-surface"></textarea>
                                                        <flux:error name="criteria.{{ $i }}.levels.{{ $score }}" />
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @empty
                                        <div class="rounded-2xl border border-dashed border-line px-4 py-8 text-center text-sm text-muted">Belum ada kriteria. Pilih templat di atas atau klik <strong>Tambah kriteria</strong>.</div>
                                    @endforelse
                                </div>

                                @unless ($locked)
                                    <flux:button class="mt-3" variant="outline" icon="plus" wire:click="addCriterion">Tambah kriteria</flux:button>

                                    <div class="mt-5 rounded-xl bg-surface p-4">
                                        <flux:checkbox wire:model.live="saveAsTemplate" label="Simpan juga sebagai templat" description="Templat bisa dipakai lagi untuk skenario lain." />
                                        @if ($saveAsTemplate)
                                            <div class="mt-3 max-w-md">
                                                <flux:input wire:model="templateName" label="Nama templat" placeholder="mis. Rubrik Prosedur Administrasi" />
                                            </div>
                                        @endif
                                    </div>
                                @endunless
                            </div>
                        </div>
                    @endif
                </fieldset>
            @else
                {{-- 6 · Jadwal & Kelompok --}}
                @if (! $published)
                    <div class="flex flex-col items-center gap-3 rounded-2xl bg-surface px-6 py-10 text-center">
                        <flux:icon.calendar-days class="size-10 text-primary-300" />
                        <p class="font-semibold text-ink">Terbitkan skenario dulu</p>
                        <p class="max-w-md text-sm text-muted">Sesi hanya bisa dijadwalkan untuk skenario yang sudah terbit, agar mahasiswa tidak mengerjakan skenario setengah jadi.</p>
                        <flux:button variant="primary" icon="paper-airplane" wire:click="confirmPublish">Terbitkan</flux:button>
                    </div>
                @else
                    @if ($this->classes->isEmpty())
                        <x-ui.empty-state image="kosong-kelas" title="Belum ada kelas untuk mata kuliah ini" description="Anda belum mengampu kelas {{ $scenario->course->code }}. Buat kelasnya di menu Kelas, tambahkan mahasiswa, lalu kembali ke sini.">
                            <flux:button variant="primary" icon="user-group" :href="route('lecturer.classes.index')" wire:navigate>Buat kelas</flux:button>
                        </x-ui.empty-state>
                    @else
                        <form wire:submit="schedule" class="grid gap-5">
                            <div class="grid gap-5 sm:grid-cols-2">
                                <flux:select wire:model.live="classId" label="Kelas" placeholder="Pilih kelas">
                                    @foreach ($this->classes as $class)
                                        <flux:select.option :value="$class->id">{{ $class->name }} · {{ $class->academicTerm?->name }} ({{ $class->students_count }} mahasiswa)</flux:select.option>
                                    @endforeach
                                </flux:select>
                                <flux:select wire:model="roomId" label="Ruang" placeholder="Pilih ruang">
                                    <flux:select.option value="">Tanpa ruang (daring/lainnya)</flux:select.option>
                                    @foreach ($this->rooms as $room)
                                        <flux:select.option :value="$room->id">{{ $room->name }} · kapasitas {{ $room->capacity }}</flux:select.option>
                                    @endforeach
                                </flux:select>
                            </div>

                            @if ($selectedClass)
                                <div class="rounded-xl bg-surface p-4 text-sm">
                                    <p class="font-semibold text-ink">{{ $selectedClass->name }}: {{ $selectedClass->students_count }} mahasiswa</p>
                                    @if ($scenario->mode === \App\Enums\ScenarioMode::Group)
                                        @php($filled = $selectedClass->groups->where('members_count', '>', 0))
                                        @if ($filled->isEmpty())
                                            <p class="mt-1 text-warning-text">Kelas ini belum punya kelompok. Sesi bisa dijadwalkan, tetapi baru bisa disiapkan setelah kelompok dibentuk di <a href="{{ route('lecturer.classes.show', ['practicumClass' => $selectedClass->id, 'tab' => 'kelompok']) }}" wire:navigate class="font-semibold underline">halaman kelas</a>.</p>
                                        @else
                                            <ul class="mt-2 flex flex-wrap gap-2">
                                                @foreach ($filled as $group)
                                                    <li class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1 ring-1 ring-line"><flux:icon.user-group variant="micro" class="text-primary-500" /> {{ $group->name }} · {{ $group->members_count }} anggota</li>
                                                @endforeach
                                            </ul>
                                            <p class="mt-2 text-muted">Mode kelompok: tiap kelompok mendapat satu ruang simulasi.</p>
                                        @endif
                                    @else
                                        <p class="mt-1 text-muted">Mode individu: tiap mahasiswa mendapat satu ruang simulasi.</p>
                                    @endif
                                </div>
                            @endif

                            <div class="grid gap-5 sm:grid-cols-3">
                                <flux:input type="date" wire:model="date" label="Tanggal" min="{{ now()->format('Y-m-d') }}" />
                                <flux:input type="time" wire:model.live="startTime" label="Jam mulai" />
                                <flux:input type="time" wire:model="endTime" label="Jam selesai" />
                            </div>
                            <p class="-mt-2 text-xs text-muted">Jam selesai otomatis mengikuti durasi skenario ({{ $scenario->duration_minutes }} menit), tetapi boleh diubah.</p>

                            <div class="flex justify-end">
                                <flux:button type="submit" variant="primary" icon="calendar-days">Jadwalkan sesi</flux:button>
                            </div>
                        </form>
                    @endif

                    <div class="mt-8">
                        <h3 class="text-sm font-bold uppercase tracking-wide text-primary-700">Sesi terjadwal</h3>
                        @if ($this->sessions->isEmpty())
                            <p class="mt-2 rounded-xl border border-dashed border-line px-4 py-6 text-center text-sm text-muted">Belum ada sesi untuk skenario ini.</p>
                        @else
                            <ul class="mt-3 divide-y divide-line rounded-xl border border-line">
                                @foreach ($this->sessions as $session)
                                    <li wire:key="ses-{{ $session->id }}" class="flex flex-wrap items-center gap-3 px-4 py-3 text-sm">
                                        <div class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary-50 text-center leading-none text-primary-700">
                                            <span class="text-base font-extrabold">{{ $session->starts_at->format('d') }}</span>
                                            <span class="text-[10px] font-semibold uppercase">{{ $session->starts_at->translatedFormat('M') }}</span>
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="font-semibold text-ink">{{ $session->practicumClass->course->code }} {{ $session->practicumClass->name }}</p>
                                            <p class="text-muted">{{ $session->starts_at->translatedFormat('l') }}, {{ $session->starts_at->format('H:i') }}–{{ $session->ends_at->format('H:i') }} · {{ $session->room?->name ?? 'Tanpa ruang' }}</p>
                                        </div>
                                        <x-ui.chip :tone="$session->status->color()" dot>{{ $session->status->label() }}</x-ui.chip>
                                        <flux:button size="sm" variant="ghost" :href="route('lecturer.sessions.show', $session)" wire:navigate icon:trailing="chevron-right">Kelola</flux:button>
                                        @if ($session->status === \App\Enums\SessionStatus::Planned)
                                            <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="confirmCancel({{ $session->id }})">Batalkan</flux:button>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endif
            @endif

            {{-- Navigasi bawah --}}
            <div class="mt-8 flex flex-wrap items-center justify-between gap-3 border-t border-line pt-5">
                @if ($position > 0)
                    <flux:button variant="ghost" icon="arrow-left" wire:click="back">Sebelumnya</flux:button>
                @else
                    <span></span>
                @endif
                @if ($step !== 'jadwal')
                    @if ($locked)
                        <flux:button variant="primary" icon:trailing="arrow-right" wire:click="goTo('{{ $keys[$position + 1] }}')">Berikutnya</flux:button>
                    @else
                        <flux:button variant="primary" icon:trailing="arrow-right" wire:click="save(true)">{{ $scenario ? 'Simpan & lanjut' : 'Simpan draf & lanjut' }}</flux:button>
                    @endif
                @elseif ($published && ! $this->sessions->isEmpty())
                    <flux:button variant="primary" :href="route('lecturer.sessions.index')" wire:navigate icon:trailing="arrow-right">Ke Sesi Praktikum</flux:button>
                @endif
            </div>
          </div>
        </x-ui.card>

        {{-- Panel samping --}}
        <aside class="grid gap-4 lg:sticky lg:top-6">
            <x-ui.card padding="p-0" class="overflow-hidden">
                <x-ui.image name="skenario-wizard" alt="Ilustrasi menyusun skenario langkah demi langkah" class="h-auto w-full" width="280" height="160" />
                <div class="p-5">
                    <p class="text-sm font-bold text-ink">Kelengkapan</p>
                    @if ($readiness)
                        <p class="text-xs text-muted">{{ $readiness->completedCount() }} dari 5 bagian wajib lengkap</p>
                        <div class="mt-2 h-2 overflow-hidden rounded-full bg-primary-50" role="progressbar" aria-valuemin="0" aria-valuemax="5" aria-valuenow="{{ $readiness->completedCount() }}" aria-label="Kelengkapan skenario">
                            <div class="h-full rounded-full bg-primary transition-all duration-300" style="width: {{ $readiness->completedCount() * 20 }}%"></div>
                        </div>
                        <ul class="mt-4 grid gap-2.5 text-sm">
                            @foreach ($stepLabels as $key => $label)
                                @php($ok = $readiness->isComplete($key))
                                <li class="flex gap-2">
                                    @if ($ok)
                                        <flux:icon.check-circle variant="mini" class="mt-0.5 shrink-0 text-success" />
                                    @else
                                        <flux:icon.minus-circle variant="mini" class="mt-0.5 shrink-0 {{ $key === 'jadwal' ? 'text-zinc-300' : 'text-warning' }}" />
                                    @endif
                                    <div class="min-w-0">
                                        <span @class(['font-medium', 'text-ink' => $ok, 'text-ink-2' => ! $ok])>{{ $label }}</span>
                                        @if ($key === 'jadwal')<span class="text-xs text-muted"> (opsional)</span>@endif
                                        @unless ($ok || $key === 'jadwal')
                                            <ul class="mt-0.5 text-xs text-muted">
                                                @foreach ($readiness->issuesFor($key) as $issue)
                                                    <li>{{ $issue }}</li>
                                                @endforeach
                                            </ul>
                                        @endunless
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-1 text-sm text-muted">Simpan identitas untuk membuat draf. Kelengkapan tiap langkah akan tampil di sini.</p>
                    @endif
                </div>
            </x-ui.card>

            <x-ui.card>
                <p class="flex items-center gap-2 text-sm font-bold text-ink"><flux:icon.light-bulb variant="mini" class="text-warning" /> Penjelasan</p>
                <ul class="mt-2 grid gap-2 text-sm text-ink-2">
                    @foreach ($tips[$step] as $tip)
                        <li class="flex gap-2"><span class="mt-2 size-1.5 shrink-0 rounded-full bg-primary-300"></span>{{ $tip }}</li>
                    @endforeach
                </ul>
                @if ($published && ! $locked && $scenario?->sessions_count === 0)
                    <flux:button class="mt-4 w-full" size="sm" variant="ghost" icon="arrow-uturn-left" wire:click="unpublish">Kembalikan ke draf</flux:button>
                @endif
            </x-ui.card>
        </aside>
    </div>

    <flux:modal name="publish-scenario" class="w-full max-w-lg">
        @php($issues = $readiness?->publishIssues() ?? [])
        @if ($issues === [])
            <div class="flex items-start gap-4">
                <span class="grid size-11 shrink-0 place-items-center rounded-full bg-success-bg text-success-text"><flux:icon.paper-airplane /></span>
                <div>
                    <flux:heading size="lg">Terbitkan skenario?</flux:heading>
                    <p class="mt-2 text-sm text-ink-2">Setelah terbit, skenario bisa dijadwalkan untuk kelas dan dilihat dosen lain untuk disalin. Isinya masih bisa diubah sampai sesi pertama disiapkan.</p>
                </div>
            </div>
            <div class="mt-6 flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button variant="primary" wire:click="publish">Ya, terbitkan</flux:button>
            </div>
        @else
            <flux:heading size="lg">Skenario belum lengkap</flux:heading>
            <p class="mt-2 text-sm text-ink-2">Lengkapi bagian berikut dulu:</p>
            <ul class="mt-3 grid gap-2">
                @foreach (\App\Scenarios\ScenarioReadiness::REQUIRED as $key)
                    @foreach ($readiness?->issuesFor($key) ?? [] as $issue)
                        <li class="flex items-start gap-2 rounded-lg bg-warning-bg px-3 py-2 text-sm text-warning-text">
                            <flux:icon.exclamation-triangle variant="micro" class="mt-0.5 shrink-0" />
                            <span class="flex-1"><span class="font-semibold">{{ $stepLabels[$key] }}:</span> {{ $issue }}</span>
                        </li>
                    @endforeach
                @endforeach
            </ul>
            <div class="mt-6 flex justify-end">
                <flux:modal.close><flux:button variant="primary">Mengerti</flux:button></flux:modal.close>
            </div>
        @endif
    </flux:modal>

    <flux:modal name="cancel-session" class="w-full max-w-md">
        <flux:heading size="lg">Batalkan jadwal sesi?</flux:heading>
        <p class="mt-2 text-sm text-ink-2">Jadwal dihapus dari daftar Sesi Praktikum. Skenario tidak berubah dan bisa dijadwalkan lagi.</p>
        <div class="mt-6 flex justify-end gap-2">
            <flux:modal.close><flux:button variant="ghost">Tidak</flux:button></flux:modal.close>
            <flux:button variant="danger" wire:click="cancelSession">Ya, batalkan</flux:button>
        </div>
    </flux:modal>
</div>
