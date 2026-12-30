{{-- Formulir tambah/ubah pegawai (Bagian SDM). Dipakai di Data Pegawai dan detail pegawai. --}}
@if ($canManageEmployees)
    <flux:modal name="employee-form" class="w-full max-w-2xl">
        <form wire:submit="saveEmployee" class="space-y-4">
            <div>
                <h2 class="text-lg font-extrabold text-primary-900">{{ $editEmployeeId ? 'Ubah data pegawai' : 'Tambah pegawai' }}</h2>
                <p class="text-sm text-muted">Pegawai fiktif. Pusat biaya yang dikosongkan diisi pusat biaya milik unit penempatan.</p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="formNumber" label="Nomor pegawai" placeholder="mis. PGW-030" />
                <flux:input wire:model="formName" label="Nama (fiktif)" placeholder="mis. Rizky Maulana (fiktif)" />
                <flux:select wire:model="formProfession" label="Profesi">
                    <flux:select.option value="">— pilih profesi —</flux:select.option>
                    @foreach ($formProfessions as $option)
                        <flux:select.option value="{{ $option }}">{{ $option }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="formPosition" label="Jabatan" placeholder="mis. Perekam Medis Pelaksana" />
                <flux:select wire:model="formUnit" label="Unit penempatan">
                    <flux:select.option value="">— pilih unit —</flux:select.option>
                    @foreach ($formUnits as $option)
                        <flux:select.option value="{{ $option->id }}">{{ $option->name }} ({{ $option->code }})</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model="formCostCenter" label="Pusat biaya (U-05B)">
                    <flux:select.option value="">Ikuti unit penempatan</flux:select.option>
                    @foreach ($formCostCenters as $option)
                        <flux:select.option value="{{ $option->id }}">{{ $option->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model="formEmploymentType" label="Jenis hubungan kerja">
                    @foreach ($formEmploymentTypes as $option)
                        <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="formStartedOn" type="date" label="Mulai kerja" />
                <flux:input wire:model="formOvertimeRate" type="number" min="0" step="1000" label="Tarif lembur per jam (Rp, fiktif)" placeholder="Boleh dikosongkan" />
                @if ($editEmployeeId)
                    <div class="flex items-end pb-2"><flux:checkbox wire:model="formActive" label="Pegawai aktif" /></div>
                @endif
            </div>
            <fieldset class="rounded-xl border border-line p-4">
                <legend class="px-1 text-sm font-semibold text-ink">Gaji (fiktif, untuk menu Penggajian U-05B)</legend>
                <div class="grid gap-4 sm:grid-cols-3">
                    <flux:select wire:model="formPayrollGroup" label="Kelompok penggajian">
                        @unless ($editEmployeeId)
                            <flux:select.option value="">Ikut tabel paket (bawaan)</flux:select.option>
                        @endunless
                        @foreach ($formPayrollGroups as $option)
                            <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <div x-show="['salary', 'honorarium'].includes($wire.formPayrollGroup)">
                        <flux:input wire:model="formBaseSalary" type="number" min="0" step="50000" label="Gaji pokok / honor (Rp)" />
                    </div>
                    <div x-show="$wire.formPayrollGroup === 'salary'">
                        <flux:input wire:model="formAllowance" type="number" min="0" step="50000" label="Tunjangan tetap (Rp)" placeholder="Boleh 0" />
                    </div>
                </div>
                <p class="mt-2 text-xs text-muted">Gaji: gaji pokok + tunjangan, kena iuran latihan. Honorarium: honor tetap tanpa tunjangan dan iuran. Tidak digaji: dokter mitra. Perubahan berlaku pada daftar gaji yang disusun atau dihitung ulang sesudahnya.</p>
            </fieldset>
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>
@endif
