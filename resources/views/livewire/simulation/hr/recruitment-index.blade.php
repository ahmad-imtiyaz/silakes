<div>
    <x-ui.page-header title="Rekrutmen" description="Permintaan tenaga disusun Bagian SDM dari usulan lembar ABK (atau manual beralasan) dan disetujui Pimpinan. Saat lowongan dibuka, lamaran fiktif dari paket data masuk; pelamar diseleksi administrasi, diwawancarai Kepala Unit, lalu diperingkat. Hasil seleksi yang disetujui Pimpinan menjadikan pelamar pegawai baru.">
        <x-slot:actions>
            @if ($canManage)
                <flux:button icon="plus" :href="route('sim.hr.staff-request.create', $workspace)" wire:navigate>Permintaan tenaga manual</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-ui.stat label="Lowongan dibuka" :value="$stats['open']" icon="megaphone" tone="teal" hint="Lamaran sedang diseleksi" />
        <x-ui.stat label="Menunggu keputusan Pimpinan" :value="$stats['waiting']" icon="clock" tone="warning" hint="Permintaan tenaga & hasil seleksi" />
        <x-ui.stat label="Pegawai baru dari rekrutmen" :value="$stats['hired']" icon="user-plus" tone="success" />
    </div>

    @if ($canApprove && $stats['waiting'] > 0)
        <div class="mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-warning bg-warning-bg p-4 text-sm text-warning-text">
            <flux:icon.bell-alert class="size-5" />
            <span>{{ $stats['waiting'] }} permintaan tenaga atau hasil seleksi menunggu keputusan Anda sebagai Pimpinan.</span>
            <flux:button size="sm" class="ml-auto" wire:click="showWaiting">Tampilkan</flux:button>
        </div>
    @endif

    @if ($proposals->isNotEmpty())
        <x-ui.card class="mb-6 border-primary-200 bg-primary-50/40" padding="p-0">
            <div class="flex items-center gap-2 border-b border-primary-200 px-5 py-3">
                <flux:icon.calculator class="size-5 text-primary" />
                <h2 class="text-base font-extrabold text-primary-900">Usulan tenaga dari lembar ABK final</h2>
            </div>
            <ul class="divide-y divide-primary-100">
                @foreach ($proposals as $analysis)
                    @php($used = $usedBy[$analysis->id] ?? null)
                    <li wire:key="abk-{{ $analysis->id }}" class="flex flex-wrap items-center gap-3 px-5 py-3 text-sm">
                        <a href="{{ route('sim.hr.workload', [$workspace, $analysis->id]) }}" wire:navigate class="font-mono text-xs font-semibold text-primary hover:text-primary-700">{{ $analysis->analysis_number }}</a>
                        <span class="text-ink"><strong>{{ $analysis->profession }}</strong> · {{ $analysis->serviceUnit->name }} · tahun {{ $analysis->year }}</span>
                        <span class="text-ink-2">kebutuhan {{ angka((float) $analysis->required_staff, 2, false) }}, tersedia {{ $analysis->available_staff }}, usulan <strong class="text-ink">+{{ $analysis->proposed_change }} orang</strong></span>
                        <span class="ml-auto">
                            @if ($used)
                                <a href="{{ route('sim.hr.staff-request', [$workspace, $used->id]) }}" wire:navigate><x-ui.chip :tone="$used->status->color()">Dipakai {{ $used->request_number }} · {{ $used->status->label() }}</x-ui.chip></a>
                            @elseif ($canManage)
                                <flux:button size="sm" variant="primary" icon="document-plus" :href="route('sim.hr.staff-request.create', [$workspace, 'abk' => $analysis->id])" wire:navigate>Susun permintaan tenaga</flux:button>
                            @else
                                <x-ui.chip tone="gray">Belum dibuatkan permintaan</x-ui.chip>
                            @endif
                        </span>
                    </li>
                @endforeach
            </ul>
        </x-ui.card>
    @endif

    <div class="mb-4 w-72">
        <flux:select wire:model.live="status" aria-label="Status permintaan tenaga">
            <flux:select.option value="">Semua permintaan tenaga</flux:select.option>
            <flux:select.option value="menunggu">Menunggu keputusan Pimpinan</flux:select.option>
            @foreach ($statuses as $option)
                <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
            @endforeach
        </flux:select>
    </div>

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
        @if ($requests->isEmpty())
            <x-ui.empty-state image="kosong-data" title="Belum ada permintaan tenaga" description="Mulai dari lembar ABK final yang mengusulkan penambahan tenaga, atau susun permintaan manual dengan alasan (mis. menggantikan pegawai yang keluar)." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-5 py-2.5">Nomor</th>
                            <th class="px-4 py-2.5">Jabatan &amp; unit</th>
                            <th class="px-4 py-2.5 text-right">Jumlah</th>
                            <th class="px-4 py-2.5">Asal</th>
                            <th class="px-4 py-2.5 text-right">Lamaran</th>
                            <th class="px-5 py-2.5">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($requests as $request)
                            <tr wire:key="ptk-{{ $request->id }}" class="hover:bg-surface/60">
                                <td class="px-5 py-3"><a href="{{ route('sim.hr.staff-request', [$workspace, $request->id]) }}" wire:navigate class="font-mono text-xs font-semibold text-primary hover:text-primary-700">{{ $request->request_number }}</a></td>
                                <td class="px-4 py-3"><div class="font-medium text-ink">{{ $request->position }}</div><div class="text-xs text-muted">{{ $request->profession }} · {{ $request->serviceUnit->name }}</div></td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $request->quantity }} orang</td>
                                <td class="px-4 py-3 text-ink-2">{{ $request->workloadAnalysis ? 'Lembar ABK '.$request->workloadAnalysis->analysis_number : 'Manual' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">
                                    @if ($request->applicants_count > 0)
                                        {{ $request->applicants_count }} <span class="text-xs text-muted">({{ $request->passed_count }} lolos adm.{{ $request->hired_count > 0 ? ', '.$request->hired_count.' diterima' : '' }})</span>
                                    @else
                                        –
                                    @endif
                                </td>
                                <td class="px-5 py-3"><x-ui.chip :tone="$request->status->color()" dot>{{ $request->status->label() }}</x-ui.chip></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>
    @if ($canInterview && ! $canManage)
        <p class="mt-3 text-xs text-muted">Sebagai Kepala Unit, buka lowongan yang sedang dibuka untuk mengisi nilai wawancara pelamar yang lolos seleksi administrasi.</p>
    @endif
</div>
