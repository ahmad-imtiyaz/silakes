{{-- Formulir profil program (Penanggung Jawab Program). Dipakai di daftar dan detail program. --}}
@if ($canManagePrograms)
    <flux:modal name="program-form" class="w-full max-w-2xl">
        <form wire:submit="saveProgram" class="space-y-4">
            <div>
                <h2 class="text-lg font-extrabold text-primary-900">{{ $editProgramId ? 'Ubah profil program' : 'Susun program baru' }}</h2>
                <p class="text-sm text-muted">Masalah prioritas, klaster, sasaran, wilayah, jenis kegiatan, dan penanggung jawab (semua fiktif).</p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="prCode" label="Kode program" placeholder="mis. PRG-02" />
                <flux:input wire:model="prName" label="Nama program" placeholder="mis. Pelayanan Kesehatan Lansia" />
                @if ($formClusters !== [])
                    <flux:select wire:model="prCluster" label="Klaster">
                        <flux:select.option value="">— pilih klaster —</flux:select.option>
                        @foreach ($formClusters as $option)
                            <flux:select.option value="{{ $option }}">{{ $option }}</flux:select.option>
                        @endforeach
                    </flux:select>
                @else
                    <flux:input wire:model="prCluster" label="Klaster" />
                @endif
                <flux:select wire:model="prGroup" label="Kelompok sasaran">
                    @foreach ($formGroups as $code => $group)
                        <flux:select.option value="{{ $code }}">{{ $group['name'] }}{{ $group['note'] ? ' ('.$group['note'].')' : '' }}</flux:select.option>
                    @endforeach
                </flux:select>
                <div class="sm:col-span-2"><flux:textarea wire:model="prProblem" label="Masalah prioritas" rows="3" placeholder="Masalah kesehatan di wilayah kerja yang ditangani program (fiktif)" /></div>
                <flux:select wire:model="prPic" label="Penanggung jawab program">
                    <flux:select.option value="">— pilih pegawai —</flux:select.option>
                    @foreach ($formEmployees as $option)
                        <flux:select.option value="{{ $option->id }}">{{ $option->name }} · {{ $option->position ?? $option->profession }}</flux:select.option>
                    @endforeach
                </flux:select>
                <div>
                    <div class="mb-2 text-sm font-medium text-ink">Wilayah program</div>
                    <div class="flex flex-wrap gap-3">
                        @foreach ($formRegions as $region)
                            <flux:checkbox wire:model="prRegions" value="{{ $region->id }}" label="{{ $region->name }}" />
                        @endforeach
                    </div>
                    <p class="mt-1 text-xs text-muted">Tidak dicentang = semua desa wilayah kerja.</p>
                </div>
            </div>
            <div>
                <div class="mb-2 flex items-center justify-between">
                    <div class="text-sm font-medium text-ink">Jenis kegiatan program</div>
                    <flux:button size="xs" variant="ghost" icon="plus" wire:click="addProgramKind">Tambah jenis</flux:button>
                </div>
                <div class="space-y-2">
                    @foreach ($prKinds as $index => $kind)
                        <div class="flex items-center gap-2" wire:key="kind-row-{{ $index }}">
                            <div class="flex-1"><flux:input wire:model="prKinds.{{ $index }}.name" placeholder="mis. Penimbangan balita" aria-label="Nama jenis kegiatan {{ $index + 1 }}" /></div>
                            @if ($kind['code'] !== '')<span class="font-mono text-xs text-muted">{{ $kind['code'] }}</span>@endif
                            <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="removeProgramKind({{ $index }})" aria-label="Hapus jenis kegiatan {{ $index + 1 }}" />
                        </div>
                    @endforeach
                </div>
                <p class="mt-1 text-xs text-muted">Indikator memilih jenis kegiatan mana yang dihitung (mis. hanya penimbangan). Jenis yang sudah dipakai indikator atau kegiatan tidak bisa dihapus.</p>
            </div>
            @if ($editProgramId)
                <flux:checkbox wire:model="prActive" label="Program aktif" />
            @endif
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>
@endif
