<div>
    @php $P = \App\Enums\PerformanceReviewStatus::class; @endphp
    <x-ui.page-header :title="$review ? 'Penilaian Kinerja '.$review->review_number : 'Susun Penilaian Kinerja'" :back="route('sim.hr.performances', $workspace)" back-label="Kembali ke Penilaian Kinerja"
        :description="$employee ? $employee->name.' · '.$employee->employee_number.' · '.$employee->profession.' · '.($employee->serviceUnit?->name ?? '–') : 'Dokumen Bu Arum (pengembangan U-05A): kinerja. Nilai dihitung dari sasaran kerja dan data yang sudah ada di aplikasi.'">
        <x-slot:actions>
            @if ($review)
                <flux:button icon="printer" :href="route('sim.hr.performance.print', [$workspace, $review->id])" target="_blank">Cetak lembar penilaian</flux:button>
            @endif
            @if ($canEdit)
                <flux:button icon="check" wire:click="save">Simpan draf</flux:button>
                @if ($review)
                    <flux:button variant="primary" icon="paper-airplane" wire:click="submit" wire:confirm="Ajukan penilaian ini ke pegawai? Nilai komponen dihitung dan dibekukan saat diajukan.">Ajukan ke pegawai</flux:button>
                @endif
            @endif
            @if ($canRespond)
                <flux:button variant="primary" icon="chat-bubble-left-right" wire:click="openDecision('respond-review')">Beri tanggapan</flux:button>
            @endif
            @if ($canFinalize)
                <flux:button variant="ghost" icon="arrow-uturn-left" wire:click="openDecision('return-review')">Kembalikan ke Kepala Unit</flux:button>
                <flux:button variant="primary" icon="check-badge" wire:click="openDecision('finalize-review')">Tetapkan</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-primary-200 bg-primary-50 p-4 text-sm text-primary-700">
        @if ($review)
            <x-ui.chip :tone="$review->status->color()" dot>{{ $review->status->label() }}</x-ui.chip>
        @else
            <x-ui.chip tone="gray" dot>Baru</x-ui.chip>
        @endif
        <span>{{ $nextStep }}</span>
    </div>

    @if ($review?->decision_note && $review->status === $P::Returned)
        <div class="mb-6 rounded-2xl border border-warning bg-warning-bg p-4 text-sm text-warning-text"><span class="font-semibold">Alasan pengembalian Bagian SDM:</span> {{ $review->decision_note }}</div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            @if ($canEdit)
                <x-ui.card>
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div class="sm:col-span-3">
                            @if ($review)
                                <div class="text-xs text-muted">Pegawai</div>
                                <div class="font-semibold text-ink">{{ $employee->employee_number }} · {{ $employee->name }}</div>
                            @else
                                <flux:select wire:model.live="employeeId" label="Pegawai yang dinilai" description="Hanya pegawai aktif yang tidak punya penilaian berjalan.">
                                    <flux:select.option value="">Pilih pegawai</flux:select.option>
                                    @foreach ($employees as $option)
                                        <flux:select.option value="{{ $option->id }}">{{ $option->employee_number }} · {{ $option->name }} ({{ $option->position ?? $option->profession }}, {{ $option->serviceUnit?->code }})</flux:select.option>
                                    @endforeach
                                </flux:select>
                            @endif
                        </div>
                        @if ($employee)
                            <flux:input wire:model.live.debounce.500ms="periodStart" type="date" label="Awal periode" />
                            <flux:input wire:model.live.debounce.500ms="periodEnd" type="date" label="Akhir periode" description="Paling lambat hari ini." />
                            <div class="text-sm">
                                <div class="text-xs text-muted">Sumber sasaran kerja</div>
                                @if ($jobDescription)
                                    <a href="{{ route('sim.hr.job', [$workspace, $jobDescription->id]) }}" wire:navigate class="font-semibold text-primary hover:text-primary-700">{{ $jobDescription->job_number }} {{ $jobDescription->position }}</a>
                                    <div class="text-xs text-muted">versi {{ $jobDescription->version }}</div>
                                @else
                                    <div class="font-semibold text-danger-text">Belum ada uraian jabatan berlaku</div>
                                    <div class="text-xs text-muted">Susun di Analisis Jabatan dulu.</div>
                                @endif
                            </div>
                        @endif
                    </div>
                </x-ui.card>
            @elseif ($review)
                <x-ui.card>
                    <dl class="grid gap-4 text-sm sm:grid-cols-3">
                        <div><dt class="text-xs text-muted">Periode</dt><dd class="font-semibold text-ink">{{ $review->period_start->translatedFormat('d M Y') }} – {{ $review->period_end->translatedFormat('d M Y') }}</dd></div>
                        <div><dt class="text-xs text-muted">Jabatan</dt><dd class="font-semibold text-ink">{{ $employee->position ?? '–' }}</dd></div>
                        <div><dt class="text-xs text-muted">Sumber sasaran</dt><dd>@if ($jobDescription)<a href="{{ route('sim.hr.job', [$workspace, $jobDescription->id]) }}" wire:navigate class="font-semibold text-primary hover:text-primary-700">{{ $jobDescription->job_number }}</a> <span class="text-xs text-muted">versi {{ $jobDescription->version }}</span>@else – @endif</dd></div>
                    </dl>
                </x-ui.card>
            @endif

            @if ($employee)
                <x-ui.card padding="p-0" class="overflow-hidden">
                    <div class="flex flex-wrap items-center gap-3 border-b border-line px-5 py-3">
                        <h2 class="text-base font-extrabold text-primary-900">Sasaran kerja (S)</h2>
                        <span class="text-xs text-muted">Capaian = realisasi ÷ target, paling tinggi 100. Paling banyak {{ $maxGoals }} sasaran.</span>
                        @if ($canEdit && count($goals) < $maxGoals)
                            <span class="ml-auto"><flux:button size="sm" icon="plus" wire:click="addGoal">Tambah sasaran</flux:button></span>
                        @endif
                    </div>
                    @if ($goals === [])
                        <p class="px-5 py-6 text-center text-sm text-muted">Belum ada sasaran kerja.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                                    <tr><th class="px-5 py-2.5">Sasaran</th><th class="px-3 py-2.5">Satuan</th><th class="px-3 py-2.5 text-right">Target</th><th class="px-3 py-2.5 text-right">Realisasi</th><th class="px-3 py-2.5 text-right">Capaian</th>@if ($canEdit)<th class="px-4 py-2.5"><span class="sr-only">Aksi</span></th>@endif</tr>
                                </thead>
                                <tbody class="divide-y divide-line">
                                    @foreach ($goals as $index => $goal)
                                        @php
                                            $target = is_numeric($goal['target']) ? (float) $goal['target'] : 0;
                                            $achievement = is_numeric($goal['actual']) && $target > 0 ? min((float) $goal['actual'] / $target, 1) * 100 : null;
                                        @endphp
                                        <tr wire:key="goal-{{ $index }}">
                                            @if ($canEdit)
                                                <td class="px-5 py-2">
                                                    <flux:input wire:model.blur="goals.{{ $index }}.description" size="sm" aria-label="Uraian sasaran {{ $index + 1 }}" />
                                                    @if ($goal['from_job_description'])<div class="mt-1 text-xs text-muted">Dari hasil kerja uraian jabatan</div>@endif
                                                </td>
                                                <td class="w-28 px-3 py-2"><flux:input wire:model.blur="goals.{{ $index }}.output_unit" size="sm" placeholder="mis. berkas" aria-label="Satuan sasaran {{ $index + 1 }}" /></td>
                                                <td class="w-28 px-3 py-2"><flux:input wire:model.live.debounce.500ms="goals.{{ $index }}.target" type="number" min="0" step="any" size="sm" aria-label="Target sasaran {{ $index + 1 }}" /></td>
                                                <td class="w-28 px-3 py-2"><flux:input wire:model.live.debounce.500ms="goals.{{ $index }}.actual" type="number" min="0" step="any" size="sm" aria-label="Realisasi sasaran {{ $index + 1 }}" /></td>
                                            @else
                                                <td class="px-5 py-3 text-ink">{{ $goal['description'] }}</td>
                                                <td class="px-3 py-3 text-ink-2">{{ $goal['output_unit'] ?: '–' }}</td>
                                                <td class="px-3 py-3 text-right text-ink-2">{{ angka((float) $goal['target'], 2) }}</td>
                                                <td class="px-3 py-3 text-right text-ink-2">{{ $goal['actual'] !== '' ? angka((float) $goal['actual'], 2) : '–' }}</td>
                                            @endif
                                            <td class="whitespace-nowrap px-3 py-3 text-right font-semibold text-ink">{{ $achievement !== null ? angka($achievement, 2) : '–' }}</td>
                                            @if ($canEdit)
                                                <td class="px-4 py-2 text-right"><flux:button size="sm" variant="ghost" icon="x-mark" wire:click="removeGoal({{ $index }})" aria-label="Hapus sasaran {{ $index + 1 }}" /></td>
                                            @endif
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </x-ui.card>

                <x-ui.card padding="p-0" class="overflow-hidden">
                    <div class="flex flex-wrap items-center gap-3 border-b border-line px-5 py-3">
                        <h2 class="text-base font-extrabold text-primary-900">Nilai kinerja</h2>
                        <span class="text-xs text-muted">{{ $frozen ? 'Dibekukan saat diajukan ke pegawai' : 'Pratinjau langsung dari data saat ini; dibekukan saat diajukan' }}</span>
                    </div>
                    @if ($result === null)
                        <p class="px-5 py-6 text-center text-sm text-muted">Isi periode yang sah (akhir periode paling lambat hari ini) untuk melihat pratinjau nilai.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                                    <tr><th class="px-5 py-2.5">Komponen</th><th class="px-3 py-2.5 text-right">Bobot</th><th class="px-3 py-2.5 text-right">Bobot dipakai</th><th class="px-3 py-2.5 text-right">Nilai</th><th class="px-5 py-2.5">Data sumber</th></tr>
                                </thead>
                                <tbody class="divide-y divide-line">
                                    @foreach ($result['components'] as $component)
                                        <tr>
                                            <td class="px-5 py-3 font-medium text-ink"><span class="font-mono text-xs text-muted">{{ $component['code'] }}</span> {{ $component['label'] }}</td>
                                            <td class="px-3 py-3 text-right text-ink-2">{{ angka((float) $component['weight']) }}%</td>
                                            <td class="px-3 py-3 text-right text-ink-2">{{ $component['effective_weight'] !== null ? angka((float) $component['effective_weight'], 2).'%' : 'tidak dihitung' }}</td>
                                            <td class="px-3 py-3 text-right font-semibold text-ink">{{ $component['score'] !== null ? angka((float) $component['score'], 2) : '–' }}</td>
                                            <td class="px-5 py-3 text-xs text-ink-2">{{ $component['detail'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="border-t border-line bg-surface">
                                    <tr>
                                        <td class="px-5 py-3 font-extrabold text-primary-900" colspan="3">Nilai akhir</td>
                                        <td class="px-3 py-3 text-right font-display text-lg font-extrabold text-ink">{{ $result['score'] !== null ? angka((float) $result['score'], 2) : '–' }}</td>
                                        <td class="px-5 py-3">@if ($result['rating'])<x-ui.chip :tone="$result['rating']->color()" dot>{{ $result['rating']->label() }}</x-ui.chip>@endif</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <p class="border-t border-line px-5 py-3 text-xs text-muted">Komponen tanpa data tidak dihitung dan bobotnya dibagi ulang ke komponen lain. Predikat: Sangat baik ≥ {{ angka($thresholds['very_good'] ?? 90) }}, Baik ≥ {{ angka($thresholds['good'] ?? 76) }}, Cukup ≥ {{ angka($thresholds['fair'] ?? 61) }}, di bawahnya Kurang.</p>
                    @endif
                </x-ui.card>
            @endif
        </div>

        <div class="space-y-6">
            @if ($employee)
                <x-ui.card>
                    <h2 class="text-base font-extrabold text-primary-900">Rencana pengembangan</h2>
                    @if ($canEdit)
                        <div class="mt-3"><flux:textarea wire:model="developmentPlan" rows="4" label="Judul pelatihan (satu per baris, paling banyak 3)" placeholder="mis. Pelatihan komunikasi efektif" /></div>
                    @elseif ($review && $review->developmentTopics() !== [])
                        <ul class="mt-3 list-disc space-y-1 pl-5 text-sm text-ink-2">
                            @foreach ($review->developmentTopics() as $topic)<li>{{ $topic }}</li>@endforeach
                        </ul>
                    @else
                        <p class="mt-2 text-sm text-muted">Tidak ada rencana pengembangan.</p>
                    @endif
                    <p class="mt-3 text-xs text-muted">Setelah penilaian ditetapkan, setiap judul masuk daftar kebutuhan pelatihan (P-2) di menu Pelatihan.</p>
                </x-ui.card>
            @endif

            @if ($review)
                <x-ui.card>
                    <h2 class="text-base font-extrabold text-primary-900">Tanggapan &amp; penetapan</h2>
                    <dl class="mt-3 space-y-2 text-sm">
                        <div class="flex justify-between gap-3"><dt class="text-muted">Disusun</dt><dd class="text-right text-ink-2">{{ $review->preparer?->name ?? '–' }}<br><span class="text-xs text-muted">{{ $review->created_at->translatedFormat('d M Y H:i') }}</span></dd></div>
                        @if ($review->submitted_at)
                            <div class="flex justify-between gap-3"><dt class="text-muted">Diajukan ke pegawai</dt><dd class="text-right text-xs text-muted">{{ $review->submitted_at->translatedFormat('d M Y H:i') }}</dd></div>
                        @endif
                        @if ($review->employee_response)
                            <div class="flex justify-between gap-3"><dt class="text-muted">Tanggapan pegawai</dt><dd class="text-right"><x-ui.chip :tone="$review->employee_response->color()">{{ $review->employee_response->label() }}</x-ui.chip><br><span class="text-xs text-muted">{{ $review->responder?->name }} · {{ $review->responded_at?->translatedFormat('d M Y H:i') }}</span></dd></div>
                            @if ($review->response_note)<div class="rounded-lg bg-surface p-3 text-xs text-ink-2">{{ $review->response_note }}</div>@endif
                        @endif
                        @if ($review->finalized_at)
                            <div class="flex justify-between gap-3"><dt class="text-muted">Ditetapkan</dt><dd class="text-right text-ink-2">{{ $review->finalizer?->name }}<br><span class="text-xs text-muted">{{ $review->finalized_at->translatedFormat('d M Y H:i') }}</span></dd></div>
                            @if ($review->decision_note)<div class="rounded-lg bg-surface p-3 text-xs text-ink-2">{{ $review->decision_note }}</div>@endif
                        @endif
                    </dl>
                </x-ui.card>
            @endif
        </div>
    </div>

    @if ($canRespond)
        <flux:modal name="respond-review" class="w-full max-w-md">
            <form wire:submit="respond" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Tanggapan pegawai</h2>
                    <p class="text-sm text-muted">Nilai akhir {{ $review->score !== null ? angka($review->score, 2) : '–' }} ({{ $review->rating?->label() }}). Keberatan wajib disertai alasan dan dijawab Bagian SDM saat penetapan.</p>
                </div>
                <flux:radio.group wire:model.live="response" label="Tanggapan">
                    @foreach ($responses as $option)
                        <flux:radio value="{{ $option->value }}" label="{{ $option->label() }}" />
                    @endforeach
                </flux:radio.group>
                <flux:textarea wire:model="decisionNote" :label="$response === 'object' ? 'Alasan keberatan' : 'Catatan (opsional)'" rows="3" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Simpan tanggapan</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif

    @php
        $decisionModals = array_filter([
            'finalize-review' => $canFinalize ? ['Tetapkan penilaian kinerja', $review?->employee_response === \App\Enums\EmployeeResponse::Object ? 'Pegawai menyatakan keberatan: tulis jawaban Bagian SDM atas keberatan itu.' : 'Penilaian yang ditetapkan tidak bisa diubah lagi.', 'finalize', $review?->employee_response === \App\Enums\EmployeeResponse::Object ? 'Jawaban atas keberatan' : 'Catatan (opsional)', 'primary', 'Tetapkan'] : null,
            'return-review' => $canFinalize ? ['Kembalikan ke Kepala Unit', 'Kepala Unit memperbaiki penilaian lalu mengajukannya ulang ke pegawai.', 'returnToUnit', 'Alasan pengembalian', 'danger', 'Kembalikan'] : null,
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
