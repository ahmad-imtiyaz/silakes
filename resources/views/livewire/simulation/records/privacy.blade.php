<div>
    <x-ui.page-header title="Kerahasiaan & pelepasan informasi" description="Siapa membuka RME dan sebagai peran apa, termasuk percobaan yang ditolak. Salinan RME hanya diserahkan setelah permintaannya disetujui.">
        <x-slot:actions>
            @if ($canRequest)
                <flux:button variant="primary" icon="document-duplicate" wire:click="openRequest">Catat permintaan salinan</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid gap-6 xl:grid-cols-5">
        {{-- Permintaan salinan --}}
        <x-ui.card padding="p-0" class="overflow-hidden xl:col-span-2">
            <div class="px-5 pt-5">
                <h2 class="text-lg font-extrabold text-primary-900">Permintaan salinan</h2>
                <p class="text-xs text-muted">Alurnya: dicatat → disetujui atau ditolak → salinan diserahkan.</p>
            </div>
            @if ($this->requests->isEmpty())
                <x-ui.empty-state title="Belum ada permintaan" description="Permintaan salinan RME dari pasien, keluarga, atau penjamin (fiktif) akan tampil di sini." />
            @else
                <ul class="mt-3 divide-y divide-line">
                    @foreach ($this->requests as $request)
                        <li class="px-5 py-4" wire:key="rr-{{ $request->id }}">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="font-semibold text-ink">{{ $request->requester_name }}</div>
                                    <div class="text-xs text-muted">{{ $request->purpose }}</div>
                                    <div class="mt-1 text-xs text-ink-2">
                                        <span class="font-mono">{{ $request->medicalRecord->visit->visit_number }}</span> · {{ $request->medicalRecord->visit->patient->name }}
                                    </div>
                                </div>
                                <x-ui.chip :tone="$request->status->color()" dot>{{ $request->status->label() }}</x-ui.chip>
                            </div>
                            @if ($canDecide)
                                <div class="mt-3 flex flex-wrap gap-2">
                                    @if ($request->status === \App\Enums\ReleaseRequestStatus::Pending)
                                        <flux:button size="sm" variant="primary" icon="check" wire:click="approveRequest({{ $request->id }})">Setujui</flux:button>
                                        <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="openReject({{ $request->id }})">Tolak</flux:button>
                                    @elseif ($request->status === \App\Enums\ReleaseRequestStatus::Approved)
                                        <flux:button size="sm" variant="outline" icon="hand-raised" wire:click="releaseCopy({{ $request->id }})">Serahkan salinan</flux:button>
                                    @endif
                                </div>
                            @endif
                            @if ($request->released_at)
                                <p class="mt-2 text-xs text-muted">Diserahkan {{ $request->released_at->translatedFormat('d M Y H:i') }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>

        {{-- Log akses --}}
        <x-ui.card padding="p-0" class="overflow-hidden xl:col-span-3">
            <div class="flex flex-wrap items-center justify-between gap-3 px-5 pt-5">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Log akses RME</h2>
                    <p class="text-xs text-muted">{{ $deniedCount }} percobaan ditolak di ruang simulasi ini.</p>
                </div>
                <flux:switch wire:model.live="deniedOnly" label="Hanya yang ditolak" />
            </div>
            <div wire:loading.delay class="mt-3 h-1 w-full animate-pulse bg-primary-200"></div>
            @if ($logs->isEmpty())
                <x-ui.empty-state title="Belum ada akses tercatat" description="Setiap kali seseorang membuka isi klinis RME, catatannya muncul di sini." />
            @else
                <div class="mt-3 overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr><th class="px-5 py-2.5">Waktu</th><th class="px-5 py-2.5">Pengguna & peran</th><th class="px-5 py-2.5">RME</th><th class="px-5 py-2.5">Tindakan</th><th class="px-5 py-2.5">Hasil</th></tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($logs as $log)
                                <tr wire:key="al-{{ $log->id }}" @class(['bg-danger-bg/40' => ! $log->was_allowed])>
                                    <td class="px-5 py-2.5 text-xs whitespace-nowrap text-muted">{{ $log->accessed_at->translatedFormat('d M H:i') }}</td>
                                    <td class="px-5 py-2.5">
                                        <div class="font-semibold text-ink">{{ $log->user?->name ?? 'Tanpa nama' }}</div>
                                        <div class="text-xs text-muted">{{ $log->roleLabel() }}</div>
                                    </td>
                                    <td class="px-5 py-2.5">
                                        <div class="font-mono text-xs whitespace-nowrap text-ink">{{ $log->medicalRecord->visit->visit_number }}</div>
                                        <div class="text-xs text-muted">{{ $log->medicalRecord->visit->patient->name }}</div>
                                    </td>
                                    <td class="px-5 py-2.5 text-ink-2">{{ $log->action->label() }}</td>
                                    <td class="px-5 py-2.5"><x-ui.chip :tone="$log->was_allowed ? 'success' : 'danger'">{{ $log->was_allowed ? 'Diizinkan' : 'Ditolak' }}</x-ui.chip></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($logs->hasPages())
                    <div class="border-t border-line px-5 py-3">{{ $logs->links() }}</div>
                @endif
            @endif
        </x-ui.card>
    </div>

    <flux:modal name="release-request" class="w-full max-w-md">
        <form wire:submit="submitRequest" class="space-y-4">
            <div>
                <h2 class="text-lg font-extrabold text-primary-900">Catat permintaan salinan</h2>
                <p class="text-sm text-muted">Hanya RME yang sudah final yang bisa diminta salinannya.</p>
            </div>
            <flux:select wire:model="recordId" label="RME" placeholder="Pilih RME final">
                @foreach ($this->finalRecords as $final)
                    <flux:select.option :value="$final->id">{{ $final->visit->visit_number }} · {{ $final->visit->patient->name }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:input wire:model="requesterName" label="Nama pemohon (fiktif)" placeholder="mis. Asuransi Sehat Sentosa (tiruan)" />
            <flux:input wire:model="purpose" label="Keperluan" placeholder="mis. Klaim asuransi" />
            <div class="flex justify-end gap-2"><flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close><flux:button type="submit" variant="primary">Catat permintaan</flux:button></div>
        </form>
    </flux:modal>

    <flux:modal name="reject-request" class="w-full max-w-md">
        <form wire:submit="rejectRequest" class="space-y-4">
            <h2 class="text-lg font-extrabold text-primary-900">Tolak permintaan?</h2>
            <flux:textarea wire:model="rejectReason" label="Alasan penolakan" rows="2" placeholder="mis. Belum ada surat kuasa dari pasien" />
            <div class="flex justify-end gap-2"><flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close><flux:button type="submit" variant="danger">Tolak permintaan</flux:button></div>
        </form>
    </flux:modal>
</div>
