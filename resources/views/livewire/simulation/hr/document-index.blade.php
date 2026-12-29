<div>
    <x-ui.page-header title="Dokumen & Kompetensi" description="Register dokumen pegawai (kontrak, ijazah, sertifikat, STR, SIP, izin lain) beserta verifikasinya. Dokumen yang punya tanggal akhir diberi pengingat bila sudah kedaluwarsa atau segera berakhir.">
        <x-slot:actions>
            <flux:button icon="printer" :href="route('sim.hr.documents.print', [$workspace, 'saringan' => $filter, 'unit' => $unit, 'jenis' => $type])" target="_blank">
                {{ match ($filter) { 'pengingat' => 'Cetak daftar pengingat', 'wajib' => 'Cetak dokumen wajib belum ada', 'menunggu' => 'Cetak daftar menunggu', default => 'Cetak register' } }}
            </flux:button>
            @if ($canManageDocuments)
                <flux:button variant="primary" icon="document-plus" wire:click="openDocumentForm">Catat dokumen</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Kedaluwarsa" :value="$stats['expired']" icon="exclamation-triangle" tone="danger" hint="Dokumen terkini pegawai aktif" />
        <x-ui.stat label="Segera berakhir" :value="$stats['expiring']" icon="clock" tone="warning" :hint="'Dalam '.$settings->reminderDays.' hari'" />
        <x-ui.stat label="Menunggu verifikasi" :value="$stats['pending']" icon="shield-exclamation" tone="sky" />
        <x-ui.stat label="Pegawai dengan dokumen wajib belum ada" :value="$stats['missing']" icon="document-minus" tone="teal" />
    </div>

    <div class="mb-4 flex flex-wrap items-center gap-3">
        <div class="inline-flex flex-wrap rounded-xl border border-line bg-white p-1" role="tablist" aria-label="Saringan dokumen">
            @foreach ($filters as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $filter === $key ? 'true' : 'false' }}" wire:click="$set('filter', '{{ $key }}')"
                    @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $filter === $key, 'text-ink-2 hover:bg-primary-50' => $filter !== $key])>
                    {{ $label }}
                </button>
            @endforeach
        </div>
    </div>

    <div class="mb-4 flex flex-wrap items-center gap-3">
        <div class="w-64"><flux:input wire:model.live.debounce.400ms="search" icon="magnifying-glass" placeholder="Cari pegawai atau nomor dokumen" aria-label="Cari dokumen" /></div>
        <div class="w-56">
            <flux:select wire:model.live="unit" aria-label="Unit">
                <flux:select.option value="">Semua unit</flux:select.option>
                @foreach ($units as $option)
                    <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
        @if ($filter !== 'wajib')
            <div class="w-48">
                <flux:select wire:model.live="type" aria-label="Jenis dokumen">
                    <flux:select.option value="">Semua jenis</flux:select.option>
                    @foreach ($types as $option)
                        <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
        @endif
    </div>

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
        @if ($filter === 'wajib')
            @if ($missingRows->isEmpty())
                <x-ui.empty-state title="Semua dokumen wajib sudah tercatat" description="Tidak ada pegawai aktif yang kekurangan dokumen wajib sesuai profesi dan hubungan kerjanya." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr><th class="px-5 py-2.5">Pegawai</th><th class="px-4 py-2.5">Profesi &amp; hubungan kerja</th><th class="px-4 py-2.5">Unit</th><th class="px-5 py-2.5">Dokumen wajib belum ada</th></tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($missingRows as $row)
                                <tr wire:key="missing-{{ $row['employee']->id }}">
                                    <td class="px-5 py-3"><a href="{{ route('sim.hr.employee', [$workspace, $row['employee']->id]) }}" wire:navigate class="font-semibold text-primary hover:text-primary-700">{{ $row['employee']->name }}</a><div class="font-mono text-xs text-muted">{{ $row['employee']->employee_number }}</div></td>
                                    <td class="px-4 py-3"><div class="text-ink">{{ $row['employee']->profession }}</div><div class="text-xs text-muted">{{ $row['employee']->employment_type->label() }}</div></td>
                                    <td class="px-4 py-3 text-ink-2">{{ $row['employee']->serviceUnit?->name ?? '–' }}</td>
                                    <td class="px-5 py-3">
                                        <div class="flex flex-wrap gap-2">
                                            @foreach ($row['missing'] as $missingType)
                                                @if ($canManageDocuments)
                                                    <button type="button" wire:click="openDocumentForm({{ $row['employee']->id }}, '{{ $missingType->value }}')" class="rounded-full"><x-ui.chip tone="danger">{{ $missingType->label() }} · catat</x-ui.chip></button>
                                                @else
                                                    <x-ui.chip tone="danger">{{ $missingType->label() }}</x-ui.chip>
                                                @endif
                                            @endforeach
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @elseif ($rows->isEmpty())
            <x-ui.empty-state :title="match ($filter) { 'pengingat' => 'Tidak ada dokumen yang perlu diingatkan', 'menunggu' => 'Tidak ada dokumen yang menunggu verifikasi', default => 'Dokumen tidak ditemukan' }" description="Coba saringan atau kata kunci lain." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-5 py-2.5">Pegawai</th>
                            <th class="px-4 py-2.5">Dokumen</th>
                            <th class="px-4 py-2.5">Nomor</th>
                            <th class="px-4 py-2.5">Terbit</th>
                            <th class="px-4 py-2.5">Tanggal akhir</th>
                            <th class="px-4 py-2.5">Verifikasi</th>
                            <th class="px-4 py-2.5">Keadaan</th>
                            @if ($canManageDocuments)<th class="px-5 py-2.5"><span class="sr-only">Aksi</span></th>@endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($rows as $document)
                            @php($state = $states[$document->id])
                            <tr wire:key="document-{{ $document->id }}" @class(['hover:bg-surface/60', 'opacity-60' => $state === \App\Simulation\Hr\DocumentState::Superseded])>
                                <td class="px-5 py-3">
                                    <a href="{{ route('sim.hr.employee', [$workspace, $document->employee->id]) }}" wire:navigate class="font-semibold text-primary hover:text-primary-700">{{ $document->employee->name }}</a>
                                    <div class="text-xs text-muted"><span class="font-mono">{{ $document->employee->employee_number }}</span> · {{ $document->employee->serviceUnit?->name }}{{ $document->employee->is_active ? '' : ' · tidak aktif' }}</div>
                                </td>
                                <td class="px-4 py-3"><div class="font-medium text-ink">{{ $document->name }}</div><div class="text-xs text-muted">{{ $document->type->label() }}</div></td>
                                <td class="px-4 py-3 font-mono text-xs text-ink-2">
                                    {{ $document->number }}
                                    @if (str_starts_with((string) $document->number, 'PLT-'))
                                        <div class="mt-0.5 font-sans"><x-ui.chip tone="teal">Dari pelatihan {{ strtok((string) $document->number, '/') }}</x-ui.chip></div>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-ink-2">{{ $document->issued_on->translatedFormat('d M Y') }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-ink-2">{{ $document->expires_on?->translatedFormat('d M Y') ?? '–' }}</td>
                                <td class="px-4 py-3">
                                    <x-ui.chip :tone="$document->verification_status->color()">{{ $document->verification_status->label() }}</x-ui.chip>
                                    @if ($document->verification_note)<div class="mt-1 max-w-48 text-xs text-muted">{{ $document->verification_note }}</div>@endif
                                </td>
                                <td class="px-4 py-3"><x-ui.chip :tone="$state->color()" dot>{{ $state->label() }}</x-ui.chip></td>
                                @if ($canManageDocuments)
                                    <td class="whitespace-nowrap px-5 py-3 text-right">
                                        @if ($document->verification_status === \App\Enums\VerificationStatus::Pending)
                                            <flux:button size="sm" variant="ghost" icon="no-symbol" wire:click="openRejectDocument({{ $document->id }})">Tolak</flux:button>
                                            <flux:button size="sm" icon="check-badge" wire:click="openVerifyDocument({{ $document->id }})">Verifikasi</flux:button>
                                        @elseif ($state->needsAction())
                                            <flux:button size="sm" variant="ghost" icon="document-plus" wire:click="openReplacementForm({{ $document->id }})">Catat pengganti</flux:button>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($rows->hasPages())
                <div class="border-t border-line px-5 py-3">{{ $rows->links() }}</div>
            @endif
        @endif
    </x-ui.card>

    <details class="group mt-6 rounded-2xl border border-line bg-white">
        <summary class="flex min-h-11 cursor-pointer list-none items-center gap-2 px-5 text-sm font-semibold text-primary-800">
            <flux:icon.chevron-right variant="micro" class="transition group-open:rotate-90" />
            Dokumen wajib per profesi (aturan paket data)
        </summary>
        <div class="border-t border-line px-5 py-4">
            <ul class="grid gap-2 text-sm sm:grid-cols-2">
                @foreach ($settings->professions as $name => $rule)
                    <li class="flex flex-wrap items-center gap-2">
                        <span class="font-semibold text-ink">{{ $name }}:</span>
                        <span class="text-ink-2">{{ collect($rule['documents'])->map(fn ($t) => $t->label())->join(', ') }}</span>
                        @if ($rule['requires_license'])<x-ui.chip tone="info">wajib SIP untuk bertugas</x-ui.chip>@endif
                    </li>
                @endforeach
            </ul>
            <p class="mt-3 text-xs text-muted">Pegawai kontrak, honorer, dan mitra juga wajib punya kontrak kerja. Dokumen terkini = dokumen terbaru yang tidak ditolak untuk pegawai, jenis, dan nama yang sama; dokumen lama berstatus "diganti dokumen baru" dan tidak diingatkan lagi.</p>
        </div>
    </details>

    @include('livewire.simulation.hr.partials.document-forms')
</div>
