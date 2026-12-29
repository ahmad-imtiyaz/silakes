<div>
    @php $S = \App\Enums\StaffRequestStatus::class; @endphp
    <x-ui.page-header :title="$request ? 'Permintaan Tenaga '.$request->request_number : 'Susun Permintaan Tenaga'" :back="route('sim.hr.recruitment', $workspace)" back-label="Kembali ke Rekrutmen"
        :description="$request ? $request->position.' · '.$request->profession.' · '.$request->serviceUnit->name.' · '.$request->quantity.' orang' : 'Dokumen Bu Arum (pengembangan U-05A): rekrutmen. Kebutuhan tenaga berasal dari analisis beban kerja; syarat pelamar merujuk ke uraian jabatan.'">
        <x-slot:actions>
            @if ($request)
                <flux:button icon="printer" :href="route('sim.hr.staff-request.print', [$workspace, $request->id])" target="_blank">Cetak permintaan</flux:button>
                @if (in_array($request->status, [$S::ResultSubmitted, $S::Completed], true))
                    <flux:button icon="printer" :href="route('sim.hr.selection.print', [$workspace, $request->id])" target="_blank">Cetak berita acara seleksi</flux:button>
                @endif
            @endif
            @if ($canCancel)
                <flux:button variant="ghost" icon="x-circle" wire:click="openDecision('cancel-request')">Batalkan</flux:button>
            @endif
            @if ($canEdit)
                <flux:button icon="check" wire:click="save">Simpan draf</flux:button>
                <flux:button variant="primary" icon="paper-airplane" wire:click="submit" wire:confirm="Ajukan permintaan tenaga ini ke Pimpinan? Selama diajukan, isinya tidak bisa diubah.">Ajukan ke Pimpinan</flux:button>
            @endif
            @if ($canDecide)
                <flux:button variant="danger" icon="no-symbol" wire:click="openDecision('reject-request')">Tolak</flux:button>
                <flux:button variant="primary" icon="check-badge" wire:click="openDecision('approve-request')">Setujui &amp; buka lowongan</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-primary-200 bg-primary-50 p-4 text-sm text-primary-700">
        @if ($request)
            <x-ui.chip :tone="$request->status->color()" dot>{{ $request->status->label() }}</x-ui.chip>
        @else
            <x-ui.chip tone="gray" dot>Baru</x-ui.chip>
        @endif
        <span>{{ $nextStep }}</span>
    </div>

    @if ($request?->decision_note && in_array($request->status, [$S::Rejected, $S::Cancelled], true))
        <div class="mb-6 rounded-2xl border border-danger bg-danger-bg p-4 text-sm text-danger-text">
            <span class="font-semibold">{{ $request->status === $S::Cancelled ? 'Alasan pembatalan' : 'Alasan penolakan Pimpinan' }}:</span> {{ $request->decision_note }}
        </div>
    @endif
    @if ($request?->status === $S::Open && $request->result_note && $request->result_decided_at)
        <div class="mb-6 rounded-2xl border border-warning bg-warning-bg p-4 text-sm text-warning-text">
            <span class="font-semibold">Hasil seleksi dikembalikan Pimpinan ({{ $request->result_decided_at->translatedFormat('d M Y H:i') }}):</span> {{ $request->result_note }}
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            @if ($canEdit)
                <x-ui.card>
                    <h2 class="mb-4 text-base font-extrabold text-primary-900">Kebutuhan tenaga</h2>
                    <div class="grid gap-4 sm:grid-cols-2">
                        @if ($workload)
                            <div class="sm:col-span-2 rounded-xl bg-surface p-3 text-sm text-ink-2">
                                Dari lembar ABK <a href="{{ route('sim.hr.workload', [$workspace, $workload->id]) }}" wire:navigate class="font-mono text-xs font-semibold text-primary">{{ $workload->analysis_number }}</a>:
                                <strong class="text-ink">{{ $workload->profession }}</strong> di <strong class="text-ink">{{ $workload->serviceUnit->name }}</strong>, usulan <strong class="text-ink">+{{ $workload->proposed_change }} orang</strong>. Unit dan profesi mengikuti lembar ABK.
                            </div>
                        @else
                            <flux:select wire:model.live="unit" label="Unit yang membutuhkan">
                                <flux:select.option value="">Pilih unit</flux:select.option>
                                @foreach ($units as $option)
                                    <flux:select.option value="{{ $option->id }}">{{ $option->name }} ({{ $option->code }})</flux:select.option>
                                @endforeach
                            </flux:select>
                            <flux:select wire:model.live="profession" label="Profesi">
                                <flux:select.option value="">Pilih profesi</flux:select.option>
                                @foreach ($professions as $option)
                                    <flux:select.option value="{{ $option }}">{{ $option }}</flux:select.option>
                                @endforeach
                            </flux:select>
                        @endif
                        <flux:input wire:model.live.debounce.500ms="position" label="Jabatan" placeholder="mis. Perekam Medis Pelaksana" description="Sama dengan nama jabatan di uraian jabatan." />
                        <flux:input wire:model="quantity" type="number" min="1" :max="\App\Actions\Simulation\Hr\SaveStaffRequest::MAX_QUANTITY" label="Jumlah tenaga (orang)" :description="$workload ? 'Paling banyak sesuai usulan lembar ABK.' : null" />
                        <div class="sm:col-span-2">
                            <flux:textarea wire:model="reason" :label="$workload ? 'Alasan (terisi dari lembar ABK, boleh dilengkapi)' : 'Alasan permintaan tanpa lembar ABK'" rows="2" placeholder="mis. Menggantikan pegawai yang mengundurkan diri" />
                        </div>
                    </div>

                    <h2 class="mb-1 mt-6 text-base font-extrabold text-primary-900">Syarat administrasi</h2>
                    <p class="mb-4 text-xs text-muted">Bawaan dari paket data per profesi; boleh diubah sebelum diajukan. Syarat ini dicocokkan otomatis dengan data setiap pelamar.</p>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:select wire:model="educationLevel" label="Pendidikan minimal">
                            <flux:select.option value="">Pilih jenjang</flux:select.option>
                            @foreach ($levels as $level)
                                <flux:select.option value="{{ $level->value }}">{{ $level->label() }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:input wire:model="minExperience" type="number" min="0" max="40" label="Pengalaman minimal (tahun)" description="Isi 0 bila tidak disyaratkan." />
                        <flux:textarea wire:model="educationFields" label="Bidang pendidikan yang diterima" rows="3" description="Satu baris = satu bidang. Kosongkan bila bidang apa saja." />
                        <div class="self-start rounded-xl bg-surface p-3 text-sm text-ink-2">
                            <div class="text-xs font-semibold uppercase tracking-wide text-muted">STR profesi</div>
                            {{ match (true) { $profession === '' => 'Pilih profesi dulu.', $requiresLicense => 'Wajib: profesi ini termasuk tenaga kesehatan berizin (STR '.mb_strtolower($profession).').', default => 'Tidak disyaratkan untuk profesi ini.' } }}
                        </div>
                    </div>

                    <h2 class="mb-1 mt-6 text-base font-extrabold text-primary-900">Bobot seleksi</h2>
                    <div class="grid gap-4 sm:grid-cols-3">
                        <flux:input wire:model.live.debounce.500ms="testWeight" type="number" min="0" max="100" step="0.01" label="Bobot tes tertulis (%)" />
                        <div class="rounded-xl bg-surface p-3 text-sm">
                            <div class="text-xs font-semibold uppercase tracking-wide text-muted">Bobot wawancara</div>
                            <div class="font-semibold text-ink">{{ is_numeric($testWeight) ? angka(100 - (float) $testWeight, 2) : '–' }}%</div>
                        </div>
                        <flux:input wire:model="passScore" type="number" min="0" max="100" step="0.01" label="Nilai akhir minimal" />
                    </div>
                </x-ui.card>
            @elseif ($request)
                @php $req = (array) $request->requirements; @endphp
                <x-ui.card>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <h2 class="text-xs font-semibold uppercase tracking-wide text-muted">Alasan</h2>
                            <p class="mt-1 text-sm text-ink">{{ $request->reason }}</p>
                        </div>
                        <div>
                            <h2 class="text-xs font-semibold uppercase tracking-wide text-muted">Syarat administrasi</h2>
                            <ul class="mt-1 space-y-0.5 text-sm text-ink-2">
                                <li>Pendidikan minimal <strong class="text-ink">{{ \App\Enums\EducationLevel::tryFrom((string) ($req['education_level'] ?? ''))?->label() ?? '–' }}</strong></li>
                                <li>Bidang: <strong class="text-ink">{{ ($req['education_fields'] ?? []) === [] ? 'apa saja' : implode(' atau ', $req['education_fields']) }}</strong></li>
                                <li>STR {{ mb_strtolower($request->profession) }}: <strong class="text-ink">{{ ($req['str_required'] ?? false) ? 'wajib' : 'tidak disyaratkan' }}</strong></li>
                                <li>Pengalaman minimal <strong class="text-ink">{{ (int) ($req['min_experience_years'] ?? 0) }} tahun</strong></li>
                            </ul>
                        </div>
                    </div>
                </x-ui.card>
            @endif
        </div>

        <div class="space-y-6">
            <x-ui.card>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between gap-3">
                        <dt class="text-muted">Asal kebutuhan</dt>
                        <dd class="text-right text-ink-2">
                            @if ($workload)
                                <a href="{{ route('sim.hr.workload', [$workspace, $workload->id]) }}" wire:navigate class="font-mono text-xs font-semibold text-primary">Lembar ABK {{ $workload->analysis_number }}</a>
                            @else
                                Manual (beralasan)
                            @endif
                        </dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-muted">Uraian jabatan</dt>
                        <dd class="text-right">
                            @if ($jobDescription)
                                <a href="{{ route('sim.hr.job', [$workspace, $jobDescription->id]) }}" wire:navigate class="font-mono text-xs font-semibold text-primary">{{ $jobDescription->job_number }}</a>
                                <div class="text-xs text-success-text">disetujui &amp; berlaku</div>
                            @else
                                <x-ui.chip tone="warning">Belum ada yang berlaku</x-ui.chip>
                            @endif
                        </dd>
                    </div>
                    @if (! $jobDescription && ($request === null || $request->isDraft()))
                        <p class="rounded-lg bg-warning-bg p-2 text-xs text-warning-text">Permintaan baru bisa diajukan setelah uraian jabatan {{ $position !== '' ? '"'.$position.'"' : 'untuk jabatan ini' }} disetujui Pimpinan dan berlaku (menu <a href="{{ route('sim.hr.jobs', $workspace) }}" wire:navigate class="font-semibold underline">Analisis Jabatan</a>).</p>
                    @endif
                    @if ($request)
                        <div class="flex justify-between gap-3"><dt class="text-muted">Bobot seleksi</dt><dd class="text-ink-2">tes {{ angka($request->test_weight) }}% · wawancara {{ angka($request->interview_weight) }}%</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-muted">Nilai akhir minimal</dt><dd class="font-semibold text-ink">{{ angka($request->pass_score) }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-muted">Disusun</dt><dd class="text-right text-ink-2">{{ $request->preparer?->name ?? '–' }}@if ($preparerRole)<br><span class="text-xs text-muted">{{ $preparerRole }}</span>@endif</dd></div>
                        @if ($request->submitted_at)
                            <div class="flex justify-between gap-3"><dt class="text-muted">Diajukan</dt><dd class="text-ink-2">{{ $request->submitted_at->translatedFormat('d M Y H:i') }}</dd></div>
                        @endif
                        @if ($request->decided_at)
                            <div class="flex justify-between gap-3"><dt class="text-muted">{{ in_array($request->status, [$S::Rejected, $S::Cancelled], true) ? ($request->status === $S::Cancelled ? 'Dibatalkan' : 'Ditolak') : 'Disetujui Pimpinan' }}</dt><dd class="text-right text-ink-2">{{ $request->decider?->name ?? '–' }}<br><span class="text-xs text-muted">{{ $request->decided_at->translatedFormat('d M Y H:i') }}</span></dd></div>
                        @endif
                        @if ($request->opened_at)
                            <div class="flex justify-between gap-3"><dt class="text-muted">Lowongan dibuka</dt><dd class="text-ink-2">{{ $request->opened_at->translatedFormat('d M Y H:i') }}</dd></div>
                        @endif
                        @if ($request->start_work_on)
                            <div class="flex justify-between gap-3"><dt class="text-muted">Mulai kerja</dt><dd class="font-semibold text-ink">{{ $request->start_work_on->translatedFormat('d M Y') }}</dd></div>
                        @endif
                        @if ($request->status === $S::Completed && $request->result_decided_at)
                            <div class="flex justify-between gap-3"><dt class="text-muted">Hasil disetujui</dt><dd class="text-right text-ink-2">{{ $request->resultDecider?->name ?? '–' }}<br><span class="text-xs text-muted">{{ $request->result_decided_at->translatedFormat('d M Y H:i') }}</span></dd></div>
                        @endif
                    @endif
                </dl>
            </x-ui.card>
        </div>
    </div>

    @if ($showTabs)
        <div class="mb-4 mt-8 flex flex-wrap items-center gap-3">
            <div class="inline-flex flex-wrap rounded-xl border border-line bg-white p-1" role="tablist" aria-label="Tahap seleksi">
                @foreach ($tabs as $key => $label)
                    <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                        @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $tab === $key, 'text-ink-2 hover:bg-primary-50' => $tab !== $key])>{{ $label }}</button>
                @endforeach
            </div>
        </div>

        <x-ui.card padding="p-0" class="overflow-hidden">
            <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
            @if ($applicants->isEmpty())
                <x-ui.empty-state image="kosong-data" title="Belum ada lamaran" description="Paket data tidak memuat lamaran untuk profesi ini. Lamaran fiktif hanya tersedia untuk profesi yang dipakai kasus latihan." />
            @elseif ($tab === 'lamaran')
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5">Pelamar</th>
                                <th class="px-4 py-2.5">Pendidikan</th>
                                <th class="px-4 py-2.5">STR</th>
                                <th class="px-4 py-2.5 text-right">Pengalaman</th>
                                <th class="px-4 py-2.5">Pencocokan syarat</th>
                                <th class="px-4 py-2.5">Keputusan</th>
                                <th class="px-5 py-2.5"><span class="sr-only">Tindakan</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($applicants as $applicant)
                                <tr wire:key="app-{{ $applicant->id }}" class="hover:bg-surface/60">
                                    <td class="min-w-44 px-5 py-3"><div class="font-medium text-ink">{{ $applicant->name }}</div><div class="font-mono text-xs text-muted">{{ $applicant->applicant_code }}</div></td>
                                    <td class="px-4 py-3 text-ink-2">{{ $applicant->educationLabel() }}</td>
                                    <td class="px-4 py-3 text-ink-2">{{ $applicant->str_profession ? 'STR '.mb_strtolower($applicant->str_profession) : 'Belum ada' }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ $applicant->experience_years }} th</td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap gap-1">
                                            @foreach ($checks[$applicant->id] as $check)
                                                <x-ui.chip :tone="$check['ok'] ? 'success' : 'danger'">{{ $check['ok'] ? '✓' : '✗' }} {{ $check['label'] }}</x-ui.chip>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <x-ui.chip :tone="$applicant->admin_status->color()" dot>{{ $applicant->admin_status->label() }}</x-ui.chip>
                                        @if ($applicant->admin_note)
                                            <div class="mt-1 max-w-56 text-xs text-muted">Alasan: {{ $applicant->admin_note }}</div>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 text-right">
                                        <flux:button size="sm" :variant="$canScreen && $applicant->admin_status === \App\Enums\ApplicantAdminStatus::Pending ? 'primary' : 'ghost'" wire:click="openScreen({{ $applicant->id }})">{{ $canScreen ? 'Periksa' : 'Lihat' }}</flux:button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="border-t border-line px-5 py-3 text-xs text-muted">Pencocokan syarat hanya bantuan. Keputusan lolos/tidak lolos diambil Bagian SDM; keputusan yang berbeda dari hasil pencocokan wajib beralasan. Lamaran dan nilai tes tertulis berasal dari paket data (fiktif).</p>
            @elseif ($tab === 'wawancara')
                @php $passed = $applicants->filter->passedAdministration(); @endphp
                @if ($passed->isEmpty())
                    <x-ui.empty-state title="Belum ada pelamar yang lolos administrasi" description="Wawancara hanya untuk pelamar yang sudah dinyatakan lolos seleksi administrasi oleh Bagian SDM." />
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($passed as $applicant)
                            <li wire:key="int-{{ $applicant->id }}" class="flex flex-wrap items-start gap-4 px-5 py-4 text-sm">
                                <div class="min-w-48">
                                    <div class="font-medium text-ink">{{ $applicant->name }}</div>
                                    <div class="font-mono text-xs text-muted">{{ $applicant->applicant_code }} · {{ $applicant->educationLabel() }}</div>
                                </div>
                                <p class="min-w-64 flex-1 text-ink-2">{{ $applicant->interview_brief }}</p>
                                <div class="w-40 text-right">
                                    @if ($applicant->interview_score !== null)
                                        <div class="font-display text-xl font-extrabold text-ink">{{ angka($applicant->interview_score) }}</div>
                                        <div class="text-xs text-muted">{{ $applicant->interviewer?->name }}</div>
                                        @if ($applicant->interview_note)<div class="text-xs text-muted">{{ $applicant->interview_note }}</div>@endif
                                    @else
                                        <x-ui.chip tone="gray">Belum dinilai</x-ui.chip>
                                    @endif
                                    @if ($canInterview)
                                        <div class="mt-2"><flux:button size="sm" :variant="$applicant->interview_score === null ? 'primary' : 'ghost'" wire:click="openInterview({{ $applicant->id }})">{{ $applicant->interview_score === null ? 'Isi nilai' : 'Ubah nilai' }}</flux:button></div>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
                <p class="border-t border-line px-5 py-3 text-xs text-muted">Nilai wawancara 0–100 diisi Kepala Unit. Catatan wawancara di tiap pelamar adalah ringkasan fiktif dari lembar kasus.</p>
            @else
                <div class="flex flex-wrap items-center gap-3 border-b border-line px-5 py-3 text-sm text-ink-2">
                    <span>Nilai akhir = tes × {{ angka($request->test_weight) }}% + wawancara × {{ angka($request->interview_weight) }}%; minimal <strong class="text-ink">{{ angka($request->pass_score) }}</strong>. Peringkat 1–{{ $request->quantity }} diterima, berikutnya cadangan.</span>
                    @if ($request->status === $S::Open)
                        <x-ui.chip tone="info">Pratinjau, belum dibekukan</x-ui.chip>
                    @endif
                    <span class="ml-auto flex gap-2">
                        @if ($canSubmitResult)
                            <flux:button size="sm" variant="primary" icon="paper-airplane" wire:click="openSubmitResult">Ajukan hasil seleksi</flux:button>
                        @endif
                        @if ($canDecideResult)
                            <flux:button size="sm" variant="danger" icon="arrow-uturn-left" wire:click="openDecision('return-result')">Kembalikan</flux:button>
                            <flux:button size="sm" variant="primary" icon="check-badge" wire:click="openDecision('approve-result')">Setujui hasil seleksi</flux:button>
                        @endif
                    </span>
                </div>
                @php
                    $rows = $applicants->map(fn ($a) => ['applicant' => $a] + ($request->status === $S::Open ? $live[$a->id] : [
                        'final' => $a->final_score,
                        'rank' => $a->rank,
                        'decision' => $a->decision,
                        'reason' => $a->rank ? '' : ($a->passedAdministration() ? 'Nilai akhir di bawah nilai minimal' : 'Tidak lolos seleksi administrasi'),
                    ]))->sortBy([
                        fn ($x, $y) => ($x['rank'] ?? 999) <=> ($y['rank'] ?? 999),
                        fn ($x, $y) => $x['applicant']->applicant_code <=> $y['applicant']->applicant_code,
                    ]);
                @endphp
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5 text-center">Peringkat</th>
                                <th class="px-4 py-2.5">Pelamar</th>
                                <th class="px-4 py-2.5 text-right">Tes</th>
                                <th class="px-4 py-2.5 text-right">Wawancara</th>
                                <th class="px-4 py-2.5 text-right">Nilai akhir</th>
                                <th class="px-4 py-2.5">Keputusan</th>
                                <th class="px-5 py-2.5">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($rows as $row)
                                @php $a = $row['applicant']; @endphp
                                <tr wire:key="res-{{ $a->id }}" class="hover:bg-surface/60">
                                    <td class="px-5 py-3 text-center font-display text-lg font-extrabold text-ink">{{ $row['rank'] ?? '–' }}</td>
                                    <td class="px-4 py-3"><div class="font-medium text-ink">{{ $a->name }}</div><div class="font-mono text-xs text-muted">{{ $a->applicant_code }}</div></td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ angka($a->test_score) }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ $a->interview_score !== null ? angka($a->interview_score) : '–' }}</td>
                                    <td class="px-4 py-3 text-right font-semibold tabular-nums">{{ $row['final'] !== null ? angka($row['final'], 2) : '–' }}</td>
                                    <td class="px-4 py-3">
                                        @if ($row['decision'] && ($row['rank'] !== null || $row['final'] !== null || $a->admin_status === \App\Enums\ApplicantAdminStatus::Failed))
                                            <x-ui.chip :tone="$row['decision']->color()" dot>{{ $row['decision']->label() }}</x-ui.chip>
                                        @else
                                            <x-ui.chip tone="gray">Belum lengkap</x-ui.chip>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 text-xs text-ink-2">
                                        {{ $row['reason'] }}
                                        @if ($a->employee)
                                            <div class="mt-1 flex flex-wrap gap-2">
                                                <a href="{{ route('sim.hr.employee', [$workspace, $a->employee->id]) }}" wire:navigate class="font-semibold text-primary">Pegawai {{ $a->employee->employee_number }}</a>
                                                @isset($orientations[$a->employee->id])
                                                    <a href="{{ route('sim.hr.orientation', [$workspace, $orientations[$a->employee->id]->id]) }}" wire:navigate class="font-semibold text-primary">Orientasi {{ $orientations[$a->employee->id]->orientation_number }}</a>
                                                @endisset
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>
    @endif

    {{-- Seleksi administrasi satu pelamar --}}
    <flux:modal name="screen-applicant" class="w-full max-w-2xl">
        @if ($selected)
            <form wire:submit="screen" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">{{ $selected->applicant_code }} · {{ $selected->name }}</h2>
                    <p class="text-sm text-muted">{{ $selected->sex === 'P' ? 'Perempuan' : 'Laki-laki' }} · melamar {{ $selected->applied_on?->translatedFormat('d M Y') }} · nilai tes tertulis {{ angka($selected->test_score) }}</p>
                </div>
                @if ($selected->profile_note)
                    <p class="rounded-xl bg-surface p-3 text-sm text-ink-2">{{ $selected->profile_note }}</p>
                @endif
                <table class="w-full text-left text-sm">
                    <thead class="text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr><th class="py-1.5">Syarat</th><th class="py-1.5">Diminta</th><th class="py-1.5">Data pelamar</th><th class="py-1.5 text-center">Cocok</th></tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($selectedChecks as $check)
                            <tr>
                                <td class="py-2 text-ink">{{ $check['label'] }}</td>
                                <td class="py-2 text-ink-2">{{ $check['required'] }}</td>
                                <td class="py-2 text-ink-2">{{ $check['actual'] }}</td>
                                <td class="py-2 text-center"><x-ui.chip :tone="$check['ok'] ? 'success' : 'danger'">{{ $check['ok'] ? '✓' : '✗' }}</x-ui.chip></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @if ($canScreen)
                    <flux:radio.group wire:model="screenDecision" label="Keputusan seleksi administrasi" variant="segmented">
                        <flux:radio value="passed" label="Lolos" />
                        <flux:radio value="failed" label="Tidak lolos" />
                    </flux:radio.group>
                    <flux:textarea wire:model="screenNote" label="Alasan" rows="2" description="Wajib bila keputusan berbeda dari hasil pencocokan syarat." />
                    <div class="flex justify-end gap-2">
                        <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                        <flux:button type="submit" variant="primary">Simpan keputusan</flux:button>
                    </div>
                @else
                    <div class="text-sm text-ink-2">Keputusan: <x-ui.chip :tone="$selected->admin_status->color()" dot>{{ $selected->admin_status->label() }}</x-ui.chip>@if ($selected->admin_note) · {{ $selected->admin_note }}@endif</div>
                @endif
            </form>
        @endif
    </flux:modal>

    @if ($canInterview)
        <flux:modal name="interview-applicant" class="w-full max-w-lg">
            @if ($selected)
                <form wire:submit="interview" class="space-y-4">
                    <div>
                        <h2 class="text-lg font-extrabold text-primary-900">Wawancara {{ $selected->applicant_code }} · {{ $selected->name }}</h2>
                        <p class="text-sm text-muted">{{ $selected->educationLabel() }} · pengalaman {{ $selected->experience_years }} tahun</p>
                    </div>
                    <p class="rounded-xl bg-surface p-3 text-sm text-ink-2">{{ $selected->interview_brief }}</p>
                    <flux:input wire:model="interviewScore" type="number" min="0" max="100" step="0.5" label="Nilai wawancara (0–100)" />
                    <flux:textarea wire:model="interviewNote" label="Catatan (opsional)" rows="2" />
                    <div class="flex justify-end gap-2">
                        <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                        <flux:button type="submit" variant="primary">Simpan nilai</flux:button>
                    </div>
                </form>
            @endif
        </flux:modal>
    @endif

    @if ($canSubmitResult)
        <flux:modal name="submit-result" class="w-full max-w-md">
            <form wire:submit="submitResult" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Ajukan hasil seleksi</h2>
                    <p class="text-sm text-muted">Nilai akhir, peringkat, dan keputusan dibekukan lalu diajukan ke Pimpinan. Pelamar yang diterima menjadi pegawai baru setelah disetujui.</p>
                </div>
                <flux:input wire:model="startWorkOn" type="date" label="Tanggal mulai kerja" description="Paling cepat hari ini, paling lambat 30 hari ke depan." />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Ajukan ke Pimpinan</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif

    @php
        $decisionModals = array_filter([
            'approve-request' => $canDecide ? ['Setujui permintaan tenaga', 'Lowongan dibuka dan lamaran fiktif dari paket data untuk profesi ini masuk ke permintaan.', 'approve', 'Catatan (opsional)', 'primary', 'Setujui'] : null,
            'reject-request' => $canDecide ? ['Tolak permintaan tenaga', 'Permintaan ditolak dan tidak bisa diajukan lagi.', 'reject', 'Alasan penolakan', 'danger', 'Tolak'] : null,
            'cancel-request' => $canCancel ? ['Batalkan permintaan tenaga', 'Permintaan yang dibatalkan tetap tersimpan sebagai riwayat.', 'cancel', 'Alasan pembatalan', 'danger', 'Batalkan permintaan'] : null,
            'approve-result' => $canDecideResult ? ['Setujui hasil seleksi', 'Pelamar yang diterima menjadi pegawai baru (kontrak) lengkap dengan dokumen lamaran dan program orientasi.', 'approveResult', 'Catatan (opsional)', 'primary', 'Setujui'] : null,
            'return-result' => $canDecideResult ? ['Kembalikan hasil seleksi', 'Lowongan dibuka lagi; nilai yang dibekukan dikosongkan agar Bagian SDM bisa memperbaiki seleksi.', 'returnResult', 'Alasan pengembalian', 'danger', 'Kembalikan'] : null,
        ]);
    @endphp
    @if ($decisionModals !== [])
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
    @endif
</div>
