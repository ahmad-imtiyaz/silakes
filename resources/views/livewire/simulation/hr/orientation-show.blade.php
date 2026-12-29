<div>
    <x-ui.page-header :title="'Orientasi '.$orientation->orientation_number" :back="route('sim.hr.orientations', $workspace)" back-label="Kembali ke Orientasi"
        :description="$employee->name.' · '.$employee->employee_number.' · '.$employee->position.' · '.$employee->serviceUnit?->name">
        <x-slot:actions>
            <flux:button icon="printer" :href="route('sim.hr.orientation.print', [$workspace, $orientation->id])" target="_blank">Cetak lembar orientasi</flux:button>
            @if ($isUnitHead)
                <flux:button icon="calendar" wire:click="openEvaluation('extend-orientation')">Perpanjang orientasi</flux:button>
                <flux:button variant="primary" icon="check-badge" wire:click="openEvaluation('complete-orientation')" :disabled="$done < $total">Layak bekerja mandiri</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-primary-200 bg-primary-50 p-4 text-sm text-primary-700">
        <x-ui.chip :tone="$orientation->status->color()" dot>{{ $orientation->status->label() }}</x-ui.chip>
        <span>{{ $nextStep }}</span>
        @if ($credentialLink)
            <a href="{{ route('sim.hr.credentials', [$workspace, 'cari' => $employee->employee_number]) }}" wire:navigate class="font-semibold text-primary underline hover:text-primary-700">Buka Kredensial</a>
        @endif
    </div>
    @if ($roleHint)
        <p class="-mt-3 mb-6 text-xs text-muted">{{ $roleHint }}</p>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            @foreach ($categories as $category)
                <x-ui.card padding="p-0" class="overflow-hidden">
                    <div class="flex items-center gap-2 border-b border-line px-5 py-3">
                        <x-ui.chip :tone="$category->color()">{{ $category->label() }}</x-ui.chip>
                        <span class="text-xs text-muted">dicentang {{ $category === \App\Enums\OrientationItemCategory::General ? 'Bagian SDM' : 'Kepala Unit (setelah pendamping ditunjuk)' }}</span>
                        <span class="ml-auto text-xs tabular-nums text-ink-2">{{ $groups[$category->value]->filter->isDone()->count() }}/{{ $groups[$category->value]->count() }}</span>
                    </div>
                    <ul class="divide-y divide-line">
                        @foreach ($groups[$category->value] as $item)
                            <li wire:key="item-{{ $item->id }}" class="flex items-start gap-3 px-5 py-3 text-sm">
                                @if ($canCheck[$category->value])
                                    <button type="button" wire:click="toggle({{ $item->id }})" aria-label="{{ $item->isDone() ? 'Batalkan centang' : 'Centang' }} {{ $item->title }}"
                                        @class(['mt-0.5 grid size-6 shrink-0 place-items-center rounded-md border transition', 'border-success bg-success text-white' => $item->isDone(), 'border-line bg-white hover:border-primary' => ! $item->isDone()])>
                                        @if ($item->isDone())<flux:icon.check variant="micro" />@endif
                                    </button>
                                @else
                                    <span @class(['mt-0.5 grid size-6 shrink-0 place-items-center rounded-md border', 'border-success bg-success text-white' => $item->isDone(), 'border-line bg-surface' => ! $item->isDone()])>
                                        @if ($item->isDone())<flux:icon.check variant="micro" />@endif
                                    </span>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <div @class(['font-medium', 'text-ink' => ! $item->isDone(), 'text-ink-2' => $item->isDone()])>{{ $item->position }}. {{ $item->title }}</div>
                                    @if ($item->description)<div class="text-xs text-muted">{{ $item->description }}</div>@endif
                                    @if ($item->isDone())
                                        <div class="text-xs text-muted">Selesai {{ $item->done_at->translatedFormat('d M Y H:i') }} · {{ $item->doer?->name ?? 'Paket data' }}{{ $item->note ? ' · '.$item->note : '' }}</div>
                                    @endif
                                </div>
                                @if ($canCheck[$category->value] && ! $item->isDone())
                                    <flux:button size="sm" variant="ghost" icon="chat-bubble-left-ellipsis" wire:click="openItemNote({{ $item->id }})">Centang dengan catatan</flux:button>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </x-ui.card>
            @endforeach
        </div>

        <div class="space-y-6">
            <x-ui.card>
                <div class="mb-3 flex items-center justify-between gap-3">
                    <h2 class="text-base font-extrabold text-primary-900">Kemajuan</h2>
                    <span class="font-display text-2xl font-extrabold text-ink">{{ $done }}/{{ $total }}</span>
                </div>
                <div class="h-2 overflow-hidden rounded-full bg-primary-50"><div class="h-full rounded-full bg-primary" style="width: {{ $total > 0 ? round($done / $total * 100) : 0 }}%"></div></div>
                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-muted">Pegawai</dt><dd class="text-right"><a href="{{ route('sim.hr.employee', [$workspace, $employee->id]) }}" wire:navigate class="font-semibold text-primary">{{ $employee->employee_number }}</a><div class="text-xs text-muted">{{ $employee->employment_type->label() }} · mulai {{ $employee->started_on?->translatedFormat('d M Y') }}</div></dd></div>
                    @if ($origin)
                        <div class="flex justify-between gap-3"><dt class="text-muted">Asal rekrutmen</dt><dd class="text-right"><a href="{{ route('sim.hr.staff-request', [$workspace, $origin->sim_staff_request_id]) }}" wire:navigate class="font-mono text-xs font-semibold text-primary">{{ $origin->staffRequest?->request_number }}</a> <span class="text-xs text-muted">({{ $origin->applicant_code }})</span></dd></div>
                    @endif
                    <div class="flex justify-between gap-3"><dt class="text-muted">Mulai orientasi</dt><dd class="text-ink-2">{{ $orientation->starts_on->translatedFormat('d M Y') }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Rencana selesai</dt><dd class="text-right text-ink-2">{{ $orientation->planned_end_on->translatedFormat('d M Y') }}@if ($orientation->extension_count > 0)<div class="text-xs text-warning-text">diperpanjang {{ $orientation->extension_count }}×</div>@endif</dd></div>
                    @if ($orientation->completed_at)
                        <div class="flex justify-between gap-3"><dt class="text-muted">Dinyatakan selesai</dt><dd class="text-right text-ink-2">{{ $orientation->completer?->name ?? '–' }}@if ($completerRole)<br><span class="text-xs text-muted">{{ $completerRole }}</span>@endif<br><span class="text-xs text-muted">{{ $orientation->completed_at->translatedFormat('d M Y H:i') }}</span></dd></div>
                    @endif
                    @if ($orientation->evaluation_note)
                        <div class="rounded-lg bg-surface p-2 text-xs text-ink-2">{{ $orientation->isInProgress() ? 'Alasan perpanjangan' : 'Catatan evaluasi' }}: {{ $orientation->evaluation_note }}</div>
                    @endif
                </dl>
                <p class="mt-3 text-xs text-muted">Tanggal rencana selesai hanya keterangan (bawaan 30 hari); orientasi selesai bila semua kegiatan tercentang dan Kepala Unit menyatakan layak.</p>
            </x-ui.card>

            <x-ui.card>
                <h2 class="mb-2 text-base font-extrabold text-primary-900">Pendamping</h2>
                @if ($orientation->mentor)
                    <p class="text-sm text-ink"><span class="font-semibold">{{ $orientation->mentor->name }}</span> <span class="text-xs text-muted">{{ $orientation->mentor->employee_number }} · {{ $orientation->mentor->position }}</span></p>
                @else
                    <p class="text-sm text-muted">Belum ditunjuk.</p>
                @endif
                @if ($isUnitHead)
                    <form wire:submit="assignMentor" class="mt-3 flex items-end gap-2">
                        <div class="flex-1">
                            <flux:select wire:model="mentor" label="{{ $orientation->mentor ? 'Ganti pendamping' : 'Tunjuk pendamping' }}" description="Pegawai aktif berprofesi sama di unit yang sama.">
                                <flux:select.option value="">Pilih pegawai</flux:select.option>
                                @foreach ($mentorOptions as $option)
                                    <flux:select.option value="{{ $option->id }}">{{ $option->employee_number }} · {{ $option->name }}</flux:select.option>
                                @endforeach
                            </flux:select>
                        </div>
                        <flux:button type="submit" variant="primary">Simpan</flux:button>
                    </form>
                @endif
            </x-ui.card>
        </div>
    </div>

    @if (in_array(true, $canCheck, true))
        <flux:modal name="item-note" class="w-full max-w-md">
            <form wire:submit="checkWithNote" class="space-y-4">
                <h2 class="text-lg font-extrabold text-primary-900">Centang kegiatan orientasi</h2>
                <flux:textarea wire:model="itemNote" label="Catatan (opsional)" rows="3" placeholder="mis. Dijalani bersama pendamping pada shift pagi" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Centang</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif

    @if ($isUnitHead)
        <flux:modal name="complete-orientation" class="w-full max-w-md">
            <form wire:submit="complete" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Evaluasi akhir orientasi</h2>
                    <p class="text-sm text-muted">{{ $employee->name }} dinyatakan layak bekerja mandiri. Orientasi {{ $orientation->orientation_number }} selesai dan tidak bisa diubah lagi.</p>
                </div>
                <flux:textarea wire:model="evaluationNote" label="Catatan evaluasi (opsional)" rows="3" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Layak bekerja mandiri</flux:button>
                </div>
            </form>
        </flux:modal>

        <flux:modal name="extend-orientation" class="w-full max-w-md">
            <form wire:submit="extend" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Perpanjang orientasi</h2>
                    <p class="text-sm text-muted">Rencana selesai saat ini {{ $orientation->planned_end_on->translatedFormat('d M Y') }}.</p>
                </div>
                <flux:input wire:model="plannedEndOn" type="date" label="Rencana selesai yang baru" />
                <flux:textarea wire:model="evaluationNote" label="Alasan perpanjangan" rows="3" placeholder="mis. Masih perlu pendampingan triase pasien gawat darurat" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Perpanjang</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
