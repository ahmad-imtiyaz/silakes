{{-- Formulir catat/ubah kegiatan program (peran yang boleh mencatat kegiatan). --}}
@if ($canRecord)
    <flux:modal name="activity-form" class="w-full max-w-2xl">
        <form wire:submit="saveActivity" class="space-y-4">
            <div>
                <h2 class="text-lg font-extrabold text-primary-900">{{ $editActivityId ? 'Ubah kegiatan' : 'Catat kegiatan' }}</h2>
                <p class="text-sm text-muted">Kegiatan dicatat setelah dilaksanakan. Pilih baris RPK yang dilaksanakan agar kegiatan bisa ditelusuri dari rencana sampai laporan.</p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:select wire:model.live="aProgram" label="Program" :disabled="$editActivityId !== null">
                    @foreach ($aPrograms as $option)
                        <flux:select.option value="{{ $option->id }}">{{ $option->code }} – {{ $option->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="aPlanLine" label="Baris RPK yang dilaksanakan">
                    <flux:select.option value="">— di luar rencana —</flux:select.option>
                    @foreach ($aPlanLines as $option)
                        <flux:select.option value="{{ $option->id }}">{{ $option->planned_on?->translatedFormat('d M') ?? '–' }} · {{ $option->name }} ({{ $option->plan->plan_number }})</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model="aKind" label="Jenis kegiatan">
                    @foreach ($aProgramModel->activity_kinds ?? [] as $kind)
                        <flux:select.option value="{{ $kind['code'] }}">{{ $kind['name'] }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input type="date" wire:model="aHeldOn" label="Tanggal dilaksanakan" :max="now()->toDateString()" />
                <flux:radio.group wire:model.live="aSetting" label="Tempat kegiatan" class="sm:col-span-2">
                    @foreach (\App\Enums\ActivitySetting::cases() as $setting)
                        <flux:radio value="{{ $setting->value }}" label="{{ $setting->label() }}" />
                    @endforeach
                </flux:radio.group>
                <flux:select wire:model.live="aRegion" :label="$aSetting === 'outside' ? 'Desa/kelurahan' : 'Desa/kelurahan (opsional)'">
                    <flux:select.option value="">— pilih desa —</flux:select.option>
                    @foreach ($aRegions as $option)
                        <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                @if ($aSetting === 'outside')
                    <flux:select wire:model="aNetwork" label="Jejaring (Posyandu/Pustu)" :disabled="$aNetworks->isEmpty()">
                        <flux:select.option value="">— tanpa jejaring —</flux:select.option>
                        @foreach ($aNetworks as $option)
                            <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                @else
                    <flux:select wire:model="aUnit" label="Poli/unit tempat kegiatan">
                        <flux:select.option value="">— pilih poli/unit —</flux:select.option>
                        @foreach ($aUnits as $option)
                            <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                @endif
                <flux:select wire:model="aExecutor" label="Pelaksana" class="sm:col-span-2">
                    <flux:select.option value="">— pilih pegawai —</flux:select.option>
                    @foreach ($aEmployees as $option)
                        <flux:select.option value="{{ $option->id }}">{{ $option->name }} · {{ $option->position ?? $option->profession }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <flux:textarea wire:model="aResult" label="Hasil kegiatan" rows="2" placeholder="mis. 45 balita ditimbang, 3 dirujuk ke Puskesmas (fiktif)" />
            <flux:textarea wire:model="aFollowUp" label="Tindak lanjut (opsional)" rows="2" placeholder="mis. kunjungan rumah untuk balita yang tidak hadir" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">{{ $editActivityId ? 'Simpan' : 'Catat kegiatan' }}</flux:button>
            </div>
        </form>
    </flux:modal>
@endif
