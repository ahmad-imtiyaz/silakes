<div>
    <a href="{{ route('sim.quality.incidents', $workspace) }}" wire:navigate class="mb-3 inline-flex items-center gap-1 text-sm font-semibold text-primary-700 hover:underline"><flux:icon.arrow-left class="size-4" /> Insiden Keselamatan Pasien</a>

    <x-ui.page-header :title="$incident->incident_number.' · '.$incident->case_code" :description="$incident->unit->name.' · kejadian '.$incident->occurred_at->translatedFormat('d M Y H.i')">
        <x-slot:actions>
            <flux:button icon="printer" href="{{ route('sim.quality.incident.print', [$workspace, $incident->id]) }}" target="_blank">Cetak laporan{{ $rca ? ' & RCA' : '' }}</flux:button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 flex flex-wrap gap-2">
        <x-ui.chip :tone="$incident->incident_type->color()">{{ $incident->incident_type->label() }}</x-ui.chip>
        @if ($incident->grade)<x-ui.chip :tone="$incident->grade->color()">Grading {{ $incident->grade->label() }} ({{ $incident->grade->riskLabel() }})</x-ui.chip>@endif
        @if ($incident->investigation)<x-ui.chip tone="info">{{ $incident->investigation->label() }}</x-ui.chip>@endif
        <x-ui.chip :tone="$incident->status->color()" dot>{{ $incident->status->label() }}</x-ui.chip>
        @if ($incident->isReviewLate())<x-ui.chip tone="danger">Telaah lewat 2 × 24 jam</x-ui.chip>@endif
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <x-ui.card>
                <h2 class="mb-3 text-base font-extrabold text-primary-900">Laporan pelapor</h2>
                <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                    <div><dt class="text-xs text-muted">Dilaporkan</dt><dd>{{ $incident->reported_at->translatedFormat('d M Y H.i') }} · {{ $incident->reporter?->name ?? $incident->reporter_label ?? '–' }}{{ $incident->reporter_sim_role ? ' ('.(\App\Enums\SimRole::tryFrom($incident->reporter_sim_role)?->label() ?? '').')' : '' }}</dd></div>
                    <div><dt class="text-xs text-muted">Jenis menurut pelapor</dt><dd>{{ $incident->reported_type->label() }}</dd></div>
                    <div><dt class="text-xs text-muted">Kode kasus latihan</dt><dd class="font-mono">{{ $incident->case_code }}</dd></div>
                    <div><dt class="text-xs text-muted">No. RM fiktif</dt><dd class="font-mono">{{ $incident->patient?->rm_number ?? '–' }}</dd></div>
                </dl>
                <div class="mt-4 text-sm"><div class="text-xs text-muted">Kronologi</div><p class="mt-0.5 whitespace-pre-line text-ink-2">{{ $incident->chronology }}</p></div>
                <div class="mt-3 text-sm"><div class="text-xs text-muted">Tindakan segera</div><p class="mt-0.5 whitespace-pre-line text-ink-2">{{ $incident->immediate_action }}</p></div>
            </x-ui.card>

            <x-ui.card>
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-extrabold text-primary-900">Telaah awal & grading</h2>
                    <span class="text-xs text-muted">Tenggat {{ $incident->review_due_at->translatedFormat('d M Y H.i') }}</span>
                </div>
                @if ($incident->status === \App\Enums\IncidentStatus::Reported)
                    @if ($canReview)
                        <form wire:submit="submitReview" class="space-y-4">
                            <div class="grid gap-3 sm:grid-cols-3">
                                <flux:select wire:model="rType" label="Jenis insiden">
                                    @foreach ($types as $t)
                                        <flux:select.option value="{{ $t->value }}">{{ $t->label() }}</flux:select.option>
                                    @endforeach
                                </flux:select>
                                <flux:select wire:model.live="rImpact" label="Dampak">
                                    <flux:select.option value="">Pilih</flux:select.option>
                                    @foreach ($impacts as $value => $label)
                                        <flux:select.option value="{{ $value }}">{{ $value }} · {{ $label }}</flux:select.option>
                                    @endforeach
                                </flux:select>
                                <flux:select wire:model.live="rProbability" label="Probabilitas">
                                    <flux:select.option value="">Pilih</flux:select.option>
                                    @foreach ($probabilities as $value => $label)
                                        <flux:select.option value="{{ $value }}">{{ $value }} · {{ $label }}</flux:select.option>
                                    @endforeach
                                </flux:select>
                            </div>
                            @if ($preview)
                                <div class="{{ $preview->cellClass() }} rounded-xl px-4 py-3 text-sm">
                                    <strong>Grading {{ $preview->label() }}</strong> (risiko {{ $preview->riskLabel() }}): {{ $preview->followUp() }}.
                                </div>
                            @endif
                            <flux:radio.group wire:model="rInvestigation" label="Cara investigasi">
                                @foreach ($investigations as $inv)
                                    <flux:radio value="{{ $inv->value }}" label="{{ $inv->label() }}" :disabled="$preview?->requiresRca() && $inv === \App\Enums\InvestigationKind::Simple" />
                                @endforeach
                            </flux:radio.group>
                            <flux:textarea wire:model="rNote" label="Catatan telaah" rows="3" placeholder="Alasan jenis, dampak, dan probabilitas yang dipilih." />
                            <div class="flex justify-end"><flux:button type="submit" variant="primary" icon="check">Simpan telaah</flux:button></div>
                        </form>
                    @else
                        <p class="text-sm text-muted">Menunggu telaah awal oleh Tim Mutu.</p>
                    @endif
                @else
                    <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                        <div><dt class="text-xs text-muted">Ditelaah</dt><dd>{{ $incident->reviewed_at?->translatedFormat('d M Y H.i') }} · {{ $incident->reviewer?->name ?? 'Tim Mutu' }}</dd></div>
                        <div><dt class="text-xs text-muted">Dampak × probabilitas</dt><dd>{{ $incident->impact }} ({{ $impacts[$incident->impact] ?? '' }}) × {{ $incident->probability }} ({{ \Illuminate\Support\Str::before($probabilities[$incident->probability] ?? '', ' (') }})</dd></div>
                    </dl>
                    <p class="mt-3 whitespace-pre-line text-sm text-ink-2">{{ $incident->review_note }}</p>
                @endif
            </x-ui.card>

            @if ($incident->investigation === \App\Enums\InvestigationKind::Simple)
                <x-ui.card>
                    <h2 class="mb-1 text-base font-extrabold text-primary-900">Investigasi sederhana</h2>
                    <p class="mb-3 text-xs text-muted">Ringkas sebab dan pelajaran, lalu buat tindak lanjut ber-PJ dan bertenggat.</p>
                    @if ($canReview && $isOpen)
                        <flux:textarea wire:model="findings" rows="3" placeholder="Sebab yang ditemukan dan pelajaran untuk unit." />
                        <div class="mt-3 flex flex-wrap justify-end gap-2">
                            <flux:button icon="plus" wire:click="actionForIncident">Buat tindak lanjut</flux:button>
                            <flux:button variant="primary" wire:click="saveFindings">Simpan hasil</flux:button>
                        </div>
                    @else
                        <p class="whitespace-pre-line text-sm text-ink-2">{{ $incident->simple_findings ?: 'Belum dicatat.' }}</p>
                    @endif
                </x-ui.card>
            @endif

            @if ($rca)
                <x-ui.card>
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-extrabold text-primary-900">Lembar {{ $rca->rca_number }} · analisis akar masalah</h2>
                            <p class="text-xs text-muted">Kronologi, faktor penyebab + bukti, analisis "mengapa" bertingkat, akar masalah, rekomendasi, dan tindakan perbaikan.</p>
                        </div>
                        <x-ui.chip :tone="$rca->status->color()" dot>{{ $rca->status->label() }}</x-ui.chip>
                    </div>

                    @if ($rca->status === \App\Enums\RcaStatus::Draft && $canReview)
                        <div class="space-y-5">
                            <flux:input wire:model="rcaTeam" label="Tim RCA" placeholder="Peran yang terlibat (bukan nama orang nyata)" />

                            <div>
                                <div class="mb-1 text-sm font-semibold">Kronologi</div>
                                <div class="space-y-2">
                                    @foreach ($rcaTimeline as $i => $row)
                                        <div class="flex gap-2" wire:key="tl-{{ $i }}">
                                            <flux:input type="datetime-local" wire:model="rcaTimeline.{{ $i }}.time" class="max-w-52" />
                                            <flux:input wire:model="rcaTimeline.{{ $i }}.event" placeholder="Kejadian" class="flex-1" />
                                            <flux:button variant="ghost" icon="x-mark" wire:click="removeTimelineRow({{ $i }})" aria-label="Hapus baris" />
                                        </div>
                                    @endforeach
                                </div>
                                <flux:button size="sm" variant="ghost" icon="plus" class="mt-1" wire:click="addTimelineRow">Tambah baris</flux:button>
                            </div>

                            <div>
                                <div class="mb-1 text-sm font-semibold">Faktor penyebab & bukti</div>
                                <div class="space-y-2">
                                    @foreach ($rcaCauses as $i => $row)
                                        <div class="grid gap-2 rounded-xl border border-line p-2 md:grid-cols-[12rem_1fr_1fr_auto]" wire:key="cause-{{ $i }}">
                                            <flux:select wire:model="rcaCauses.{{ $i }}.category">
                                                <flux:select.option value="">Kategori</flux:select.option>
                                                @foreach ($causeCategories as $key => $label)
                                                    <flux:select.option value="{{ $key }}">{{ $label }}</flux:select.option>
                                                @endforeach
                                            </flux:select>
                                            <flux:input wire:model="rcaCauses.{{ $i }}.description" placeholder="Uraian faktor" />
                                            <flux:input wire:model="rcaCauses.{{ $i }}.evidence" placeholder="Bukti (dokumen, observasi, wawancara)" />
                                            <flux:button variant="ghost" icon="x-mark" wire:click="removeCauseRow({{ $i }})" aria-label="Hapus faktor" />
                                        </div>
                                    @endforeach
                                </div>
                                <flux:button size="sm" variant="ghost" icon="plus" class="mt-1" wire:click="addCauseRow">Tambah faktor</flux:button>
                            </div>

                            <div>
                                <div class="mb-1 text-sm font-semibold">Analisis "mengapa" bertingkat</div>
                                <div class="space-y-2">
                                    @foreach ($rcaWhys as $i => $why)
                                        <flux:input wire:key="why-{{ $i }}" wire:model="rcaWhys.{{ $i }}" :placeholder="'Mengapa ke-'.($i + 1)" />
                                    @endforeach
                                </div>
                                <flux:button size="sm" variant="ghost" icon="plus" class="mt-1" wire:click="addWhy">Tambah tingkat</flux:button>
                            </div>

                            <flux:textarea wire:model="rcaRoot" label="Akar masalah" rows="2" />
                            <flux:textarea wire:model="rcaRecommendation" label="Rekomendasi" rows="2" />

                            <div class="flex flex-wrap justify-end gap-2">
                                <flux:button icon="plus" wire:click="actionForRca">Buat tindak lanjut dari RCA</flux:button>
                                <flux:button wire:click="saveRca">Simpan draf</flux:button>
                                <flux:button variant="primary" icon="lock-closed" wire:click="finalizeRca" wire:confirm="Finalkan lembar RCA? Lembar final tidak bisa diubah.">Finalkan RCA</flux:button>
                            </div>
                        </div>
                    @else
                        @include('livewire.simulation.quality._rca-sheet', ['rca' => $rca])
                    @endif
                </x-ui.card>
            @endif
        </div>

        <div class="space-y-6">
            <x-ui.card>
                <h2 class="mb-3 text-base font-extrabold text-primary-900">Tindak lanjut tertaut</h2>
                @include('livewire.simulation.quality._action-list', ['actions' => $actions])
            </x-ui.card>

            @if ($canReview && $incident->status === \App\Enums\IncidentStatus::Investigating)
                <x-ui.card class="border-success/30 bg-success-bg/40">
                    <h2 class="text-sm font-extrabold text-primary-900">Selesaikan laporan</h2>
                    <p class="mt-1 text-xs text-muted">Syarat: {{ $incident->investigation === \App\Enums\InvestigationKind::Rca ? 'lembar RCA sudah final.' : 'hasil investigasi dicatat dan ada paling sedikit satu tindak lanjut.' }} Tindak lanjut tetap dipantau sampai diverifikasi efektif.</p>
                    <flux:button size="sm" variant="primary" icon="check-badge" class="mt-3" wire:click="openClose">Selesaikan</flux:button>
                </x-ui.card>
            @endif

            @if ($incident->status === \App\Enums\IncidentStatus::Closed)
                <x-ui.card>
                    <h2 class="text-sm font-extrabold text-primary-900">Selesai</h2>
                    <p class="mt-1 text-sm text-ink-2">{{ $incident->closed_at?->translatedFormat('d M Y H.i') }}{{ $incident->closing_note ? ' · '.$incident->closing_note : '' }}</p>
                </x-ui.card>
            @endif
        </div>
    </div>

    @if ($canReview)
    <flux:modal name="incident-close" class="w-full max-w-md">
        <form wire:submit="closeIncident" class="space-y-4">
            <flux:heading size="lg">Selesaikan laporan {{ $incident->incident_number }}</flux:heading>
            <flux:textarea wire:model="closeNote" label="Catatan penutup (opsional)" rows="2" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Selesaikan</flux:button>
            </div>
        </form>
    </flux:modal>

    @include('livewire.simulation.quality._action-modal')
    @endif
</div>
