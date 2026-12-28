{{-- Formulir Profil Fasilitas & Wilayah (Pengelola Data): identitas, desa/kelurahan, jejaring, angka tabel sasaran. --}}
@if ($canManage)
    <flux:modal name="puskesmas-profile-form" class="w-full max-w-2xl">
        <form wire:submit="saveProfile" class="space-y-4">
            <div>
                <h2 class="text-lg font-extrabold text-primary-900">Ubah identitas Puskesmas</h2>
                <p class="text-sm text-muted">Semua data fiktif. Kode fasilitas tetap mengikuti paket data.</p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="pName" label="Nama Puskesmas" />
                <flux:input wire:model="pCategory" label="Kategori" placeholder="mis. Puskesmas non-rawat inap" />
                <div class="sm:col-span-2"><flux:input wire:model="pAddress" label="Alamat (fiktif)" /></div>
                <flux:input wire:model="pDistrict" label="Kecamatan (fiktif)" />
                <flux:input wire:model="pRegency" label="Kabupaten/kota (fiktif)" />
                <flux:select wire:model="pHead" label="Kepala Puskesmas">
                    <flux:select.option value="">— pilih pegawai —</flux:select.option>
                    @foreach ($employees as $option)
                        <flux:select.option value="{{ $option->id }}">{{ $option->name }} ({{ $option->employee_number }})</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="pPhone" label="Telepon (fiktif)" />
                <flux:input wire:model="pArea" type="number" step="0.01" min="0" label="Luas wilayah (km²)" />
                <flux:input wire:model="pYear" type="number" min="2000" max="2100" label="Periode data (tahun)" />
                <div class="sm:col-span-2"><flux:input wire:model="pSource" label="Sumber data profil" placeholder="mis. Profil kecamatan (fiktif)" /></div>
            </div>
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="region-form" class="w-full max-w-xl">
        <form wire:submit="saveRegion" class="space-y-4">
            <div>
                <h2 class="text-lg font-extrabold text-primary-900">{{ $regionId ? 'Ubah desa/kelurahan' : 'Tambah desa/kelurahan' }}</h2>
                <p class="text-sm text-muted">Wilayah kerja fiktif. Cantumkan sumber dan periode data penduduk.</p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="rCode" label="Kode" placeholder="mis. DS-C" />
                <flux:select wire:model="rType" label="Jenis">
                    @foreach ($regionTypes as $option)
                        <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <div class="sm:col-span-2"><flux:input wire:model="rName" label="Nama" placeholder="mis. Desa C" /></div>
                <flux:input wire:model="rPopulation" type="number" min="0" label="Jumlah penduduk" />
                <flux:input wire:model="rHouseholds" type="number" min="0" label="Jumlah kepala keluarga (KK)" />
                <flux:input wire:model="rSource" label="Sumber data" placeholder="mis. Data desa (fiktif)" />
                <flux:input wire:model="rYear" type="number" min="2000" max="2100" label="Periode data (tahun)" />
            </div>
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="network-form" class="w-full max-w-xl">
        <form wire:submit="saveNetwork" class="space-y-4">
            <div>
                <h2 class="text-lg font-extrabold text-primary-900">{{ $networkId ? 'Ubah jejaring' : 'Tambah jejaring' }}</h2>
                <p class="text-sm text-muted">Posyandu, Puskesmas Pembantu, atau Poskesdes di desa wilayah kerja.</p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:select wire:model="nRegion" label="Desa/kelurahan">
                    <flux:select.option value="">— pilih desa —</flux:select.option>
                    @foreach ($regions as $option)
                        <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="nType" label="Jenis jejaring">
                    @foreach ($networkTypes as $option)
                        <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="nCode" label="Kode" placeholder="mis. PSY-A3" />
                <flux:input wire:model="nName" label="Nama" placeholder="mis. Posyandu Melati 3" />
                <div class="sm:col-span-2"><flux:input wire:model="nAddress" label="Alamat/lokasi (fiktif)" /></div>
                @if ($nType === 'posyandu')
                    <flux:input wire:model="nCadres" type="number" min="0" label="Jumlah kader" />
                @endif
                @if ($networkId)
                    <div class="flex items-end pb-2"><flux:checkbox wire:model="nActive" label="Masih aktif" /></div>
                @endif
            </div>
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="estimate-form" class="w-full max-w-md">
        <form wire:submit="saveEstimate" class="space-y-4">
            <div>
                <h2 class="text-lg font-extrabold text-primary-900">Angka tabel sasaran</h2>
                <p class="text-sm text-muted">{{ $targetGroups[$eGroup]['name'] ?? $eGroup }} · {{ $regions->firstWhere('id', (int) $eRegion)?->name }} · tahun {{ $this->selectedYear() }}</p>
            </div>
            <flux:input wire:model="eCount" type="number" min="0" label="Jumlah sasaran (orang)" />
            <flux:input wire:model="eSource" label="Sumber data" placeholder="mis. Pendataan kader (fiktif)" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>
@endif
