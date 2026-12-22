<div>
    <x-ui.page-header :title="'RME '.$visit->visit_number" :back="route('sim.records', $workspace)" back-label="Daftar RME"
        description="Rekam medis elektronik latihan. Isi klinis berupa teks fiktif, bukan acuan medis.">
        <x-slot:actions>
            @if ($record)
                <x-ui.chip :tone="$record->status->color()" dot>{{ $record->status->label() }}</x-ui.chip>
                <x-ui.chip tone="gray">Versi {{ $record->version }}</x-ui.chip>
            @else
                <x-ui.chip tone="gray">Belum dibuat</x-ui.chip>
            @endif
            @if ($clinicalAllowed)
                @if ($can['check'])
                    <flux:button variant="outline" icon="clipboard-document-check" wire:click="openCheck">Cek kelengkapan</flux:button>
                    <flux:button variant="primary" icon="check-badge" wire:click="verifyRecord">Verifikasi</flux:button>
                @endif
                @if ($can['finalize'])
                    <flux:button variant="primary" icon="lock-closed" wire:click="finalizeRecord" wire:confirm="Finalisasi RME ini? Setelah final, isi hanya bisa dikoreksi lewat adendum.">Finalisasi</flux:button>
                @endif
                @if ($can['addendum'])
                    <flux:button variant="primary" icon="pencil-square" wire:click="openAddendum">Tambah adendum</flux:button>
                @endif
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            {{-- Identitas & kunjungan: boleh dilihat semua peran --}}
            <x-ui.card>
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <x-sim.patient :patient="$visit->patient" />
                    <div class="flex flex-wrap gap-2">
                        <x-ui.chip tone="gray">{{ $visit->visit_type->label() }}</x-ui.chip>
                        <x-ui.chip :tone="$visit->status->color()" dot>Kunjungan {{ mb_strtolower($visit->status->label()) }}</x-ui.chip>
                    </div>
                </div>
                <dl class="mt-5 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-4">
                    <div><dt class="text-xs text-muted">Unit</dt><dd class="font-semibold text-ink">{{ $visit->serviceUnit->name }}</dd></div>
                    <div><dt class="text-xs text-muted">Dokter (fiktif)</dt><dd class="text-ink">{{ $visit->doctor?->name ?? '–' }}</dd></div>
                    <div><dt class="text-xs text-muted">Tanggal pelayanan</dt><dd class="text-ink">{{ $visit->registered_at->translatedFormat('d M Y H:i') }}</dd></div>
                    <div><dt class="text-xs text-muted">Selesai / pulang</dt><dd class="text-ink">{{ $visit->finished_at?->translatedFormat('d M Y H:i') ?? '–' }}</dd></div>
                </dl>
            </x-ui.card>

            @if (! $clinicalAllowed)
                {{-- Uji kerahasiaan U-02: peran tanpa hak tidak melihat isi klinis --}}
                <x-ui.card>
                    <div class="flex flex-col items-center px-4 py-8 text-center">
                        <x-ui.image name="rme-terkunci" alt="" class="h-32 w-48 object-contain" width="192" height="128" />
                        <h2 class="mt-4 text-lg font-extrabold text-primary-900">Isi klinis terkunci untuk peran Anda</h2>
                        <p class="mt-1 max-w-md text-sm text-muted">Hanya Petugas Pelayanan, Petugas Rekam Medis, dan Petugas Pengodean yang boleh membuka isi klinis RME. Percobaan membuka halaman ini sudah tercatat di log akses.</p>
                    </div>
                </x-ui.card>
            @else
                {{-- Formulir RME --}}
                <x-ui.card>
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-extrabold text-primary-900">Formulir RME latihan</h2>
                            <p class="text-xs text-muted">
                                @if ($can['edit'])
                                    Isi sesuai paket kasus dari dosen. Simpan sebagai draf; Petugas Rekam Medis akan mengecek kelengkapannya.
                                @elseif ($record?->status === \App\Enums\MedicalRecordStatus::Final)
                                    Hanya-baca. RME sudah final, koreksi dilakukan lewat adendum.
                                @else
                                    Hanya-baca untuk peran Anda. Isi draf diubah oleh Petugas Pelayanan.
                                @endif
                            </p>
                        </div>
                        @if ($can['edit'] && $this->caseNote && blank($form['complaint'] ?? ''))
                            <flux:button size="sm" variant="ghost" icon="document-arrow-down" wire:click="fillFromCase">Isi anamnesis dari paket kasus</flux:button>
                        @endif
                    </div>

                    @if ($latestCheck && ! $latestCheck->is_complete && $record?->status === \App\Enums\MedicalRecordStatus::Draft)
                        <div class="mt-4 flex gap-3 rounded-xl bg-warning-bg p-3 text-sm text-warning-text">
                            <flux:icon.arrow-uturn-left class="mt-0.5 size-5 shrink-0" />
                            <div><strong>Dikembalikan untuk dilengkapi</strong> ({{ $latestCheck->checked_at->translatedFormat('d M H:i') }}): {{ $latestCheck->notes }}</div>
                        </div>
                    @endif

                    @if ($can['edit'])
                        <form wire:submit="saveDraft" class="mt-5 space-y-4">
                            @foreach ($fields as $key => $label)
                                @if ($key === 'provider_name')
                                    <flux:input wire:model="form.{{ $key }}" :label="$label" />
                                @else
                                    <flux:textarea wire:model="form.{{ $key }}" :label="$label" rows="2" />
                                @endif
                            @endforeach
                            <flux:checkbox wire:model="form.signed" :label="\App\Simulation\MedicalRecordForm::SIGNED_LABEL" />
                            <div class="flex justify-end">
                                <flux:button type="submit" variant="primary" icon="document-check">Simpan draf</flux:button>
                            </div>
                        </form>
                    @elseif ($record)
                        <dl class="mt-5 divide-y divide-line">
                            @foreach ($fields as $key => $label)
                                <div class="grid gap-1 py-3 sm:grid-cols-3 sm:gap-4">
                                    <dt class="text-sm text-muted">{{ $label }}</dt>
                                    <dd class="text-sm text-ink sm:col-span-2">
                                        @if (filled($record->field($key)))
                                            {{ $record->field($key) }}
                                        @else
                                            <span class="text-muted italic">(kosong)</span>
                                        @endif
                                    </dd>
                                </div>
                            @endforeach
                            <div class="grid gap-1 py-3 sm:grid-cols-3 sm:gap-4">
                                <dt class="text-sm text-muted">{{ \App\Simulation\MedicalRecordForm::SIGNED_LABEL }}</dt>
                                <dd class="text-sm text-ink sm:col-span-2">{{ $record->field('signed') ? 'Ya' : 'Tidak' }}</dd>
                            </div>
                        </dl>
                    @else
                        <x-ui.empty-state image="kosong-data" title="RME belum dibuat" description="RME dibuat oleh Petugas Pelayanan saat mengisi formulir pertama kali, setelah pasien mulai dilayani." />
                    @endif
                </x-ui.card>

                {{-- Kode diagnosis & tindakan --}}
                @if ($record)
                    <x-ui.card padding="p-0" class="overflow-hidden">
                        <div class="px-5 pt-5">
                            <h2 class="text-lg font-extrabold text-primary-900">Kode diagnosis & tindakan (latihan)</h2>
                            <p class="text-xs text-muted">Dipilih Petugas Pengodean dari daftar kode paket praktik, lalu diperiksa Petugas Rekam Medis. Diagnosis pertama otomatis menjadi diagnosis utama.</p>
                        </div>
                        @if ($record->codes->isEmpty())
                            <p class="px-5 py-6 text-sm text-muted">Belum ada kode.</p>
                        @else
                            <div class="mt-4 overflow-x-auto">
                                <table class="w-full text-left text-sm">
                                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                                        <tr><th class="px-5 py-2.5">Kode</th><th class="px-5 py-2.5">Keterangan</th><th class="px-5 py-2.5">Jenis</th><th class="px-5 py-2.5">Pemeriksaan</th><th class="px-5 py-2.5"><span class="sr-only">Tindakan</span></th></tr>
                                    </thead>
                                    <tbody class="divide-y divide-line">
                                        @foreach ($record->codes as $code)
                                            <tr wire:key="code-{{ $code->id }}">
                                                <td class="px-5 py-2.5 font-mono font-semibold whitespace-nowrap text-primary-700">{{ $code->referenceCode->code }}</td>
                                                <td class="px-5 py-2.5 text-ink">
                                                    {{ $code->referenceCode->description }}
                                                    @if ($code->is_primary)
                                                        <x-ui.chip tone="info" class="ml-1">Utama</x-ui.chip>
                                                    @endif
                                                </td>
                                                <td class="px-5 py-2.5 text-ink-2">{{ $code->kind->label() }}</td>
                                                <td class="px-5 py-2.5"><x-ui.chip :tone="$code->verification_status->color()" dot>{{ $code->verification_status->label() }}</x-ui.chip></td>
                                                <td class="px-5 py-2.5">
                                                    <div class="flex justify-end gap-1">
                                                        @if ($can['reviewCode'] && $code->verification_status === \App\Enums\VerificationStatus::Pending)
                                                            <flux:button size="sm" variant="primary" icon="check" wire:click="reviewCode({{ $code->id }}, true)">Terima</flux:button>
                                                            <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="reviewCode({{ $code->id }}, false)">Tolak</flux:button>
                                                        @endif
                                                        @if ($can['code'])
                                                            @if ($code->kind === \App\Enums\CodeKind::Diagnosis && ! $code->is_primary)
                                                                <flux:button size="sm" variant="ghost" icon="star" wire:click="makePrimary({{ $code->id }})">Jadikan utama</flux:button>
                                                            @endif
                                                            <flux:button size="sm" variant="ghost" icon="trash" wire:click="removeCode({{ $code->id }})" aria-label="Hapus kode {{ $code->referenceCode->code }}" />
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                        @if ($can['code'])
                            <form wire:submit="addCode" class="grid grid-cols-[minmax(0,1fr)_auto] items-end gap-3 border-t border-line bg-surface/60 px-5 py-4">
                                <flux:select wire:model="codeId" label="Tambah kode" placeholder="Pilih kode latihan" class="w-full min-w-0">
                                    @foreach ($this->referenceCodes as $ref)
                                        <flux:select.option :value="$ref->id">{{ $ref->code }} · {{ $ref->description }} ({{ $ref->system->codeKind()->label() }})</flux:select.option>
                                    @endforeach
                                </flux:select>
                                <flux:button type="submit" variant="primary" icon="plus">Tambah</flux:button>
                            </form>
                        @endif
                    </x-ui.card>
                @endif

                {{-- Hasil penunjang: teks fiktif dari paket data, dibaca di RME --}}
                <x-ui.card padding="p-0" class="overflow-hidden">
                    <div class="px-5 pt-5">
                        <h2 class="text-lg font-extrabold text-primary-900">Hasil penunjang</h2>
                        <p class="text-xs text-muted">Permintaan laboratorium, radiologi, atau farmasi pada kunjungan ini. Hasilnya teks latihan dari paket data dosen, bukan hasil pemeriksaan sungguhan.</p>
                    </div>
                    @if ($this->ancillaryOrders->isEmpty())
                        <p class="px-5 py-5 text-sm text-muted">Tidak ada permintaan penunjang pada kunjungan ini.</p>
                    @else
                        <ul class="mt-3 divide-y divide-line">
                            @foreach ($this->ancillaryOrders as $order)
                                <li class="px-5 py-3" wire:key="anc-{{ $order->id }}">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="text-sm font-semibold text-ink">{{ $order->serviceType->name }} <span class="font-normal text-muted">· {{ $order->serviceUnit->name }}</span></div>
                                        <x-ui.chip :tone="$order->status->color()" dot>{{ $order->status->label() }}</x-ui.chip>
                                    </div>
                                    <div class="mt-0.5 text-xs text-muted">Diminta {{ $order->requested_at->translatedFormat('d M Y H:i') }}@if ($order->completed_at) · selesai {{ $order->completed_at->translatedFormat('d M Y H:i') }}@endif</div>
                                    @if ($order->result_text)
                                        <p class="mt-2 rounded-lg bg-surface p-2.5 text-sm text-ink-2">{{ $order->result_text }}</p>
                                    @else
                                        <p class="mt-2 text-xs italic text-muted">Hasil belum tersedia.</p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-ui.card>

                {{-- Lampiran simulasi --}}
                @if ($record)
                    <x-ui.card padding="p-0" class="overflow-hidden">
                        <div class="px-5 pt-5">
                            <h2 class="text-lg font-extrabold text-primary-900">Lampiran simulasi</h2>
                            <p class="text-xs text-muted">Mis. hasil lab tiruan atau surat rujukan latihan dari paket dosen. Lampiran termasuk isi klinis: setiap kali dibuka tercatat di log akses.</p>
                        </div>
                        @if ($record->attachments->isEmpty())
                            <p class="px-5 py-5 text-sm text-muted">Belum ada lampiran.</p>
                        @else
                            <ul class="mt-3 divide-y divide-line">
                                @foreach ($record->attachments as $file)
                                    <li class="flex items-center gap-3 px-5 py-3" wire:key="att-{{ $file->id }}">
                                        <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-primary-50 text-primary-700">
                                            <flux:icon :name="$file->isImage() ? 'photo' : 'document-text'" variant="mini" />
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <a href="{{ route('sim.records.attachment', [$workspace, $file->id]) }}" target="_blank" class="block truncate text-sm font-semibold text-primary hover:underline">{{ $file->title }}</a>
                                            <div class="truncate text-xs text-muted">{{ $file->original_name }} · {{ $file->sizeLabel() }} · {{ $file->uploader?->name ?? '–' }}, {{ $file->created_at?->translatedFormat('d M Y H:i') }}</div>
                                        </div>
                                        @if ($can['attach'])
                                            <flux:button size="xs" variant="ghost" icon="trash" wire:click="removeAttachment({{ $file->id }})" wire:confirm="Hapus lampiran ini?" aria-label="Hapus lampiran" />
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                        @if ($can['attach'])
                            <form wire:submit="saveAttachment" class="grid gap-3 border-t border-line bg-surface/60 px-5 py-4 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] sm:items-start">
                                <flux:input wire:model="attachmentTitle" label="Judul lampiran" placeholder="mis. Hasil darah lengkap (tiruan)" />
                                <div>
                                    <flux:input type="file" wire:model="attachmentFile" label="Berkas (PDF/JPG/PNG, maks. 2 MB)" accept=".pdf,.jpg,.jpeg,.png" />
                                    <div wire:loading wire:target="attachmentFile" class="mt-1 text-xs text-muted">Mengunggah…</div>
                                </div>
                                <flux:button type="submit" variant="primary" icon="paper-clip" class="sm:mt-6" wire:loading.attr="disabled" wire:target="attachmentFile,saveAttachment">Lampirkan</flux:button>
                                <p class="text-xs text-warning-text sm:col-span-3">Unggah hanya dokumen fiktif. Jangan pernah mengunggah dokumen pasien nyata.</p>
                            </form>
                        @elseif ($record->status === \App\Enums\MedicalRecordStatus::Final)
                            <p class="border-t border-line px-5 py-3 text-xs text-muted">RME sudah final, jadi lampiran tidak bisa ditambah atau dihapus.</p>
                        @endif
                    </x-ui.card>
                @endif
            @endif
        </div>

        {{-- Kolom kanan --}}
        <div class="space-y-6">
            {{-- Alur status --}}
            <x-ui.card>
                <h2 class="font-bold text-ink">Alur RME</h2>
                @php
                    $steps = [
                        ['Draf diisi', $record?->created_at, 'Petugas Pelayanan'],
                        ['Dinyatakan lengkap', $record && ($record->status !== \App\Enums\MedicalRecordStatus::Draft || $latestCheck?->is_complete) ? ($latestCheck?->checked_at ?? $record->verified_at) : null, 'Petugas Rekam Medis'],
                        ['Terverifikasi', $record?->verified_at, 'Petugas Rekam Medis'],
                        ['Final', $record?->finalized_at, 'Petugas Rekam Medis'],
                    ];
                @endphp
                <ol class="mt-4 space-y-3">
                    @foreach ($steps as [$label, $time, $who])
                        <li class="flex gap-3">
                            <span @class(['mt-0.5 grid size-6 shrink-0 place-items-center rounded-full text-xs font-bold', 'bg-primary text-white' => $time, 'bg-zinc-100 text-muted' => ! $time])>
                                @if ($time) <flux:icon.check variant="micro" /> @else {{ $loop->iteration }} @endif
                            </span>
                            <div>
                                <div class="text-sm font-semibold {{ $time ? 'text-ink' : 'text-muted' }}">{{ $label }}</div>
                                <div class="text-xs text-muted">{{ $time ? $time->translatedFormat('d M Y H:i') : $who }}</div>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </x-ui.card>

            @if ($clinicalAllowed && $latestCheck)
                <x-ui.card>
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-bold text-ink">Cek kelengkapan terakhir</h2>
                        <x-ui.chip :tone="$latestCheck->is_complete ? 'success' : 'warning'" dot>{{ $latestCheck->is_complete ? 'Lengkap' : 'Dikembalikan' }}</x-ui.chip>
                    </div>
                    <p class="mt-1 text-xs text-muted">{{ $latestCheck->checked_at->translatedFormat('d M Y H:i') }} · {{ $latestCheck->checker?->name ?? 'Paket data' }}</p>
                    <ul class="mt-3 space-y-1.5 text-sm">
                        @foreach ($latestCheck->checklist as $key => $ok)
                            <li class="flex items-start gap-2">
                                @if ($ok)
                                    <flux:icon.check-circle variant="mini" class="mt-0.5 shrink-0 text-success" />
                                @else
                                    <flux:icon.x-circle variant="mini" class="mt-0.5 shrink-0 text-danger" />
                                @endif
                                <span class="text-ink-2">{{ \App\Simulation\MedicalRecordForm::CHECKLIST[$key] ?? $key }}</span>
                            </li>
                        @endforeach
                    </ul>
                    @if ($latestCheck->notes)
                        <p class="mt-3 rounded-lg bg-surface p-2 text-sm text-ink-2"><span class="text-xs font-semibold text-muted">Catatan:</span> {{ $latestCheck->notes }}</p>
                    @endif
                </x-ui.card>
            @endif

            @if ($clinicalAllowed && $record && $record->addenda->isNotEmpty())
                <x-ui.card>
                    <h2 class="font-bold text-ink">Riwayat adendum</h2>
                    <ol class="mt-3 space-y-4 border-l-2 border-primary-200 pl-4">
                        @foreach ($record->addenda as $addendum)
                            <li wire:key="add-{{ $addendum->id }}">
                                <div class="text-sm font-semibold text-ink">Versi {{ $addendum->version_number }}</div>
                                <div class="text-xs text-muted">{{ $addendum->created_at->translatedFormat('d M Y H:i') }} · {{ $addendum->author?->name }} sebagai {{ $addendum->author_sim_role?->label() }}</div>
                                <p class="mt-1 text-sm text-ink-2"><span class="font-semibold">Alasan:</span> {{ $addendum->reason }}</p>
                                <ul class="mt-2 space-y-1.5">
                                    @foreach ($addendum->changes as $key => $change)
                                        <li class="rounded-lg bg-surface p-2 text-xs">
                                            <div class="font-semibold text-ink-2">{{ \App\Simulation\MedicalRecordForm::label($key) }}</div>
                                            <div class="text-danger-text line-through">{{ is_bool($change['from']) ? ($change['from'] ? 'Ya' : 'Tidak') : ($change['from'] ?? '(kosong)') }}</div>
                                            <div class="text-success-text">{{ is_bool($change['to']) ? ($change['to'] ? 'Ya' : 'Tidak') : ($change['to'] ?? '(kosong)') }}</div>
                                        </li>
                                    @endforeach
                                </ul>
                            </li>
                        @endforeach
                    </ol>
                </x-ui.card>
            @endif

            @if ($record && ($clinicalAllowed || $this->accessLogs->isNotEmpty()))
                <x-ui.card>
                    <h2 class="font-bold text-ink">Log akses RME ini</h2>
                    <p class="text-xs text-muted">Setiap pembukaan isi klinis tercatat, termasuk yang ditolak.</p>
                    <ul class="mt-3 space-y-2">
                        @foreach ($this->accessLogs as $log)
                            <li class="flex items-start justify-between gap-2 text-xs" wire:key="log-{{ $log->id }}">
                                <div class="min-w-0">
                                    <div class="truncate font-semibold text-ink">{{ $log->user?->name ?? 'Tanpa nama' }}</div>
                                    <div class="text-muted">{{ $log->roleLabel() }} · {{ $log->action->label() }} · {{ $log->accessed_at->translatedFormat('d M H:i') }}</div>
                                </div>
                                <x-ui.chip :tone="$log->was_allowed ? 'success' : 'danger'">{{ $log->was_allowed ? 'Diizinkan' : 'Ditolak' }}</x-ui.chip>
                            </li>
                        @endforeach
                    </ul>
                </x-ui.card>
            @endif
        </div>
    </div>

    {{-- Cek kelengkapan (assembling) --}}
    <flux:modal name="check" class="w-full max-w-lg">
        <form wire:submit="submitCheck" class="space-y-4">
            <div>
                <h2 class="text-lg font-extrabold text-primary-900">Cek kelengkapan RME</h2>
                <p class="text-sm text-muted">Periksa formulir lalu centang butir yang <strong>sudah ada</strong>. Bila ada yang kurang, tulis catatan agar RME dikembalikan ke Petugas Pelayanan.</p>
            </div>
            <div class="space-y-2.5 rounded-xl border border-line p-4">
                @foreach ($checklist as $key => $label)
                    <flux:checkbox wire:model="marks.{{ $key }}" :label="$label" wire:key="mark-{{ $key }}" />
                @endforeach
            </div>
            <flux:textarea wire:model="checkNotes" label="Catatan kekurangan (wajib bila tidak lengkap)" rows="2" />
            <div class="flex justify-end gap-2"><flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close><flux:button type="submit" variant="primary">Simpan hasil cek</flux:button></div>
        </form>
    </flux:modal>

    {{-- Adendum --}}
    <flux:modal name="addendum" class="w-full max-w-2xl">
        <form wire:submit="submitAddendum" class="space-y-4">
            <div>
                <h2 class="text-lg font-extrabold text-primary-900">Tambah adendum</h2>
                <p class="text-sm text-muted">Ubah isian yang perlu dikoreksi. Isi lama tetap tersimpan sebagai versi {{ $record?->version }}, dan versi baru menjadi {{ ($record?->version ?? 0) + 1 }}.</p>
            </div>
            @foreach ($fields as $key => $label)
                @if ($key === 'provider_name')
                    <flux:input wire:model="form.{{ $key }}" :label="$label" />
                @else
                    <flux:textarea wire:model="form.{{ $key }}" :label="$label" rows="2" />
                @endif
            @endforeach
            <flux:checkbox wire:model="form.signed" :label="\App\Simulation\MedicalRecordForm::SIGNED_LABEL" />
            <flux:textarea wire:model="addendumReason" label="Alasan koreksi" rows="2" placeholder="mis. Rencana kontrol belum tertulis" />
            <div class="flex justify-end gap-2"><flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close><flux:button type="submit" variant="primary">Simpan adendum</flux:button></div>
        </form>
    </flux:modal>
</div>
