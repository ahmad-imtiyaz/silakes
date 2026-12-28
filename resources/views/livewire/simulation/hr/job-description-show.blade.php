<div>
    <x-ui.page-header :title="$job ? 'Uraian Jabatan '.$job->job_number : 'Susun Uraian Jabatan'" :back="route('sim.hr.jobs', $workspace)" back-label="Kembali ke Analisis Jabatan"
        :description="$job ? $job->position.' · '.($job->serviceUnit?->name ?? 'Seluruh rumah sakit').' · versi '.$job->version : 'Dokumen Bu Arum: tujuan jabatan, tugas, tanggung jawab, hasil kerja, kompetensi dan kualifikasi, serta tanggal berlaku dan persetujuan.'">
        <x-slot:actions>
            @if ($job)
                <flux:button icon="printer" :href="route('sim.hr.job.print', [$workspace, $job->id])" target="_blank">Cetak uraian jabatan</flux:button>
            @endif
            @if ($canEdit)
                @if ($job)
                    <flux:button variant="ghost" icon="trash" wire:click="delete" wire:confirm="Hapus uraian jabatan {{ $job->job_number }}?">Hapus</flux:button>
                @endif
                <flux:button icon="check" wire:click="save">Simpan draf</flux:button>
                <flux:button variant="primary" icon="paper-airplane" wire:click="submit" wire:confirm="Ajukan uraian jabatan ini ke Pimpinan? Selama diajukan, isinya tidak bisa diubah.">Ajukan ke Pimpinan</flux:button>
            @endif
            @if ($canRevise)
                <flux:button variant="primary" icon="document-duplicate" wire:click="revise" wire:confirm="Buat versi baru dari uraian jabatan ini? Isinya disalin sebagai draf; versi ini tetap tersimpan.">Buat versi baru</flux:button>
            @endif
            @if ($canDecide)
                <flux:button variant="danger" icon="no-symbol" wire:click="openReject">Tolak</flux:button>
                <flux:button variant="primary" icon="check-badge" wire:click="openApprove">Setujui</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-primary-200 bg-primary-50 p-4 text-sm text-primary-700">
        @if ($job)
            <x-ui.chip :tone="$job->status->color()" dot>{{ $job->status->label() }}</x-ui.chip>
            @isset($states[$job->id])
                <x-ui.chip :tone="$states[$job->id]->color()">{{ $states[$job->id]->label() }}</x-ui.chip>
            @endisset
        @else
            <x-ui.chip tone="gray" dot>Baru</x-ui.chip>
        @endif
        <span>{{ $nextStep }}</span>
    </div>

    @if ($job?->decision_note && $job->status !== \App\Enums\JobDescriptionStatus::Approved)
        <div class="mb-6 rounded-2xl border border-danger bg-danger-bg p-4 text-sm text-danger-text">
            <span class="font-semibold">Catatan penolakan Pimpinan:</span> {{ $job->decision_note }}
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            @if ($canEdit)
                <x-ui.card>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:input wire:model="position" label="Nama jabatan" placeholder="mis. Perekam Medis Pelaksana" />
                        <flux:select wire:model="unit" label="Unit">
                            <flux:select.option value="">Seluruh rumah sakit</flux:select.option>
                            @foreach ($units as $option)
                                <flux:select.option value="{{ $option->id }}">{{ $option->name }} ({{ $option->code }})</flux:select.option>
                            @endforeach
                        </flux:select>
                    </div>
                    <div class="mt-4"><flux:textarea wire:model="purpose" label="Tujuan jabatan" rows="2" placeholder="Mengapa jabatan ini ada dan apa yang ingin dicapai" /></div>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        @foreach ($sections as $key => $label)
                            <flux:textarea wire:model="{{ $key }}" :label="$label" rows="4" description="Satu baris = satu butir." />
                        @endforeach
                        <flux:input wire:model="effectiveFrom" type="date" label="Tanggal berlaku" description="Versi baru harus berlaku setelah versi sebelumnya." />
                    </div>
                </x-ui.card>
            @elseif ($job)
                <x-ui.card>
                    <h2 class="text-xs font-semibold uppercase tracking-wide text-muted">Tujuan jabatan</h2>
                    <p class="mt-1 text-sm text-ink">{{ $job->purpose }}</p>
                    <div class="mt-5 grid gap-5 sm:grid-cols-2">
                        @foreach ($sections as $key => $label)
                            <div>
                                <h2 class="text-xs font-semibold uppercase tracking-wide text-muted">{{ $label }}</h2>
                                <ol class="mt-1 list-decimal space-y-0.5 pl-5 text-sm text-ink-2">
                                    @foreach ((array) $job->{$key} as $item)
                                        <li>{{ $item }}</li>
                                    @endforeach
                                </ol>
                            </div>
                        @endforeach
                    </div>
                </x-ui.card>
            @endif
        </div>

        <div class="space-y-6">
            <x-ui.card>
                <dl class="space-y-2 text-sm">
                    @if ($job)
                        <div class="flex justify-between gap-3"><dt class="text-muted">Tanggal berlaku</dt><dd class="font-semibold text-ink">{{ $job->effective_from->translatedFormat('d M Y') }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-muted">Disusun</dt><dd class="text-right text-ink-2">{{ $job->preparer?->name ?? 'Paket data' }}@if ($preparerRole)<br><span class="text-xs text-muted">{{ $preparerRole }}</span>@endif</dd></div>
                        @if ($job->submitted_at)
                            <div class="flex justify-between gap-3"><dt class="text-muted">Diajukan</dt><dd class="text-ink-2">{{ $job->submitted_at->translatedFormat('d M Y H:i') }}</dd></div>
                        @endif
                        @if ($job->decided_at)
                            <div class="flex justify-between gap-3"><dt class="text-muted">{{ $job->status === \App\Enums\JobDescriptionStatus::Approved ? 'Disetujui' : 'Diputuskan' }}</dt><dd class="text-right text-ink-2">{{ $job->decider?->name ?? 'Paket data' }}@if ($deciderRole)<br><span class="text-xs text-muted">{{ $deciderRole }}</span>@endif<br><span class="text-xs text-muted">{{ $job->decided_at->translatedFormat('d M Y H:i') }}</span></dd></div>
                            @if ($job->decision_note && $job->status === \App\Enums\JobDescriptionStatus::Approved)<div class="rounded-lg bg-surface p-2 text-xs text-ink-2">Catatan: {{ $job->decision_note }}</div>@endif
                        @endif
                    @else
                        <p class="text-ink-2">Contoh lengkap: uraian <strong>Perawat Pelaksana IGD</strong> yang sudah disetujui di daftar Analisis Jabatan.</p>
                        <p class="text-xs text-muted">Bukti praktik: susun uraian jabatan <strong>Perekam Medis Pelaksana</strong> (Unit Rekam Medis), ajukan, lalu minta Pimpinan menyetujuinya.</p>
                    @endif
                </dl>
            </x-ui.card>

            @if ($history->count() > 0)
                <x-ui.card padding="p-0" class="overflow-hidden">
                    <h2 class="border-b border-line px-5 py-3 text-base font-extrabold text-primary-900">Riwayat versi</h2>
                    <ul class="divide-y divide-line">
                        @foreach ($history as $version)
                            <li wire:key="version-{{ $version->id }}">
                                <a href="{{ route('sim.hr.job', [$workspace, $version->id]) }}" wire:navigate @class(['flex items-center gap-3 px-5 py-3 text-sm hover:bg-surface', 'bg-primary-50' => $version->id === $job?->id])>
                                    <span class="font-semibold text-ink">Versi {{ $version->version }}</span>
                                    <span class="font-mono text-xs text-muted">{{ $version->job_number }}</span>
                                    <span class="ml-auto flex flex-wrap justify-end gap-1">
                                        @isset($states[$version->id])
                                            <x-ui.chip :tone="$states[$version->id]->color()">{{ $states[$version->id]->label() }}</x-ui.chip>
                                        @else
                                            <x-ui.chip :tone="$version->status->color()">{{ $version->status->label() }}</x-ui.chip>
                                        @endisset
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </x-ui.card>
            @endif
        </div>
    </div>

    @if ($canDecide)
        <flux:modal name="approve-job" class="w-full max-w-md">
            <form wire:submit="approve" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Setujui uraian jabatan {{ $job->job_number }}</h2>
                    <p class="text-sm text-muted">{{ $job->position }} versi {{ $job->version }} berlaku mulai {{ $job->effective_from->translatedFormat('d M Y') }}. Setelah disetujui, isinya tidak bisa diubah.</p>
                </div>
                <flux:textarea wire:model="decisionNote" label="Catatan (opsional)" rows="2" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Setujui</flux:button>
                </div>
            </form>
        </flux:modal>

        <flux:modal name="reject-job" class="w-full max-w-md">
            <form wire:submit="reject" class="space-y-4">
                <h2 class="text-lg font-extrabold text-primary-900">Tolak uraian jabatan {{ $job->job_number }}</h2>
                <flux:textarea wire:model="decisionNote" label="Alasan penolakan" rows="3" placeholder="mis. Kualifikasi pendidikan belum lengkap" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="danger">Tolak</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
