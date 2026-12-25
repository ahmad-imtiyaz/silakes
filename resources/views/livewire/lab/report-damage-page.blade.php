<div>
    <x-ui.page-header title="Lapor Kerusakan"
        description="Menemukan alat lab yang rusak? Cari alatnya (atau pindai label QR yang tertempel di alat), lalu laporkan. Laboran akan memeriksa dan memperbaikinya." />

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
        <x-ui.card>
            <h2 class="font-bold text-ink">Cari alat</h2>
            <div class="mt-3">
                <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Ketik nama atau kode alat, mis. komputer atau U03-001" aria-label="Cari alat" />
            </div>
            <div class="mt-4" wire:loading.class="opacity-60" wire:target="search">
                @if (mb_strlen(trim($search)) < 2)
                    <p class="rounded-xl bg-surface px-4 py-6 text-center text-sm text-muted">Ketik minimal 2 huruf untuk mencari alat.</p>
                @elseif ($results->isEmpty())
                    <x-ui.empty-state image="kosong-alat" title="Alat tidak ditemukan" description="Periksa ejaan atau kode pada label alat. Bila alat belum terdaftar, sampaikan langsung ke laboran." />
                @else
                    <ul class="divide-y divide-line rounded-xl border border-line">
                        @foreach ($results as $item)
                            <li wire:key="r-{{ $item->id }}" class="flex flex-wrap items-center gap-3 px-4 py-3">
                                <span class="font-mono text-xs font-semibold text-ink-2">{{ $item->code }}</span>
                                <span class="min-w-0 flex-1">
                                    <span class="block font-semibold text-ink">{{ $item->name }}</span>
                                    <span class="block text-xs text-muted">{{ $item->room?->name ?? 'Lokasi belum ditentukan' }} · {{ $item->quantity }} unit</span>
                                </span>
                                <x-ui.chip :tone="$item->condition->color()" dot>{{ $item->condition->label() }}</x-ui.chip>
                                <flux:button size="sm" variant="primary" icon="exclamation-triangle" wire:click="openDamageForm({{ $item->id }})">Laporkan</flux:button>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </x-ui.card>

        <x-ui.card class="bg-primary-50/60">
            <div class="flex items-start gap-3">
                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-white text-primary"><flux:icon.qr-code /></span>
                <div class="text-sm text-ink-2">
                    <div class="font-bold text-primary-800">Lebih cepat dengan label QR</div>
                    <p class="mt-1">Setiap alat punya label QR. Pindai dengan kamera ponsel, masuk ke {{ config('app.name') }}, lalu tekan <strong>Laporkan kerusakan</strong>.</p>
                    <p class="mt-2 text-xs text-muted">Kerusakan saat praktikum juga boleh langsung disampaikan ke laboran atau dosen.</p>
                </div>
            </div>
        </x-ui.card>
    </div>

    <h2 class="mb-3 mt-8 text-lg font-extrabold text-primary-900">Laporan saya</h2>
    @if ($reports->isEmpty())
        <x-ui.card><x-ui.empty-state image="kosong-alat" title="Belum ada laporan" description="Laporan kerusakan yang kamu kirim akan tampil di sini beserta tindak lanjutnya." /></x-ui.card>
    @else
        <div class="card overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                    <tr><th class="px-5 py-3">Tanggal</th><th class="px-5 py-3">Alat</th><th class="px-5 py-3">Kerusakan</th><th class="px-5 py-3">Status & tindak lanjut</th></tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($reports as $report)
                        <tr wire:key="mine-{{ $report->id }}">
                            <td class="whitespace-nowrap px-5 py-3 text-ink-2">{{ $report->created_at->translatedFormat('d M Y') }}<span class="block text-xs text-muted">{{ $report->created_at->format('H:i') }}</span></td>
                            <td class="px-5 py-3"><span class="font-semibold text-ink">{{ $report->item->name }}</span><span class="block font-mono text-xs text-muted">{{ $report->item->code }}</span></td>
                            <td class="px-5 py-3"><x-ui.chip :tone="$report->severity->color()">{{ $report->severity->shortLabel() }} · {{ $report->quantity }} unit</x-ui.chip><span class="mt-1 block max-w-sm text-xs text-ink-2">{{ $report->description }}</span></td>
                            <td class="px-5 py-3"><x-ui.chip :tone="$report->status->color()" dot>{{ $report->status->label() }}</x-ui.chip>
                                @if ($report->resolution_note)<span class="mt-1 block max-w-sm text-xs text-ink-2">{{ $report->resolution_note }}</span>@endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $reports->links() }}</div>
    @endif

    @include('livewire.lab._damage-form')
</div>
