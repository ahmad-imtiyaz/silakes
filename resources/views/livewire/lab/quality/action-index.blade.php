@php
    $selectClass = 'h-10 rounded-lg border border-line bg-white px-3 text-sm text-ink focus:outline-hidden focus:ring-2 focus:ring-primary-200';
    $statusLabels = ['aktif' => 'Belum selesai', 'terbuka' => 'Terbuka', 'menunggu' => 'Menunggu verifikasi', 'selesai' => 'Selesai', 'tanpa-pic' => 'Tanpa PIC / target', 'terlambat' => 'Lewat target', 'semua' => 'Semua'];
@endphp
<div>
    <x-ui.page-header :title="$manage ? 'RTL Temuan' : 'RTL Saya'"
        :description="$manage ? 'Rencana tindak lanjut temuan (format Lampiran 4): dari audit kelayakan, indikator, survei, pemeliharaan, atau temuan lain. Setiap baris wajib punya PIC, target waktu, dan bukti penyelesaian yang diverifikasi (Bab 9.2).' : 'Tindak lanjut yang ditugaskan kepada Anda. Catat bukti penyelesaian, lalu Kepala Lab memverifikasinya.'">
        <x-slot:actions>
            @if ($manage)
                <flux:button variant="outline" icon="printer" :href="route('admin.quality.actions.print', ['status' => $status, 'sumber' => $source])" target="_blank">Cetak Lampiran 4</flux:button>
                <flux:button variant="primary" icon="plus" wire:click="newManual">Tambah RTL</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <x-ui.stat label="Terbuka" :value="$stats['open']" icon="clipboard-document-list" tone="warning" />
        <x-ui.stat label="Menunggu verifikasi" :value="$stats['awaiting']" icon="clock" tone="sky" />
        @if ($manage)<x-ui.stat label="Tanpa PIC / target" :value="$stats['no_pic']" icon="user-minus" tone="danger" hint="Indikator 7" />@endif
        <x-ui.stat label="Lewat target" :value="$stats['overdue']" icon="exclamation-circle" tone="danger" />
        <x-ui.stat label="Selesai" :value="$stats['done']" icon="check-badge" tone="success" />
    </div>

    <div class="mb-4 flex flex-wrap items-center gap-3">
        <select wire:model.live="status" aria-label="Saring status" class="{{ $selectClass }}">
            @foreach ($statusLabels as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
        </select>
        <select wire:model.live="source" aria-label="Saring asal" class="{{ $selectClass }}">
            <option value="">Semua asal</option>
            @foreach (\App\Enums\LabActionSource::cases() as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach
        </select>
        <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nomor atau temuan…" aria-label="Cari RTL" class="{{ $selectClass }} w-64" />
    </div>

    @if ($plans->isEmpty())
        <x-ui.card>
            <x-ui.empty-state image="kosong-data" title="Tidak ada RTL" :description="$manage ? 'Belum ada tindak lanjut pada saringan ini. Temuan audit kelayakan otomatis masuk ke sini saat audit difinalkan.' : 'Belum ada tindak lanjut yang ditugaskan kepada Anda.'" />
        </x-ui.card>
    @else
        <div class="card overflow-x-auto" wire:loading.delay.class="opacity-60" wire:target="status, source, search, gotoPage, nextPage, previousPage">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">No.</th>
                        <th class="px-4 py-3">Temuan / kesenjangan</th>
                        <th class="px-4 py-3">Risiko / dampak</th>
                        <th class="px-4 py-3">Tindakan korektif</th>
                        <th class="px-4 py-3">PIC</th>
                        <th class="px-4 py-3">Target waktu</th>
                        <th class="px-4 py-3">Bukti penyelesaian</th>
                        <th class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($plans as $plan)
                        <tr wire:key="rtl-{{ $plan->id }}" class="align-top hover:bg-surface/60">
                            <td class="whitespace-nowrap px-4 py-3">
                                <span class="font-mono text-xs font-semibold text-primary-800">{{ $plan->number }}</span>
                                <span class="mt-1 block"><x-ui.chip :tone="$plan->status->color()">{{ $plan->status->label() }}</x-ui.chip></span>
                            </td>
                            <td class="min-w-56 max-w-sm px-4 py-3">
                                <span class="text-ink">{{ $plan->finding }}</span>
                                <span class="mt-1 block text-xs text-muted">{{ $plan->source_type->label() }}{{ $plan->source_label ? ' · '.$plan->source_label : '' }}</span>
                            </td>
                            <td class="min-w-40 max-w-xs px-4 py-3 text-ink-2">{{ $plan->risk ?? '–' }}</td>
                            <td class="min-w-40 max-w-xs px-4 py-3 text-ink-2">{{ $plan->corrective_action ?? '–' }}</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                @if ($plan->pic)<span class="text-ink">{{ $plan->pic->name }}</span>@else<x-ui.chip tone="danger">Tanpa PIC</x-ui.chip>@endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                @if ($plan->due_on)
                                    <span @class(['font-semibold text-danger-text' => $plan->isOverdue(), 'text-ink-2' => ! $plan->isOverdue()])>{{ $plan->due_on->translatedFormat('d M Y') }}</span>
                                    @if ($plan->isOverdue())<span class="block text-xs text-danger-text">Lewat target</span>@endif
                                @else
                                    <span class="text-muted">–</span>
                                @endif
                            </td>
                            <td class="min-w-40 max-w-xs px-4 py-3 text-ink-2">
                                {{ $plan->evidence ?? '–' }}
                                @if ($plan->evidence_file_path)
                                    <a href="{{ route('lab-quality.action-file', $plan) }}" target="_blank" class="mt-1 flex items-center gap-1 text-xs font-semibold text-primary-700 hover:underline"><flux:icon.paper-clip variant="micro" /> {{ $plan->evidence_file_name }}</a>
                                @endif
                                @if ($plan->verify_note && $plan->status === \App\Enums\LabActionStatus::Open)
                                    <span class="mt-1 block text-xs text-warning-text">Catatan Kepala Lab: {{ $plan->verify_note }}</span>
                                @endif
                                @if ($plan->verified_at)
                                    <span class="mt-1 block text-xs text-success-text">Diverifikasi {{ $plan->verifier?->name }}, {{ $plan->verified_at->translatedFormat('d M Y') }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-col items-end gap-1">
                                    @if ($plan->status === \App\Enums\LabActionStatus::Open && $plan->hasPicAndTarget() && ($manage || $plan->pic_id === auth()->id()))
                                        <flux:button size="sm" icon="document-check" wire:click="openEvidence({{ $plan->id }})">Catat bukti</flux:button>
                                    @endif
                                    @if ($manage && $plan->status === \App\Enums\LabActionStatus::AwaitingVerification)
                                        <flux:button size="sm" variant="primary" icon="check" wire:click="openVerify({{ $plan->id }})">Verifikasi</flux:button>
                                    @endif
                                    @if ($manage && $plan->status !== \App\Enums\LabActionStatus::Done)
                                        <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="editActionPlan({{ $plan->id }})">{{ $plan->hasPicAndTarget() ? 'Ubah' : 'Tetapkan PIC' }}</flux:button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $plans->links() }}</div>
    @endif

    <flux:modal name="lab-action-evidence" class="w-full max-w-lg">
        <form wire:submit="saveEvidence" class="space-y-4">
            <div>
                <flux:heading size="lg">Catat bukti penyelesaian {{ $evidencePlan?->number }}</flux:heading>
                <flux:text class="mt-1">{{ $evidencePlan?->corrective_action }}</flux:text>
            </div>
            <div>
                <flux:textarea wire:model="evidenceText" label="Bukti penyelesaian" rows="3" placeholder="mis. SOP disahkan 20 Apr 2027, nomor 12/LAB/IV/2027" required />
                @error('evidenceEvidence')<p class="mt-1 text-xs text-danger-text">{{ $message }}</p>@enderror
            </div>
            <div>
                <flux:label for="ev-file">Berkas bukti (PDF/JPG/PNG, opsional)</flux:label>
                <input id="ev-file" type="file" wire:model="evidenceFile" accept="application/pdf,image/jpeg,image/png" class="mt-2 block w-full text-sm text-ink-2 file:mr-3 file:rounded-lg file:border-0 file:bg-primary-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-primary-700" />
                <div wire:loading wire:target="evidenceFile" class="mt-1 text-xs text-muted">Mengunggah…</div>
                @error('evidenceFile')<p class="mt-1 text-xs text-danger-text">{{ $message }}</p>@enderror
            </div>
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Kirim untuk verifikasi</flux:button>
            </div>
        </form>
    </flux:modal>

    @if ($manage)
        <flux:modal name="lab-action-verify" class="w-full max-w-lg">
            <div class="space-y-4">
                <div>
                    <flux:heading size="lg">Verifikasi {{ $verifyPlan?->number }}</flux:heading>
                    <flux:text class="mt-1">PIC {{ $verifyPlan?->pic?->name }} · {{ $verifyPlan?->corrective_action }}</flux:text>
                </div>
                <div class="rounded-xl bg-surface p-3 text-sm text-ink-2">
                    <span class="text-xs font-semibold text-muted">Bukti</span>
                    <p>{{ $verifyPlan?->evidence }}</p>
                    @if ($verifyPlan?->evidence_file_path)
                        <a href="{{ route('lab-quality.action-file', $verifyPlan) }}" target="_blank" class="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-primary-700 hover:underline"><flux:icon.paper-clip variant="micro" /> {{ $verifyPlan->evidence_file_name }}</a>
                    @endif
                </div>
                <flux:textarea wire:model="verifyNote" label="Catatan (wajib bila dikembalikan)" rows="2" />
                <div class="flex flex-wrap justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button variant="danger" icon="arrow-uturn-left" wire:click="verify(false)">Kembalikan</flux:button>
                    <flux:button variant="primary" icon="check" wire:click="verify(true)">Terima, selesai</flux:button>
                </div>
            </div>
        </flux:modal>

        @include('livewire.lab.quality._action-modal')
    @endif
</div>
