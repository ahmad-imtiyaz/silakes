{{-- Tab Pemesanan ulang: rumus + papan titik pesan ulang semua barang aktif (Tahap 3, rancangan 18 bagian B). --}}
@php($reached = $reorderRows->filter(fn ($row) => $row['figures']?->reached && $row['figures']->suggestedQuantity > 0))
<div class="mb-6 grid gap-4 lg:grid-cols-3">
    <x-ui.card class="lg:col-span-2">
        @include('livewire.simulation.logistics._reorder-formula')
    </x-ui.card>
    <x-ui.card>
        <div class="flex items-center gap-3">
            <div @class(['grid size-12 shrink-0 place-items-center rounded-2xl', 'bg-warning-bg text-warning-text' => $reached->isNotEmpty(), 'bg-success-bg text-success-text' => $reached->isEmpty()])>
                <flux:icon.arrow-path-rounded-square class="size-6" />
            </div>
            <div>
                <div class="text-2xl font-extrabold text-ink tabular-nums">{{ $reached->count() }}</div>
                <div class="text-sm text-muted">barang mencapai titik pesan ulang</div>
            </div>
        </div>
        @if ($reorderDraft)
            <div class="mt-4 rounded-xl border border-primary-200 bg-primary-50 p-3 text-sm text-primary-700">
                Usulan <strong class="font-mono">{{ $reorderDraft->plan_number }}</strong> masih draf.
                <a href="{{ route('sim.logistics.plan', [$workspace, $reorderDraft->id]) }}" wire:navigate class="font-semibold underline">Buka usulan</a>
            </div>
        @elseif ($reached->isNotEmpty())
            <p class="mt-4 text-sm text-ink-2">Petugas Pengadaan bisa menyusun usulan pemesanan ulang untuk barang-barang ini.</p>
        @else
            <p class="mt-4 text-sm text-ink-2">Stok semua barang masih di atas titik pesan ulang.</p>
        @endif
    </x-ui.card>
</div>

<x-ui.card padding="p-0" class="mb-6 overflow-hidden">
    <div class="border-b border-line px-5 py-3">
        <h2 class="text-base font-extrabold text-primary-900">Titik pesan ulang per barang</h2>
        <p class="text-xs text-muted">Dihitung saat halaman dibuka dari kartu stok, pesanan, dan rencana yang sedang berjalan.</p>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                <tr>
                    <th class="px-5 py-2.5">Barang</th>
                    <th class="px-3 py-2.5 text-right">Stok layak</th>
                    <th class="px-3 py-2.5 text-right">Dalam proses</th>
                    <th class="px-3 py-2.5 text-right">Pemakaian 30 hari</th>
                    <th class="px-3 py-2.5 text-right">Titik pesan ulang</th>
                    <th class="px-3 py-2.5 text-right">Stok maks.</th>
                    <th class="px-3 py-2.5">Status</th>
                    <th class="px-5 py-2.5 text-right">Usulan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($reorderRows as $row)
                    @php($f = $row['figures'])
                    <tr wire:key="reorder-{{ $row['item']->id }}" @class(['align-top', 'bg-warning-bg/40' => $f?->reached && $f->suggestedQuantity > 0])>
                        <td class="min-w-48 px-5 py-3">
                            <div class="font-semibold text-ink">{{ $row['item']->name }}</div>
                            <div class="text-xs text-muted"><span class="font-mono">{{ $row['item']->code }}</span> · {{ $row['item']->defaultSupplier?->name ?? 'tanpa pemasok utama' }}</div>
                        </td>
                        @if ($f)
                            <td class="px-3 py-3 text-right tabular-nums text-ink-2">{{ number_format($f->stockOnHand, 0, ',', '.') }}</td>
                            <td class="px-3 py-3 text-right tabular-nums text-ink-2">{{ number_format($f->inProcess, 0, ',', '.') }}</td>
                            <td class="px-3 py-3 text-right tabular-nums text-ink-2">{{ number_format($f->usage, 0, ',', '.') }}<div class="text-[11px] text-muted">tunggu {{ $f->leadTimeDays }} hari</div></td>
                            <td class="px-3 py-3 text-right tabular-nums font-semibold text-ink">{{ number_format($f->reorderPoint, 0, ',', '.') }}<div class="whitespace-nowrap text-[11px] font-normal text-muted">{{ $f->minStock }} + ⌈{{ $f->usage }} × {{ $f->leadTimeDays }} ÷ 30⌉</div></td>
                            <td class="px-3 py-3 text-right tabular-nums text-ink-2">{{ number_format($f->maxStock, 0, ',', '.') }}</td>
                            <td class="px-3 py-3">
                                @if ($f->reached && $f->suggestedQuantity > 0)
                                    <x-ui.chip tone="warning" dot>Mencapai titik pesan ulang</x-ui.chip>
                                @elseif ($f->reached)
                                    <x-ui.chip tone="info" dot>Sudah dalam proses</x-ui.chip>
                                @else
                                    <x-ui.chip tone="success" dot>Aman</x-ui.chip>
                                @endif
                                <div class="mt-1 whitespace-nowrap text-[11px] text-muted">{{ $f->stockOnHand }} + {{ $f->inProcess }} {{ $f->reached ? '≤' : '>' }} {{ $f->reorderPoint }}</div>
                            </td>
                            <td class="px-5 py-3 text-right tabular-nums font-semibold {{ $f->reached && $f->suggestedQuantity > 0 ? 'text-primary-800' : 'text-muted' }}">
                                {{ $f->reached ? $row['item']->quantityLabel($f->suggestedQuantity) : '–' }}
                                @if ($f->reached && $f->suggestedQuantity > 0)<div class="whitespace-nowrap text-[11px] font-normal text-muted">{{ $f->maxStock }} − ({{ $f->stockOnHand }} + {{ $f->inProcess }})</div>@endif
                            </td>
                        @else
                            <td colspan="7" class="px-3 py-3 text-xs text-muted">Stok maksimum belum diisi di Data Barang, jadi titik pesan ulang tidak dihitung.</td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-ui.card>
