{{-- Formulir register sasaran: data sasaran (Petugas Puskesmas, Pengelola Data), nonaktif/aktif kembali (Pengelola Data). --}}
@if ($canRegister)
    <flux:modal name="target-form" class="w-full max-w-2xl">
        <form wire:submit="saveTarget" class="space-y-4">
            <div>
                <h2 class="text-lg font-extrabold text-primary-900">{{ $targetId ? 'Ubah data sasaran' : 'Data sasaran baru' }}</h2>
                <p class="text-sm text-muted">Orang fiktif. Nomor pengenal SAS- diberikan otomatis dan tidak berubah.</p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:select wire:model="tGroup" label="Kelompok sasaran">
                    @foreach ($settings->targetGroups as $code => $option)
                        <flux:select.option value="{{ $code }}">{{ $option['name'] }}{{ $option['note'] ? ' ('.$option['note'].')' : '' }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="tName" label="Nama (fiktif)" />
                <flux:select wire:model="tSex" label="Jenis kelamin">
                    <flux:select.option value="female">Perempuan</flux:select.option>
                    <flux:select.option value="male">Laki-laki</flux:select.option>
                </flux:select>
                <flux:input wire:model="tBirth" type="date" label="Tanggal lahir" />
                <flux:input wire:model="tGuardian" label="Nama orang tua/wali (fiktif)" />
                <flux:input wire:model="tRegistered" type="date" label="Tanggal didata" />
                <flux:select wire:model.live="tRegion" label="Desa domisili">
                    <flux:select.option value="">— pilih desa —</flux:select.option>
                    @foreach ($regions as $option)
                        <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model="tNetwork" label="Posyandu / jejaring">
                    <flux:select.option value="">— tanpa jejaring —</flux:select.option>
                    @foreach ($formNetworks as $option)
                        <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <div class="sm:col-span-2"><flux:input wire:model="tAddress" label="Alamat (fiktif, boleh kosong)" /></div>
                <div class="sm:col-span-2">
                    <flux:select wire:model="tPatient" label="Tautkan ke pasien (boleh kosong)">
                        <flux:select.option value="">— tidak ditautkan —</flux:select.option>
                        @foreach ($formPatients as $option)
                            <flux:select.option value="{{ $option->id }}">{{ $option->rm_number }} · {{ $option->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <p class="mt-1 text-xs text-muted">Pasien yang ditautkan bisa dicatat ke program dari register kunjungan.</p>
                </div>
                <div class="sm:col-span-2"><flux:checkbox wire:model="tNotDuplicate" label="Sudah saya periksa: orang ini berbeda dari sasaran lain yang nama, tanggal lahir, dan desanya sama" /></div>
            </div>
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>
@endif

@if ($canTidy)
    <flux:modal name="target-deactivate" class="w-full max-w-lg">
        <form wire:submit="deactivate" class="space-y-4">
            <div>
                <h2 class="text-lg font-extrabold text-primary-900">Nonaktifkan sasaran</h2>
                @isset($statusTarget)
                    <p class="text-sm text-muted"><span class="font-mono">{{ $statusTarget?->target_number }}</span> {{ $statusTarget?->name }}</p>
                @endisset
            </div>
            <flux:textarea wire:model="statusReason" label="Alasan" rows="2" placeholder="mis. Terdata dua kali, pindah domisili, sudah bukan balita" />
            <flux:select wire:model="statusOriginal" label="Ganda dari sasaran (bila data ganda)">
                <flux:select.option value="">— bukan data ganda —</flux:select.option>
                @foreach ($originalOptions ?? [] as $option)
                    <flux:select.option value="{{ $option->id }}">{{ $option->target_number }} · {{ $option->name }}</flux:select.option>
                @endforeach
            </flux:select>
            <p class="text-xs text-muted">Bila dipilih, riwayat pelayanan sasaran ini dipindahkan ke sasaran asli sehingga orangnya tetap terhitung sekali.</p>
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="danger">Nonaktifkan</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="target-reactivate" class="w-full max-w-lg">
        <form wire:submit="reactivate" class="space-y-4">
            <div>
                <h2 class="text-lg font-extrabold text-primary-900">Aktifkan kembali sasaran</h2>
                @isset($statusTarget)
                    <p class="text-sm text-muted"><span class="font-mono">{{ $statusTarget?->target_number }}</span> {{ $statusTarget?->name }}</p>
                @endisset
            </div>
            <flux:textarea wire:model="statusReason" label="Alasan" rows="2" placeholder="mis. Ternyata keliru dinonaktifkan" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Aktifkan kembali</flux:button>
            </div>
        </form>
    </flux:modal>
@endif
