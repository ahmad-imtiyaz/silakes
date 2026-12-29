<div>
    <x-ui.page-header :title="$analysis ? 'Lembar ABK '.$analysis->analysis_number : 'Susun Lembar ABK'" :back="route('sim.hr.workloads', $workspace)" back-label="Kembali ke Analisis Beban Kerja"
        :description="$analysis ? $analysis->profession.' · '.$analysis->serviceUnit->name.' · tahun '.$analysis->year : 'Dokumen Bu Arum: kegiatan, volume, norma waktu, waktu kerja efektif, dan unsur penunjang; tampilkan asumsi, kebutuhan, tenaga tersedia, serta selisih.'">
        <x-slot:actions>
            @if ($analysis)
                <flux:button icon="printer" :href="route('sim.hr.workload.print', [$workspace, $analysis->id])" target="_blank">Cetak lembar perhitungan</flux:button>
            @endif
            @if ($staffRequest)
                <flux:button icon="user-plus" :href="route('sim.hr.staff-request', [$workspace, $staffRequest->id])" wire:navigate>Permintaan tenaga {{ $staffRequest->request_number }}</flux:button>
            @elseif ($canRecruit)
                <flux:button variant="primary" icon="user-plus" :href="route('sim.hr.staff-request.create', [$workspace, 'abk' => $analysis->id])" wire:navigate>Buat permintaan tenaga</flux:button>
            @endif
            @if ($canEdit)
                @if ($analysis)
                    <flux:button variant="ghost" icon="trash" wire:click="delete" wire:confirm="Hapus draf {{ $analysis->analysis_number }}?">Hapus draf</flux:button>
                @endif
                <flux:button icon="check" wire:click="save">Simpan draf</flux:button>
                <flux:button variant="primary" icon="lock-closed" wire:click="finalize" wire:confirm="Finalisasi lembar ABK ini? Kebutuhan dan tenaga tersedia saat ini akan dibekukan.">Finalisasi</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-primary-200 bg-primary-50 p-4 text-sm text-primary-700">
        @if ($analysis)
            <x-ui.chip :tone="$analysis->status->color()" dot>{{ $analysis->status->label() }}</x-ui.chip>
        @else
            <x-ui.chip tone="gray" dot>Baru</x-ui.chip>
        @endif
        <span>{{ $nextStep }}</span>
    </div>

    <div class="grid gap-6 xl:grid-cols-5">
        <div class="space-y-6 xl:col-span-3">
            @if ($canEdit)
                <x-ui.card>
                    <h2 class="text-base font-extrabold text-primary-900">Unit, profesi, dan asumsi waktu kerja</h2>
                    <div class="mt-4 grid gap-4 sm:grid-cols-3">
                        <flux:select wire:model.live="unit" label="Unit">
                            <flux:select.option value="">— pilih unit —</flux:select.option>
                            @foreach ($units as $option)
                                <flux:select.option value="{{ $option->id }}">{{ $option->name }} ({{ $option->code }})</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:select wire:model.live="profession" label="Profesi (jenis tenaga)">
                            <flux:select.option value="">— pilih profesi —</flux:select.option>
                            @foreach ($professions as $option)
                                <flux:select.option value="{{ $option }}">{{ $option }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:input wire:model="year" type="number" min="2000" max="2100" label="Tahun analisis" />
                        <flux:input wire:model.live.debounce.500ms="workingDays" type="number" min="1" max="366" label="Hari kerja setahun" />
                        <flux:input wire:model.live.debounce.500ms="annualLeaveDays" type="number" min="0" max="366" label="Cuti tahunan (hari)" />
                        <flux:input wire:model.live.debounce.500ms="holidayDays" type="number" min="0" max="366" label="Libur nasional (hari)" />
                        <flux:input wire:model.live.debounce.500ms="trainingDays" type="number" min="0" max="366" label="Pendidikan/pelatihan (hari)" />
                        <flux:input wire:model.live.debounce.500ms="otherAbsenceDays" type="number" min="0" max="366" label="Ketidakhadiran lain (hari)" />
                        <flux:input wire:model.live.debounce.500ms="effectiveHours" type="number" min="0.5" max="24" step="0.5" label="Jam kerja efektif per hari" />
                    </div>
                </x-ui.card>

                <x-ui.card padding="p-0" class="overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-3">
                        <div>
                            <h2 class="text-base font-extrabold text-primary-900">Kegiatan</h2>
                            <p class="text-xs text-muted">Kegiatan pokok: volume setahun × norma waktu per hasil. Tugas penunjang: frekuensi setahun × waktu per kegiatan.</p>
                        </div>
                        <div class="flex gap-2">
                            <flux:button size="sm" icon="plus" wire:click="addMain">Kegiatan pokok</flux:button>
                            <flux:button size="sm" icon="plus" wire:click="addSupport">Tugas penunjang</flux:button>
                        </div>
                    </div>
                    <div class="divide-y divide-line">
                        @foreach ($activities as $index => $activity)
                            @php($isMain = $activity['kind'] === \App\Enums\WorkloadActivityKind::Main->value)
                            <div wire:key="activity-{{ $index }}" class="grid gap-3 px-5 py-4 md:grid-cols-12">
                                <div class="flex items-center md:col-span-12">
                                    <x-ui.chip :tone="$isMain ? 'info' : 'gray'">{{ $isMain ? 'Kegiatan pokok' : 'Tugas penunjang' }}</x-ui.chip>
                                    <flux:button size="sm" variant="ghost" icon="trash" class="ml-auto" wire:click="removeActivity({{ $index }})">Hapus baris</flux:button>
                                </div>
                                <div class="md:col-span-6"><flux:input wire:model.live.debounce.500ms="activities.{{ $index }}.name" size="sm" :label="$isMain ? 'Kegiatan' : 'Tugas penunjang'" :placeholder="$isMain ? 'mis. Pengodean diagnosis' : 'mis. Rapat koordinasi unit'" /></div>
                                <div class="md:col-span-2"><flux:input wire:model.live.debounce.500ms="activities.{{ $index }}.volume" type="number" min="0" step="any" size="sm" :label="$isMain ? 'Volume setahun' : 'Frekuensi setahun'" /></div>
                                <div class="md:col-span-2"><flux:input wire:model="activities.{{ $index }}.output_unit" size="sm" label="Satuan" :placeholder="$isMain ? 'berkas' : 'kali'" /></div>
                                <div class="md:col-span-2"><flux:input wire:model.live.debounce.500ms="activities.{{ $index }}.minutes_per_unit" type="number" min="0" step="any" size="sm" :label="$isMain ? 'Norma waktu (menit)' : 'Waktu (menit)'" /></div>
                            </div>
                        @endforeach
                    </div>
                </x-ui.card>

                <x-ui.card>
                    <h2 class="text-base font-extrabold text-primary-900">Usulan tenaga</h2>
                    <div class="mt-4 grid gap-4 sm:grid-cols-3">
                        <flux:input wire:model="proposedChange" type="number" min="-99" max="99" label="Usulan (+ tambah / − kurangi)" description="Kosong = ikuti hasil hitung." />
                        <div class="sm:col-span-2"><flux:textarea wire:model="proposalNote" label="Keterangan usulan" rows="2" description="Wajib bila usulan berbeda dari hasil hitung." /></div>
                    </div>
                    <div class="mt-4"><flux:textarea wire:model="notes" label="Catatan lembar (opsional)" rows="2" /></div>
                </x-ui.card>
            @elseif ($analysis)
                <x-ui.card>
                    <h2 class="text-base font-extrabold text-primary-900">Asumsi waktu kerja</h2>
                    <dl class="mt-3 grid gap-4 text-sm sm:grid-cols-3">
                        <div><dt class="text-xs text-muted">Hari kerja setahun</dt><dd class="font-semibold text-ink">{{ $analysis->working_days }} hari</dd></div>
                        <div><dt class="text-xs text-muted">Cuti tahunan</dt><dd class="font-semibold text-ink">{{ $analysis->annual_leave_days }} hari</dd></div>
                        <div><dt class="text-xs text-muted">Libur nasional</dt><dd class="font-semibold text-ink">{{ $analysis->holiday_days }} hari</dd></div>
                        <div><dt class="text-xs text-muted">Pendidikan/pelatihan</dt><dd class="font-semibold text-ink">{{ $analysis->training_days }} hari</dd></div>
                        <div><dt class="text-xs text-muted">Ketidakhadiran lain</dt><dd class="font-semibold text-ink">{{ $analysis->other_absence_days }} hari</dd></div>
                        <div><dt class="text-xs text-muted">Jam kerja efektif</dt><dd class="font-semibold text-ink">{{ angka($analysis->effective_hours_per_day) }} jam/hari</dd></div>
                    </dl>
                    @if ($analysis->notes)<p class="mt-3 text-sm text-ink-2">Catatan: {{ $analysis->notes }}</p>@endif
                </x-ui.card>
                <x-ui.card padding="p-0" class="overflow-hidden">
                    <h2 class="border-b border-line px-5 py-3 text-base font-extrabold text-primary-900">Kegiatan</h2>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                                <tr><th class="px-5 py-2.5">Jenis</th><th class="px-4 py-2.5">Kegiatan</th><th class="px-4 py-2.5 text-right">Volume/frekuensi</th><th class="px-5 py-2.5 text-right">Norma waktu</th></tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($analysis->activities as $activity)
                                    <tr wire:key="activity-ro-{{ $activity->id }}">
                                        <td class="px-5 py-2.5"><x-ui.chip :tone="$activity->kind === \App\Enums\WorkloadActivityKind::Main ? 'info' : 'gray'">{{ $activity->kind->label() }}</x-ui.chip></td>
                                        <td class="px-4 py-2.5 text-ink">{{ $activity->name }}</td>
                                        <td class="px-4 py-2.5 text-right tabular-nums">{{ angka($activity->volume) }} {{ $activity->output_unit }}</td>
                                        <td class="px-5 py-2.5 text-right tabular-nums">{{ angka($activity->minutes_per_unit) }} menit</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-ui.card>
            @endif
        </div>

        <div class="xl:col-span-2">
            <x-ui.card class="xl:sticky xl:top-6">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-base font-extrabold text-primary-900">Hasil hitung</h2>
                    <div wire:loading.delay class="text-xs text-muted">Menghitung…</div>
                </div>

                @if ($result === null)
                    <div class="mt-4 rounded-xl border border-warning bg-warning-bg p-3 text-sm text-warning-text">{{ $error ?? 'Lengkapi isian untuk melihat hasil hitung.' }}</div>
                @else
                    <dl class="mt-4 space-y-2 text-sm">
                        <div class="flex justify-between gap-3"><dt class="text-muted">Hari kerja tersedia</dt><dd class="font-semibold tabular-nums text-ink">{{ $result->availableDays }} hari</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-muted">Waktu kerja tersedia (WKT)</dt><dd class="text-right font-semibold tabular-nums text-ink">{{ angka($result->availableMinutes) }} menit<br><span class="text-xs font-normal text-muted">{{ angka($result->availableHours()) }} jam setahun</span></dd></div>
                    </dl>

                    <div class="mt-4 overflow-x-auto rounded-xl border border-line">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-surface font-semibold text-muted">
                                <tr><th class="px-3 py-2">Kegiatan pokok</th><th class="px-3 py-2 text-right">SBK</th><th class="px-3 py-2 text-right">Kebutuhan</th></tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($result->main as $row)
                                    <tr>
                                        <td class="px-3 py-2 text-ink-2">{{ $row->name }}<div class="text-muted">{{ angka($row->volume) }} × {{ angka($row->minutesPerUnit) }} = {{ angka($row->minutes) }} menit</div></td>
                                        <td class="px-3 py-2 text-right tabular-nums">{{ angka($row->standardWorkload ?? 0) }}</td>
                                        <td class="px-3 py-2 text-right font-semibold tabular-nums text-ink">{{ angka($row->need ?? 0, 2, false) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="border-t-2 border-line bg-surface font-semibold">
                                <tr><td colspan="2" class="px-3 py-2 text-right">Jumlah kebutuhan kegiatan pokok</td><td class="px-3 py-2 text-right tabular-nums">{{ angka($result->mainNeed, 2, false) }}</td></tr>
                            </tfoot>
                        </table>
                    </div>
                    <p class="mt-1 text-xs text-muted">SBK (standar beban kerja) = WKT ÷ norma waktu. Kebutuhan = volume ÷ SBK.</p>

                    <dl class="mt-4 space-y-2 text-sm">
                        <div class="flex justify-between gap-3"><dt class="text-muted">Waktu tugas penunjang</dt><dd class="font-semibold tabular-nums text-ink">{{ angka($result->supportMinutes) }} menit</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-muted">FTP = penunjang ÷ WKT</dt><dd class="font-semibold tabular-nums text-ink">{{ angka($result->supportFactor * 100) }}%</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-muted">STP = 1 ÷ (1 − FTP)</dt><dd class="font-semibold tabular-nums text-ink">{{ angka($result->supportStandard, 4) }}</dd></div>
                        <div class="flex justify-between gap-3 border-t border-line pt-2"><dt class="text-muted">Kebutuhan = {{ angka($result->mainNeed, 2, false) }} × {{ angka($result->supportStandard, 4) }}</dt><dd class="text-right font-semibold tabular-nums text-ink">{{ angka($result->required, 2, false) }}<br><span class="text-xs font-normal text-muted">dibulatkan {{ $result->requiredRounded }} orang</span></dd></div>
                    </dl>

                    <div class="mt-4 grid grid-cols-3 gap-2 text-center">
                        <div class="rounded-xl bg-primary-50 p-3"><div class="text-xs text-muted">Kebutuhan</div><div class="font-display text-2xl font-extrabold text-primary-800">{{ $result->requiredRounded }}</div><div class="text-xs text-muted">orang</div></div>
                        <div class="rounded-xl bg-surface p-3"><div class="text-xs text-muted">Tersedia</div><div class="font-display text-2xl font-extrabold text-ink">{{ $available ?? '–' }}</div><div class="text-xs text-muted">pegawai aktif</div></div>
                        @php($gap = $available !== null ? $result->gap($available) : null)
                        <div @class(['rounded-xl p-3', 'bg-danger-bg' => ($gap ?? 0) < 0, 'bg-success-bg' => ($gap ?? 0) >= 0])>
                            <div class="text-xs text-muted">Selisih</div>
                            <div @class(['font-display text-2xl font-extrabold', 'text-danger-text' => ($gap ?? 0) < 0, 'text-success-text' => ($gap ?? 0) >= 0])>{{ $gap === null ? '–' : ($gap > 0 ? '+'.$gap : $gap) }}</div>
                            <div class="text-xs text-muted">{{ $gap === null ? 'pilih unit & profesi' : ($gap < 0 ? 'kurang' : ($gap > 0 ? 'lebih' : 'cukup')) }}</div>
                        </div>
                    </div>

                    @if ($available !== null)
                        @php($suggested = $result->suggestedChange($available))
                        @php($proposed = $analysis && ! $analysis->isDraft() ? $analysis->proposed_change : (is_numeric($proposedChange) ? (int) $proposedChange : $suggested))
                        <div class="mt-4 rounded-xl border border-line p-3 text-sm">
                            <div class="text-ink-2">Usulan sesuai hitungan: <span class="font-semibold text-ink">{{ $suggested > 0 ? 'tambah '.$suggested : ($suggested < 0 ? 'kurangi '.abs($suggested) : 'tetap') }}</span></div>
                            <div class="text-ink-2">Usulan tenaga: <span class="font-semibold text-ink">{{ $proposed > 0 ? 'tambah '.$proposed.' orang' : ($proposed < 0 ? 'kurangi '.abs($proposed).' orang' : 'tetap') }}</span></div>
                            @if ($analysis?->proposal_note && ! $canEdit)<p class="mt-1 text-xs text-muted">Keterangan: {{ $analysis->proposal_note }}</p>@endif
                        </div>
                    @endif
                @endif

                @if ($skipped > 0)
                    <p class="mt-3 text-xs text-warning-text">{{ $skipped }} baris kegiatan belum lengkap dan belum ikut dihitung.</p>
                @endif

                @if ($analysis)
                    <dl class="mt-4 space-y-1 border-t border-line pt-3 text-xs text-muted">
                        <div>Disusun: {{ $analysis->preparer?->name ?? 'Paket data' }}{{ $preparerRole ? ' ('.$preparerRole.')' : '' }}</div>
                        @if ($analysis->finalized_at)<div>Final: {{ $analysis->finalizer?->name ?? '–' }} · {{ $analysis->finalized_at->translatedFormat('d M Y H:i') }}</div>@endif
                    </dl>
                @endif
            </x-ui.card>
        </div>
    </div>
</div>
