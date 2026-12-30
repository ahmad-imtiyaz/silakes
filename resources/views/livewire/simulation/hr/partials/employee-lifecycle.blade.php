{{-- Siklus pegawai di detail pegawai (rancangan 19 "Tambahan di luar teks"): riwayat jabatan, orientasi, pelatihan, SPK, kinerja, mutasi & akhir masa kerja. --}}
<x-ui.card padding="p-0" class="mb-6 overflow-hidden">
    <div class="flex flex-wrap items-center gap-3 border-b border-line px-5 py-3">
        <h2 class="text-base font-extrabold text-primary-900">Siklus pegawai</h2>
        <div class="ml-auto inline-flex flex-wrap rounded-xl border border-line bg-white p-1" role="tablist" aria-label="Siklus pegawai">
            @foreach ($lifecycleTabs as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $lifecycleTab === $key ? 'true' : 'false' }}" wire:click="$set('lifecycleTab', '{{ $key }}')"
                    @class(['min-h-9 rounded-lg px-3 text-sm font-semibold transition', 'bg-primary text-white' => $lifecycleTab === $key, 'text-ink-2 hover:bg-primary-50' => $lifecycleTab !== $key])>{{ $label }}</button>
            @endforeach
        </div>
    </div>

    @if ($lifecycleTab === 'jabatan')
        <ol class="divide-y divide-line text-sm">
            @foreach ($positionHistory as $row)
                <li class="flex flex-wrap items-center gap-3 px-5 py-2.5">
                    <span class="w-28 whitespace-nowrap font-semibold text-ink">{{ $row['date']?->translatedFormat('d M Y') ?? '–' }}</span>
                    <span class="min-w-48 flex-1">
                        @if ($row['position'] || $row['unit'])<span class="font-medium text-ink">{{ $row['position'] ?? '–' }}</span> <span class="text-muted">· {{ $row['unit'] ?? '–' }}</span>@endif
                        <span class="block text-xs text-muted">{{ $row['note'] }}</span>
                    </span>
                    @if ($row['number'])
                        @if ($canOpenLifecycle)
                            <a href="{{ route($row['route'][0], [$workspace, $row['route'][1]]) }}" wire:navigate class="font-mono text-xs font-semibold text-primary hover:text-primary-700">{{ $row['number'] }}</a>
                        @else
                            <span class="font-mono text-xs text-ink-2">{{ $row['number'] }}</span>
                        @endif
                    @endif
                    @if ($row['pending'])<x-ui.chip tone="warning">Akan berlaku</x-ui.chip>@endif
                </li>
            @endforeach
        </ol>
    @elseif ($lifecycleTab === 'orientasi')
        @if ($orientations->isEmpty())
            <p class="px-5 py-6 text-center text-sm text-muted">Tidak ada program orientasi. Orientasi dibuat otomatis untuk pegawai baru hasil rekrutmen.</p>
        @else
            <ul class="divide-y divide-line text-sm">
                @foreach ($orientations as $orientation)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-2.5">
                        <div>
                            <a href="{{ route('sim.hr.orientation', [$workspace, $orientation->id]) }}" wire:navigate class="font-mono text-xs font-semibold text-primary hover:text-primary-700">{{ $orientation->orientation_number }}</a>
                            <span class="text-ink-2">{{ $orientation->starts_on->translatedFormat('d M Y') }} – {{ $orientation->planned_end_on->translatedFormat('d M Y') }} · {{ $orientation->items->whereNotNull('done_at')->count() }}/{{ $orientation->items->count() }} kegiatan</span>
                        </div>
                        <x-ui.chip :tone="$orientation->status->color()">{{ $orientation->status->label() }}</x-ui.chip>
                    </li>
                @endforeach
            </ul>
        @endif
    @elseif ($lifecycleTab === 'pelatihan')
        <div class="border-b border-line bg-surface px-5 py-2.5 text-sm text-ink-2">Jam pelatihan 12 bulan terakhir: <strong class="text-ink">{{ angka($trainingHours, 1) }} jam</strong> dari target {{ angka($trainingTarget, 1) }} jam.</div>
        @if ($participations->isEmpty())
            <p class="px-5 py-6 text-center text-sm text-muted">Belum pernah menjadi peserta pelatihan.</p>
        @else
            <ul class="divide-y divide-line text-sm">
                @foreach ($participations as $participation)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-2.5">
                        <div>
                            <a href="{{ route('sim.hr.training', [$workspace, $participation->sim_training_id]) }}" wire:navigate class="font-mono text-xs font-semibold text-primary hover:text-primary-700">{{ $participation->training?->training_number }}</a>
                            <span class="text-ink">{{ $participation->training?->title }}</span>
                            <span class="block text-xs text-muted">{{ $participation->training?->ends_on?->translatedFormat('d M Y') }} · {{ angka((float) $participation->training?->hours, 1) }} JPL</span>
                        </div>
                        <x-ui.chip :tone="$participation->result->color()">{{ $participation->result->label() }}</x-ui.chip>
                    </li>
                @endforeach
            </ul>
        @endif
    @elseif ($lifecycleTab === 'spk')
        @if ($spkState)
            <div class="border-b border-line bg-surface px-5 py-2.5 text-sm text-ink-2">Keadaan SPK hari ini: <x-ui.chip :tone="$spkState->color()" dot>{{ $spkState->label() }}</x-ui.chip></div>
        @endif
        @if ($spkList->isEmpty())
            <p class="px-5 py-6 text-center text-sm text-muted">{{ $spkState ? 'Belum ada berkas kredensial atau SPK.' : 'Profesi ini tidak wajib kredensial.' }}</p>
        @else
            <ul class="divide-y divide-line text-sm">
                @foreach ($spkList as $credential)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-2.5">
                        <div>
                            <a href="{{ route('sim.hr.credential', [$workspace, $credential->id]) }}" wire:navigate class="font-mono text-xs font-semibold text-primary hover:text-primary-700">{{ $credential->spk_number ?? $credential->credential_number }}</a>
                            <span class="text-ink-2">{{ $credential->kind->label() }}</span>
                            @if ($credential->hasSpk())<span class="block text-xs text-muted">{{ $credential->valid_from->translatedFormat('d M Y') }} – {{ $credential->effectiveUntil()?->translatedFormat('d M Y') }}</span>@endif
                        </div>
                        <x-ui.chip :tone="$credential->status->color()">{{ $credential->status->label() }}</x-ui.chip>
                    </li>
                @endforeach
            </ul>
        @endif
    @elseif ($lifecycleTab === 'kinerja')
        @if ($reviews->isEmpty())
            <p class="px-5 py-6 text-center text-sm text-muted">Belum ada penilaian kinerja.</p>
        @else
            <ul class="divide-y divide-line text-sm">
                @foreach ($reviews as $review)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-2.5">
                        <div>
                            <a href="{{ route('sim.hr.performance', [$workspace, $review->id]) }}" wire:navigate class="font-mono text-xs font-semibold text-primary hover:text-primary-700">{{ $review->review_number }}</a>
                            <span class="text-ink-2">{{ $review->period_start->translatedFormat('d M Y') }} – {{ $review->period_end->translatedFormat('d M Y') }}</span>
                            @if ($review->score !== null)<span class="block text-xs text-muted">Nilai {{ angka($review->score, 2) }} · {{ $review->rating?->label() }}</span>@endif
                        </div>
                        <x-ui.chip :tone="$review->status->color()">{{ $review->status->label() }}</x-ui.chip>
                    </li>
                @endforeach
            </ul>
        @endif
    @elseif ($lifecycleTab === 'gaji')
        <div class="border-b border-line px-5 py-3 text-xs text-muted">Baris daftar gaji pegawai ini (angka dibekukan saat dihitung). Daftar gaji disusun Bagian Keuangan di menu Penggajian.</div>
        @if ($payrollLines->isEmpty())
            <p class="px-5 py-6 text-center text-sm text-muted">Belum ada daftar gaji yang memuat pegawai ini.</p>
        @else
            <ul class="divide-y divide-line text-sm">
                @foreach ($payrollLines as $payrollLine)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-2.5">
                        <div>
                            @if ($canOpenPayroll)
                                <a href="{{ route('sim.finance.payroll', [$workspace, $payrollLine->sim_payroll_id]) }}" wire:navigate class="font-mono text-xs font-semibold text-primary hover:text-primary-700">{{ $payrollLine->payroll?->payroll_number }}</a>
                            @else
                                <span class="font-mono text-xs font-semibold text-ink-2">{{ $payrollLine->payroll?->payroll_number }}</span>
                            @endif
                            <span class="text-ink-2">{{ $payrollLine->payroll?->period?->translatedFormat('F Y') }} · {{ $payrollLine->days_paid }}/{{ $payrollLine->days_in_month }} hari</span>
                            <span class="block text-xs text-muted">Bruto {{ rupiah($payrollLine->gross) }}{{ (float) $payrollLine->overtime > 0 ? ' (lembur '.rupiah($payrollLine->overtime).')' : '' }} · neto {{ rupiah($payrollLine->net) }}</span>
                        </div>
                        <x-ui.chip :tone="$payrollLine->payroll?->status?->color() ?? 'gray'">{{ $payrollLine->payroll?->status?->label() }}</x-ui.chip>
                    </li>
                @endforeach
            </ul>
        @endif
    @else
        @if ($transfers->isEmpty() && $endings->isEmpty())
            <p class="px-5 py-6 text-center text-sm text-muted">Belum ada mutasi atau akhir masa kerja.</p>
        @else
            <ul class="divide-y divide-line text-sm">
                @foreach ($transfers as $transfer)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-2.5">
                        <div>
                            <a href="{{ route('sim.hr.transfer', [$workspace, $transfer->id]) }}" wire:navigate class="font-mono text-xs font-semibold text-primary hover:text-primary-700">{{ $transfer->transfer_number }}</a>
                            <span class="text-ink-2">{{ $transfer->kind->label() }} → {{ $transfer->toUnit?->name }} · {{ $transfer->to_position }}</span>
                            <span class="block text-xs text-muted">Efektif {{ $transfer->effective_on->translatedFormat('d M Y') }}</span>
                        </div>
                        <x-ui.chip :tone="$transfer->status->color()">{{ $transfer->status->label() }}</x-ui.chip>
                    </li>
                @endforeach
                @foreach ($endings as $ending)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-2.5">
                        <div>
                            <a href="{{ route('sim.hr.ending', [$workspace, $ending->id]) }}" wire:navigate class="font-mono text-xs font-semibold text-primary hover:text-primary-700">{{ $ending->ending_number }}</a>
                            <span class="text-ink-2">{{ $ending->kind->label() }}</span>
                            <span class="block text-xs text-muted">Hari kerja terakhir {{ $ending->last_working_day->translatedFormat('d M Y') }}{{ $ending->certificate_number ? ' · '.$ending->certificate_number : '' }}</span>
                        </div>
                        <x-ui.chip :tone="$ending->status->color()">{{ $ending->status->label() }}</x-ui.chip>
                    </li>
                @endforeach
            </ul>
        @endif
    @endif
</x-ui.card>
