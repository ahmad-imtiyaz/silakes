<div>
    @php $T = \App\Enums\TrainingStatus::class; @endphp
    <x-ui.page-header :title="$training ? 'Pelatihan '.$training->training_number : 'Susun Pelatihan'" :back="route('sim.hr.trainings', [$workspace, 'tab' => 'kegiatan'])" back-label="Kembali ke Pelatihan"
        :description="$training ? $training->title.' · '.$training->kind->label().' · '.$training->organizer : 'Dokumen Bu Arum (pengembangan U-05A): pelatihan. Kebutuhan pelatihan dari kompetensi wajib jadwal menjadi kegiatan pelatihan berjam pelajaran (JPL) dan bersertifikat.'">
        <x-slot:actions>
            @if ($training)
                <flux:button icon="printer" :href="route('sim.hr.training.print', [$workspace, $training->id])" target="_blank">Cetak daftar peserta &amp; hasil</flux:button>
                @if ($training->status === $T::Completed && $training->producesCertificate() && $training->participants->contains(fn ($p) => $p->certificate !== null))
                    <flux:button icon="document-text" :href="route('sim.hr.training.certificates', [$workspace, $training->id])" target="_blank">Cetak sertifikat</flux:button>
                @endif
            @endif
            @if ($canCancel)
                <flux:button variant="ghost" icon="x-circle" wire:click="openDecision('cancel-training')">Batalkan</flux:button>
            @endif
            @if ($canEdit)
                <flux:button icon="check" wire:click="save">Simpan draf</flux:button>
                <flux:button variant="primary" icon="paper-airplane" wire:click="submit" wire:confirm="Ajukan pelatihan ini ke Pimpinan? Selama diajukan, isinya tidak bisa diubah.">Ajukan ke Pimpinan</flux:button>
            @endif
            @if ($canDecide)
                <flux:button variant="danger" icon="no-symbol" wire:click="openDecision('reject-training')">Tolak</flux:button>
                <flux:button variant="primary" icon="check-badge" wire:click="openDecision('approve-training')">Setujui</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-primary-200 bg-primary-50 p-4 text-sm text-primary-700">
        @if ($training)
            <x-ui.chip :tone="$training->status->color()" dot>{{ $training->status->label() }}</x-ui.chip>
            @if ($training->is_history)<x-ui.chip tone="gray">Riwayat paket</x-ui.chip>@endif
        @else
            <x-ui.chip tone="gray" dot>Baru</x-ui.chip>
        @endif
        <span>{{ $nextStep }}</span>
    </div>

    @if ($training?->decision_note && in_array($training->status, [$T::Rejected, $T::Cancelled], true))
        <div class="mb-6 rounded-2xl border border-danger bg-danger-bg p-4 text-sm text-danger-text">
            <span class="font-semibold">{{ $training->status === $T::Cancelled ? 'Alasan pembatalan' : 'Alasan penolakan Pimpinan' }}:</span> {{ $training->decision_note }}
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            @if ($canEdit)
                <x-ui.card>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2"><flux:input wire:model.live.debounce.500ms="title" label="Judul pelatihan" placeholder="mis. Pelatihan BTCLS (simulasi)" /></div>
                        <flux:select wire:model="kind" label="Jenis">
                            @foreach ($kinds as $option)
                                <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:input wire:model="organizer" label="Penyelenggara (fiktif)" />
                        <flux:input wire:model="startsOn" type="date" label="Tanggal mulai" description="Boleh sampai 60 hari ke belakang." />
                        <flux:input wire:model="endsOn" type="date" label="Tanggal selesai" description="Paling lama 30 hari." />
                        <flux:input wire:model="hours" type="number" min="0.5" max="200" step="0.5" label="Jam pelajaran (JPL)" />
                        <flux:input wire:model="cost" type="number" min="0" step="1000" label="Biaya (keterangan, opsional)" description="Belum menjadi belanja anggaran." />
                        <flux:input wire:model.live.debounce.500ms="certificateName" label="Sertifikat yang dihasilkan (opsional)" placeholder="mis. Sertifikat BTCLS" description="Samakan dengan nama sertifikat lama agar pengingat di register tergantikan." />
                        <flux:input wire:model="certificateYears" type="number" min="1" max="10" label="Masa berlaku sertifikat (tahun)" :disabled="$certificateName === ''" />
                        <div class="sm:col-span-2"><flux:textarea wire:model="notes" label="Catatan (opsional)" rows="2" /></div>
                    </div>
                </x-ui.card>
            @elseif ($training)
                <x-ui.card>
                    <dl class="grid gap-4 text-sm sm:grid-cols-3">
                        <div><dt class="text-xs text-muted">Tanggal</dt><dd class="font-semibold text-ink">{{ $training->starts_on->translatedFormat('d M Y') }}@if (! $training->starts_on->isSameDay($training->ends_on)) – {{ $training->ends_on->translatedFormat('d M Y') }}@endif</dd></div>
                        <div><dt class="text-xs text-muted">Jam pelajaran</dt><dd class="font-semibold text-ink">{{ angka($training->hours, 1) }} JPL</dd></div>
                        <div><dt class="text-xs text-muted">Sertifikat</dt><dd class="font-semibold text-ink">{{ $training->certificate_name ? $training->certificate_name.' · berlaku '.$training->certificate_valid_years.' tahun' : 'Tidak menghasilkan sertifikat' }}</dd></div>
                        <div><dt class="text-xs text-muted">Biaya (keterangan)</dt><dd class="text-ink-2">{{ $training->cost !== null ? rupiah($training->cost) : '–' }}</dd></div>
                        @if ($training->notes)<div class="sm:col-span-2"><dt class="text-xs text-muted">Catatan</dt><dd class="text-ink-2">{{ $training->notes }}</dd></div>@endif
                    </dl>
                </x-ui.card>
            @endif

            <x-ui.card padding="p-0" class="overflow-hidden">
                <div class="flex flex-wrap items-center gap-3 border-b border-line px-5 py-3">
                    <h2 class="text-base font-extrabold text-primary-900">Peserta</h2>
                    <span class="text-xs text-muted">{{ count($participants) }} orang</span>
                    @if ($canEdit)
                        <span class="ml-auto"><flux:button size="sm" icon="user-plus" wire:click="addMatchingNeeds">Tambah dari daftar kebutuhan ({{ $matchingNeeds }} cocok)</flux:button></span>
                    @endif
                </div>
                @if ($canEdit)
                    @if ($participants === [])
                        <x-ui.empty-state title="Belum ada peserta" description="Tambahkan peserta dari daftar kebutuhan yang cocok dengan judul atau nama sertifikat, atau pilih pegawai aktif lain di bawah." />
                    @else
                        <ul class="divide-y divide-line">
                            @foreach ($participants as $index => $row)
                                @php $employee = $employees[(int) $row['employee']] ?? null; @endphp
                                @php $match = $matches[(int) $row['employee']] ?? null; @endphp
                                <li wire:key="par-{{ $row['employee'] }}" class="flex flex-wrap items-start gap-3 px-5 py-3 text-sm">
                                    <div class="min-w-56 flex-1">
                                        <div class="font-medium text-ink">{{ $employee?->name ?? 'Pegawai tidak ditemukan' }}</div>
                                        <div class="text-xs text-muted">{{ $employee?->employee_number }} · {{ $employee?->profession }} · {{ $employee?->serviceUnit?->name }}</div>
                                        @if ($match)
                                            <div class="mt-1"><x-ui.chip :tone="$match->source->color()">{{ $match->source->label() }}: {{ $match->topic }}</x-ui.chip> <span class="text-xs text-muted">{{ $match->reason }}</span></div>
                                        @else
                                            <div class="mt-1"><x-ui.chip tone="gray">Di luar daftar kebutuhan</x-ui.chip> <span class="text-xs text-muted">alasan wajib</span></div>
                                        @endif
                                    </div>
                                    @if (! $match)
                                        <div class="w-72"><flux:input wire:model="participants.{{ $index }}.note" placeholder="Alasan ikut pelatihan" aria-label="Alasan {{ $employee?->name }} ikut" /></div>
                                    @endif
                                    <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="removeParticipant({{ $index }})" aria-label="Hapus peserta {{ $employee?->name }}" />
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    <div class="flex items-end gap-2 border-t border-line px-5 py-3">
                        <div class="flex-1">
                            <flux:select wire:model="newParticipant" label="Tambah pegawai aktif lain">
                                <flux:select.option value="">Pilih pegawai</flux:select.option>
                                @foreach ($addable as $option)
                                    <flux:select.option value="{{ $option->id }}">{{ $option->employee_number }} · {{ $option->name }} ({{ $option->profession }}, {{ $option->serviceUnit?->code }})</flux:select.option>
                                @endforeach
                            </flux:select>
                        </div>
                        <flux:button icon="plus" wire:click="addParticipant">Tambah</flux:button>
                    </div>
                @elseif ($training)
                    <form wire:submit="saveResults">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                                    <tr>
                                        <th class="px-5 py-2.5">Peserta</th>
                                        <th class="px-4 py-2.5">Asal kebutuhan</th>
                                        <th class="px-4 py-2.5">Hasil</th>
                                        <th class="px-5 py-2.5">Sertifikat</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line">
                                    @foreach ($training->participants as $participant)
                                        <tr wire:key="res-{{ $participant->id }}">
                                            <td class="px-5 py-3"><a href="{{ route('sim.hr.employee', [$workspace, $participant->sim_employee_id]) }}" wire:navigate class="font-medium text-ink hover:text-primary">{{ $participant->employee->name }}</a><div class="text-xs text-muted">{{ $participant->employee->employee_number }} · {{ $participant->employee->profession }} · {{ $participant->employee->serviceUnit?->name }}</div></td>
                                            <td class="px-4 py-3"><x-ui.chip :tone="$participant->need_source->color()">{{ $participant->need_source->label() }}</x-ui.chip>@if ($participant->note)<div class="mt-1 text-xs text-muted">{{ $participant->note }}</div>@endif</td>
                                            <td class="px-4 py-3">
                                                @if ($canRecord)
                                                    <div class="flex flex-wrap gap-2">
                                                        <div class="w-40">
                                                            <flux:select wire:model="results.{{ $participant->id }}.result" aria-label="Hasil {{ $participant->employee->name }}">
                                                                <flux:select.option value="">Pilih hasil</flux:select.option>
                                                                @foreach ($resultOptions as $option)
                                                                    <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                                                                @endforeach
                                                            </flux:select>
                                                        </div>
                                                        <div class="w-48"><flux:input wire:model="results.{{ $participant->id }}.note" placeholder="Catatan (opsional)" aria-label="Catatan hasil {{ $participant->employee->name }}" /></div>
                                                    </div>
                                                @else
                                                    <x-ui.chip :tone="$participant->result->color()" dot>{{ $participant->result->label() }}</x-ui.chip>
                                                    @if ($participant->result_note)<div class="mt-1 text-xs text-muted">{{ $participant->result_note }}</div>@endif
                                                @endif
                                            </td>
                                            <td class="px-5 py-3 text-xs text-ink-2">
                                                @if ($participant->certificate)
                                                    <span class="font-mono font-semibold text-ink">{{ $participant->certificate->number }}</span>
                                                    <div class="text-muted">berlaku sampai {{ $participant->certificate->expires_on?->translatedFormat('d M Y') ?? 'seterusnya' }} · terverifikasi</div>
                                                @else
                                                    –
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if ($canRecord)
                            <div class="flex justify-end border-t border-line px-5 py-3">
                                <flux:button type="submit" variant="primary" icon="check" wire:confirm="Simpan hasil pelatihan? Setelah dicatat, pelatihan selesai dan sertifikat peserta lulus masuk register dokumen.">Simpan hasil &amp; selesaikan</flux:button>
                            </div>
                        @endif
                    </form>
                @endif
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-ui.card>
                <dl class="space-y-2 text-sm">
                    @if ($training)
                        <div class="flex justify-between gap-3"><dt class="text-muted">Disusun</dt><dd class="text-right text-ink-2">{{ $training->preparer?->name ?? 'Paket data' }}@if ($preparerRole)<br><span class="text-xs text-muted">{{ $preparerRole }}</span>@endif</dd></div>
                        @if ($training->submitted_at)
                            <div class="flex justify-between gap-3"><dt class="text-muted">Diajukan</dt><dd class="text-ink-2">{{ $training->submitted_at->translatedFormat('d M Y H:i') }}</dd></div>
                        @endif
                        @if ($training->decided_at)
                            <div class="flex justify-between gap-3"><dt class="text-muted">{{ $training->status === $T::Rejected ? 'Ditolak' : ($training->status === $T::Cancelled ? 'Dibatalkan' : 'Disetujui') }}</dt><dd class="text-right text-ink-2">{{ $training->decider?->name ?? 'Paket data' }}<br><span class="text-xs text-muted">{{ $training->decided_at->translatedFormat('d M Y H:i') }}</span></dd></div>
                        @endif
                        @if ($training->completed_at)
                            <div class="flex justify-between gap-3"><dt class="text-muted">Hasil dicatat</dt><dd class="text-right text-ink-2">{{ $training->completer?->name ?? 'Paket data' }}<br><span class="text-xs text-muted">{{ $training->completed_at->translatedFormat('d M Y H:i') }}</span></dd></div>
                        @endif
                    @endif
                    <div class="rounded-lg bg-surface p-3 text-xs text-ink-2">
                        Peserta <strong>lulus</strong> mendapat jam pelatihan sebesar JPL kegiatan. Bila kegiatan menghasilkan sertifikat, sertifikat bernomor <span class="font-mono">{{ $training?->training_number ?? 'PLT-…' }}/01</span> dst. langsung tercatat <strong>terverifikasi</strong> di Dokumen &amp; Kompetensi dan dipakai pemeriksaan kompetensi jadwal.
                    </div>
                </dl>
            </x-ui.card>
        </div>
    </div>

    @php
        $decisionModals = array_filter([
            'approve-training' => $canDecide ? ['Setujui pelatihan', 'Setelah disetujui, Bagian SDM mencatat hasil per peserta saat pelatihan selesai.', 'approve', 'Catatan (opsional)', 'primary', 'Setujui'] : null,
            'reject-training' => $canDecide ? ['Tolak pelatihan', 'Pelatihan yang ditolak tidak bisa diajukan lagi; susun kegiatan baru bila perlu.', 'reject', 'Alasan penolakan', 'danger', 'Tolak'] : null,
            'cancel-training' => $canCancel ? ['Batalkan pelatihan', 'Pelatihan yang dibatalkan tetap tersimpan sebagai riwayat; pesertanya kembali ke daftar kebutuhan.', 'cancel', 'Alasan pembatalan', 'danger', 'Batalkan pelatihan'] : null,
        ]);
    @endphp
    @foreach ($decisionModals as $name => [$heading, $text, $method, $label, $variant, $button])
        <flux:modal :name="$name" class="w-full max-w-md">
            <form wire:submit="{{ $method }}" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">{{ $heading }}</h2>
                    <p class="text-sm text-muted">{{ $text }}</p>
                </div>
                <flux:textarea wire:model="decisionNote" :label="$label" rows="3" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" :variant="$variant">{{ $button }}</flux:button>
                </div>
            </form>
        </flux:modal>
    @endforeach
</div>
