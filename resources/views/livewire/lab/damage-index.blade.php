<div>
    <x-ui.page-header title="Laporan Kerusakan"
        description="Kerusakan alat yang dilaporkan dosen, mahasiswa, atau laboran. Tangani, catat perbaikannya, dan perbarui kondisi alat. Perbaikan otomatis masuk log pemeliharaan.">
        <x-slot:actions>
            <flux:button variant="outline" icon="exclamation-triangle" :href="route('damage.report')" wire:navigate>Laporkan kerusakan</flux:button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($readOnly)
        <div class="mb-5 flex items-center gap-3 rounded-2xl bg-primary-50 px-4 py-3 text-sm text-primary-700">
            <flux:icon.eye variant="mini" /> <span><strong>Mode lihat.</strong> Laporan kerusakan ditangani laboran.</span>
        </div>
    @endif

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-ui.stat label="Baru dilaporkan" :value="$counts[\App\Enums\DamageStatus::Reported->value] ?? 0" icon="bell-alert" tone="warning" />
        <x-ui.stat label="Sedang ditangani" :value="$counts[\App\Enums\DamageStatus::InProgress->value] ?? 0" icon="wrench-screwdriver" />
        <x-ui.stat label="Selesai bulan ini" :value="$resolvedThisMonth" icon="check-badge" tone="teal" />
    </div>

    <div class="mb-4 flex flex-wrap items-center gap-3">
        <div class="inline-flex rounded-xl border border-line bg-white p-1" role="tablist">
            @foreach (\App\Livewire\Lab\DamageIndex::FILTERS as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $filter === $key ? 'true' : 'false' }}" wire:click="$set('filter', '{{ $key }}')"
                    @class(['rounded-lg px-4 py-2 text-sm font-semibold transition duration-150', 'bg-primary-50 text-primary-700' => $filter === $key, 'text-ink-2 hover:text-ink' => $filter !== $key])>
                    {{ $label }}
                    @if ($key === 'terbuka' && (($counts['reported'] ?? 0) + ($counts['in_progress'] ?? 0)) > 0)
                        <span class="ml-1 rounded-full bg-warning px-1.5 text-xs text-white">{{ ($counts['reported'] ?? 0) + ($counts['in_progress'] ?? 0) }}</span>
                    @endif
                </button>
            @endforeach
        </div>
        <div class="w-full sm:w-72">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari nama atau kode alat" aria-label="Cari alat" />
        </div>
    </div>

    <div wire:loading.delay.class="opacity-60" wire:target="filter, search, gotoPage, nextPage, previousPage" class="transition-opacity">
        @if ($reports->isEmpty())
            <x-ui.card>
                <x-ui.empty-state image="kosong-alat" :title="$filter === 'terbuka' ? 'Tidak ada kerusakan yang perlu ditangani' : 'Belum ada laporan'"
                    description="Laporan kerusakan dari pengguna akan tampil di sini. Pengguna bisa melapor lewat menu Lapor Kerusakan atau memindai label QR alat." />
            </x-ui.card>
        @else
            <div class="card overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-5 py-3">Dilaporkan</th>
                            <th class="px-5 py-3">Alat</th>
                            <th class="px-5 py-3">Kerusakan</th>
                            <th class="px-5 py-3">Pelapor</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($reports as $report)
                            <tr wire:key="dr-{{ $report->id }}" class="hover:bg-surface/60">
                                <td class="whitespace-nowrap px-5 py-3 text-ink-2">{{ $report->created_at->translatedFormat('d M Y') }}<span class="block text-xs text-muted">{{ $report->created_at->format('H:i') }} · {{ $report->created_at->diffForHumans() }}</span></td>
                                <td class="min-w-40 px-5 py-3">
                                    <span class="font-semibold text-ink">{{ $report->item->name }}</span>
                                    <span class="block font-mono text-xs text-muted">{{ $report->item->code }}</span>
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex items-start gap-3">
                                        @if ($report->photo_path)
                                            <img src="{{ $this->photoUrl($report->photo_path) }}" alt="Foto kerusakan {{ $report->item->name }}" class="size-10 shrink-0 rounded-lg border border-line object-cover" width="40" height="40" loading="lazy">
                                        @endif
                                        <span>
                                            <x-ui.chip :tone="$report->severity->color()">{{ $report->severity->shortLabel() }} · {{ $report->quantity }} unit</x-ui.chip>
                                            <span class="mt-1 line-clamp-2 max-w-sm text-xs text-ink-2">{{ $report->description }}</span>
                                        </span>
                                    </div>
                                </td>
                                <td class="px-5 py-3 text-ink-2">{{ $report->reporter->name }}</td>
                                <td class="px-5 py-3"><x-ui.chip :tone="$report->status->color()" dot>{{ $report->status->label() }}</x-ui.chip></td>
                                <td class="px-5 py-3 text-right">
                                    <button type="button" wire:click="showDetail({{ $report->id }})" class="inline-flex min-h-9 items-center gap-1.5 rounded-lg px-3 text-sm font-semibold text-primary hover:bg-primary-50">
                                        {{ ! $readOnly && $report->status->isOpen() ? 'Tangani' : 'Detail' }} <flux:icon.chevron-right variant="micro" />
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $reports->links() }}</div>
        @endif
    </div>

    <flux:modal name="damage-detail" class="w-full max-w-2xl">
        @if ($detail)
            <div class="space-y-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.chip :tone="$detail->status->color()" dot>{{ $detail->status->label() }}</x-ui.chip>
                        <x-ui.chip :tone="$detail->severity->color()">{{ $detail->severity->label() }}</x-ui.chip>
                    </div>
                    <flux:heading size="lg" class="mt-2">{{ $detail->item->name }} <span class="font-mono text-sm font-semibold text-muted">{{ $detail->item->code }}</span></flux:heading>
                </div>

                <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_180px]">
                    <dl class="grid grid-cols-[110px_minmax(0,1fr)] gap-x-3 gap-y-1.5 text-sm">
                        <dt class="text-muted">Lokasi</dt><dd class="text-ink">{{ $detail->item->room?->name ?? '–' }}</dd>
                        <dt class="text-muted">Jumlah rusak</dt><dd class="text-ink">{{ $detail->quantity }} dari {{ $detail->item->quantity }} unit</dd>
                        <dt class="text-muted">Pelapor</dt><dd class="text-ink">{{ $detail->reporter->name }}, {{ $detail->created_at->translatedFormat('d M Y H:i') }}</dd>
                        <dt class="text-muted">Keterangan</dt><dd class="whitespace-pre-line text-ink">{{ $detail->description }}</dd>
                        @if ($detail->handler)
                            <dt class="text-muted">Ditangani</dt><dd class="text-ink">{{ $detail->handler->name }}{{ $detail->handled_at ? ', '.$detail->handled_at->translatedFormat('d M Y H:i') : '' }}</dd>
                        @endif
                        @if ($detail->resolution_note)
                            <dt class="text-muted">{{ $detail->status === \App\Enums\DamageStatus::Dismissed ? 'Alasan' : 'Tindakan' }}</dt><dd class="whitespace-pre-line text-ink">{{ $detail->resolution_note }}</dd>
                        @endif
                        @if ($detail->repairLog?->cost)
                            <dt class="text-muted">Biaya</dt><dd class="text-ink">Rp{{ number_format($detail->repairLog->cost, 0, ',', '.') }}</dd>
                        @endif
                    </dl>
                    @if ($detail->photo_path)
                        <a href="{{ $this->photoUrl($detail->photo_path) }}" target="_blank" rel="noopener" class="block">
                            <img src="{{ $this->photoUrl($detail->photo_path) }}" alt="Foto kerusakan {{ $detail->item->name }}" class="h-36 w-full rounded-xl border border-line object-cover" width="180" height="144">
                            <span class="mt-1 block text-center text-xs text-primary">Buka foto penuh</span>
                        </a>
                    @else
                        <div class="grid h-36 place-items-center rounded-xl border border-dashed border-line bg-surface text-xs text-muted">Tanpa foto</div>
                    @endif
                </div>

                @if (! $readOnly && $detail->status->isOpen())
                    @if ($detail->status === \App\Enums\DamageStatus::Reported)
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-primary-50 px-4 py-3 text-sm text-primary-700">
                            <span>Tandai sedang ditangani agar pelapor tahu laporannya sudah diterima.</span>
                            <flux:button size="sm" variant="primary" icon="wrench-screwdriver" wire:click="start">Mulai tangani</flux:button>
                        </div>
                    @endif

                    <form wire:submit="resolve" class="space-y-3 rounded-xl border border-line p-4">
                        <div class="font-bold text-ink">Selesaikan laporan</div>
                        <flux:textarea wire:model="note" label="Tindakan perbaikan" rows="2" placeholder="mis. Kabel daya diganti, komputer menyala normal." />
                        <div class="grid gap-3 sm:grid-cols-3">
                            <flux:select wire:model="condition" label="Kondisi alat sekarang">
                                @foreach ($conditions as $option)
                                    <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                                @endforeach
                            </flux:select>
                            <flux:input wire:model="performer" label="Pelaksana (opsional)" placeholder="{{ auth()->user()->name }}" />
                            <flux:input wire:model="cost" label="Biaya (opsional)" placeholder="mis. 150000" inputmode="numeric" />
                        </div>
                        <div class="flex justify-end"><flux:button type="submit" variant="primary" icon="check">Tandai selesai</flux:button></div>
                    </form>

                    <form wire:submit="dismiss" class="space-y-2">
                        <flux:textarea wire:model="reason" label="Atau tutup tanpa tindak lanjut" rows="2" placeholder="mis. Alat berfungsi normal saat diperiksa." />
                        <div class="flex justify-end"><flux:button type="submit" size="sm" variant="ghost">Tutup laporan</flux:button></div>
                    </form>
                @endif

                <div class="flex justify-end"><flux:modal.close><flux:button variant="outline">Tutup</flux:button></flux:modal.close></div>
            </div>
        @endif
    </flux:modal>
</div>
