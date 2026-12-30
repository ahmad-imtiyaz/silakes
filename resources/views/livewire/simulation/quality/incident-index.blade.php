<div>
    <x-ui.page-header title="Insiden Keselamatan Pasien" description="Melaporkan dan menelaah insiden fiktif, lalu membuat tindakan yang tertaut ke laporan. Pasien ditulis dengan kode kasus latihan; detail laporan hanya untuk pelapornya, Tim Mutu, Pimpinan, dan dosen.">
        <x-slot:actions>
            @if ($register)
                <flux:button icon="printer" href="{{ route('sim.quality.incidents.print', $workspace) }}" target="_blank">Cetak register</flux:button>
            @endif
            @if ($canReport)
                <flux:button variant="primary" icon="megaphone" wire:click="openReport">Laporkan insiden</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <x-ui.stat :label="$register ? 'Di register' : 'Laporan saya'" :value="angka($counts['all'])" icon="clipboard-document-list" />
        <x-ui.stat label="Menunggu telaah" :value="angka($counts['reported'])" icon="clock" tone="warning" hint="Tenggat 2 × 24 jam" />
        <x-ui.stat label="Telaah terlambat" :value="angka($counts['late'])" icon="exclamation-triangle" :tone="$counts['late'] > 0 ? 'danger' : 'success'" hint="Lewat 2 × 24 jam" />
        <x-ui.stat label="Diinvestigasi" :value="angka($counts['investigating'])" icon="magnifying-glass" tone="sky" hint="Sederhana atau RCA" />
        <x-ui.stat label="Selesai" :value="angka($counts['closed'])" icon="check-badge" tone="success" />
    </div>

    <div class="mb-6 grid gap-4 xl:grid-cols-3">
        @if ($incidentCase)
            <x-ui.card class="border-warning/40 bg-warning-bg/40 xl:col-span-2">
                <div class="flex items-start gap-3">
                    <flux:icon.document-magnifying-glass class="mt-0.5 size-5 shrink-0 text-warning-text" />
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-sm font-extrabold text-primary-900">Kasus latihan {{ $incidentCase['code'] }}</h2>
                            <x-ui.chip tone="warning">{{ $incidentCase['title'] }}</x-ui.chip>
                        </div>
                        <div class="mt-2 space-y-1.5 text-sm text-ink-2">
                            @foreach ($incidentCase['text'] as $paragraph)
                                <p>{{ $paragraph }}</p>
                            @endforeach
                        </div>
                        @if ($canReport)
                            <flux:button size="sm" class="mt-3" icon="megaphone" wire:click="openReport(true)">Laporkan kasus ini</flux:button>
                        @endif
                    </div>
                </div>
            </x-ui.card>
        @endif
        <x-ui.card @class(['xl:col-span-3' => ! $incidentCase])>
            <h2 class="text-sm font-extrabold text-primary-900">Matriks grading (skala latihan)</h2>
            <p class="mb-2 text-xs text-muted">Dampak × probabilitas. Biru & Hijau: investigasi sederhana. Kuning & Merah: RCA wajib.</p>
            <table class="w-full table-fixed text-center text-[11px]">
                <thead>
                    <tr class="text-muted"><th class="w-12 text-left font-semibold">P \ D</th>@foreach ($impactsLabels = \App\Enums\IncidentGrade::IMPACTS as $d => $label)<th class="font-semibold" title="{{ $label }}">{{ $d }}</th>@endforeach</tr>
                </thead>
                <tbody>
                    @foreach (array_reverse(\App\Enums\IncidentGrade::PROBABILITIES, true) as $p => $plabel)
                        <tr>
                            <th class="text-left font-semibold text-muted" title="{{ $plabel }}">{{ $p }}</th>
                            @foreach ($impactsLabels as $d => $label)
                                @php($cell = \App\Enums\IncidentGrade::fromMatrix($d, $p))
                                <td class="p-0.5"><span class="{{ $cell->cellClass() }} block rounded py-1 font-semibold">{{ $cell->label() }}</span></td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-ui.card>
    </div>

    <x-ui.card class="mb-4">
        <div class="grid gap-3 md:grid-cols-4">
            <flux:select wire:model.live="status" label="Status">
                <flux:select.option value="">Semua status</flux:select.option>
                @foreach ($statuses as $s)
                    <flux:select.option value="{{ $s->value }}">{{ $s->label() }}</flux:select.option>
                @endforeach
                <flux:select.option value="terlambat">Lewat 2 × 24 jam (belum ditelaah)</flux:select.option>
            </flux:select>
            <flux:select wire:model.live="type" label="Jenis">
                <flux:select.option value="">Semua jenis</flux:select.option>
                @foreach ($types as $t)
                    <flux:select.option value="{{ $t->value }}">{{ $t->label() }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model.live="grade" label="Grading">
                <flux:select.option value="">Semua grading</flux:select.option>
                @foreach ($grades as $g)
                    <flux:select.option value="{{ $g->value }}">{{ $g->label() }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:input wire:model.live.debounce.400ms="search" label="Cari" icon="magnifying-glass" placeholder="No. insiden atau kode kasus" />
        </div>
    </x-ui.card>

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div class="overflow-x-auto" wire:loading.class="opacity-60" wire:target="status,type,grade,search">
            <table class="w-full text-sm">
                <thead class="bg-surface text-left text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-5 py-3">No. insiden</th>
                        <th class="px-5 py-3">Kejadian</th>
                        <th class="px-5 py-3">Lokasi</th>
                        <th class="px-5 py-3">Jenis</th>
                        <th class="px-5 py-3">Grading</th>
                        <th class="px-5 py-3">Telaah awal</th>
                        <th class="px-5 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($incidents as $incident)
                        <tr wire:key="inc-{{ $incident->id }}" class="hover:bg-surface/60">
                            <td class="px-5 py-3">
                                @if ($detailAllowed[$incident->id])
                                    <a href="{{ route('sim.quality.incident', [$workspace, $incident->id]) }}" wire:navigate class="font-mono font-semibold text-primary-700 hover:underline">{{ $incident->incident_number }}</a>
                                    <div class="text-xs text-muted">{{ $incident->case_code }}</div>
                                @else
                                    <span class="font-mono font-semibold">{{ $incident->incident_number }}</span>
                                    <div class="text-xs text-muted">Detail terbatas</div>
                                @endif
                            </td>
                            <td class="px-5 py-3 whitespace-nowrap">{{ $incident->occurred_at->translatedFormat('d M Y H.i') }}</td>
                            <td class="px-5 py-3">{{ $incident->unit->name }}</td>
                            <td class="px-5 py-3"><x-ui.chip :tone="$incident->incident_type->color()">{{ \Illuminate\Support\Str::before($incident->incident_type->label(), ' –') }}</x-ui.chip></td>
                            <td class="px-5 py-3">
                                @if ($incident->grade)
                                    <x-ui.chip :tone="$incident->grade->color()">{{ $incident->grade->label() }}</x-ui.chip>
                                    @if ($incident->rca)
                                        <div class="mt-1 text-xs text-muted">{{ $incident->rca->rca_number }} · {{ $incident->rca->status->label() }}</div>
                                    @endif
                                @else
                                    <span class="text-muted">–</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-xs">
                                @if ($incident->reviewed_at)
                                    <div>{{ $incident->reviewed_at->translatedFormat('d M Y H.i') }}</div>
                                    @if ($incident->isReviewLate())<x-ui.chip tone="danger">Lewat 2 × 24 jam</x-ui.chip>@endif
                                @else
                                    <div class="text-muted">Tenggat {{ $incident->review_due_at->translatedFormat('d M Y H.i') }}</div>
                                    @if ($incident->isReviewLate())<x-ui.chip tone="danger">Lewat tenggat</x-ui.chip>@endif
                                @endif
                            </td>
                            <td class="px-5 py-3"><x-ui.chip :tone="$incident->status->color()" dot>{{ $incident->status->label() }}</x-ui.chip></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-8"><x-ui.empty-state title="Belum ada laporan insiden" description="{{ $canReport ? 'Laporkan kasus latihan dengan tombol Laporkan insiden.' : 'Ubah saringan atau tunggu laporan masuk.' }}" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($incidents->hasPages())
            <div class="border-t border-line px-5 py-3">{{ $incidents->links() }}</div>
        @endif
    </x-ui.card>

    <flux:modal name="incident-report" class="w-full max-w-xl">
        <form wire:submit="submitReport" class="space-y-4">
            <div>
                <flux:heading size="lg">Laporkan insiden</flux:heading>
                <flux:text class="mt-1">Tulis kode kasus latihan, bukan nama pasien. Laporan masuk ke Tim Mutu dengan tenggat telaah awal 2 × 24 jam.</flux:text>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <flux:input wire:model="report.case_code" label="Kode kasus latihan" placeholder="mis. KASUS-U04-01" />
                <flux:select wire:model="report.patient_id" label="No. RM fiktif (opsional)">
                    <flux:select.option value="">Tidak ditautkan</flux:select.option>
                    @foreach ($patients as $p)
                        <flux:select.option value="{{ $p->id }}">{{ $p->rm_number }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model="report.unit_id" label="Lokasi kejadian">
                    <flux:select.option value="">Pilih unit</flux:select.option>
                    @foreach ($units as $u)
                        <flux:select.option value="{{ $u->id }}">{{ $u->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input type="datetime-local" wire:model="report.occurred_at" label="Tanggal & jam kejadian" max="{{ now()->format('Y-m-d\TH:i') }}" />
            </div>
            <flux:select wire:model="report.incident_type" label="Jenis insiden (menurut pelapor)">
                <flux:select.option value="">Pilih jenis</flux:select.option>
                @foreach ($types as $t)
                    <flux:select.option value="{{ $t->value }}">{{ $t->label() }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:textarea wire:model="report.chronology" label="Kronologi" rows="4" placeholder="Apa yang terjadi, urut waktu, siapa yang terlibat (sebut peran, bukan nama)." />
            <flux:textarea wire:model="report.immediate_action" label="Tindakan segera yang sudah dilakukan" rows="2" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Kirim laporan</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
