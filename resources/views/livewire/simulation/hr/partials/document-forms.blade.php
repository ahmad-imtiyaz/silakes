{{-- Catat, verifikasi, dan tolak dokumen pegawai (Bagian SDM). Dipakai di Dokumen & Kompetensi dan detail pegawai. --}}
@if ($canManageDocuments)
    <flux:modal name="document-form" class="w-full max-w-xl">
        <form wire:submit="recordDocument" class="space-y-4">
            <div>
                <h2 class="text-lg font-extrabold text-primary-900">Catat dokumen pegawai</h2>
                <p class="text-sm text-muted">Hanya data dokumennya yang dicatat (fiktif), tanpa unggah berkas. Dokumen baru berstatus menunggu verifikasi.</p>
            </div>
            <flux:select wire:model="docEmployee" label="Pegawai">
                <flux:select.option value="">— pilih pegawai —</flux:select.option>
                @foreach ($docEmployees as $option)
                    <flux:select.option value="{{ $option->id }}">{{ $option->employee_number }} · {{ $option->name }} ({{ $option->profession }}){{ $option->is_active ? '' : ' – tidak aktif' }}</flux:select.option>
                @endforeach
            </flux:select>
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:select wire:model="docType" label="Jenis dokumen">
                    <flux:select.option value="">— pilih jenis —</flux:select.option>
                    @foreach ($docTypes as $option)
                        <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="docName" label="Nama dokumen (opsional)" placeholder="mis. Sertifikat BTCLS" description="Kosong = sama dengan jenis dokumen." />
                <flux:input wire:model="docNumber" label="Nomor dokumen" placeholder="mis. SIP-FIKTIF/RSSB/099" />
                <flux:input wire:model="docIssuedOn" type="date" label="Tanggal terbit" />
                <flux:input wire:model="docExpiresOn" type="date" label="Tanggal akhir" description="Kosongkan bila tidak ada tanggal akhir (mis. ijazah, STR seumur hidup)." />
            </div>
            <flux:textarea wire:model="docNotes" label="Catatan (opsional)" rows="2" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Catat dokumen</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="verify-document" class="w-full max-w-md">
        <form wire:submit="verifyDocument" class="space-y-4">
            <div>
                <h2 class="text-lg font-extrabold text-primary-900">Verifikasi dokumen</h2>
                @if ($decidingDocument)
                    <p class="text-sm text-muted">{{ $decidingDocument->name }} {{ $decidingDocument->number }} milik {{ $decidingDocument->employee?->name }}. Pastikan data sesuai dokumen asli (simulasi).</p>
                @endif
            </div>
            <flux:textarea wire:model="decisionNote" label="Catatan verifikasi (opsional)" rows="2" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Verifikasi</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="reject-document" class="w-full max-w-md">
        <form wire:submit="rejectDocument" class="space-y-4">
            <div>
                <h2 class="text-lg font-extrabold text-primary-900">Tolak dokumen</h2>
                @if ($decidingDocument)
                    <p class="text-sm text-muted">{{ $decidingDocument->name }} {{ $decidingDocument->number }} milik {{ $decidingDocument->employee?->name }}.</p>
                @endif
            </div>
            <flux:textarea wire:model="decisionNote" label="Alasan penolakan" rows="3" placeholder="mis. Nomor SIP tidak terbaca" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="danger">Tolak dokumen</flux:button>
            </div>
        </form>
    </flux:modal>
@endif
