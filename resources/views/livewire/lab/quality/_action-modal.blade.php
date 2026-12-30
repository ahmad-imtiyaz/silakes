{{-- Formulir RTL (kolom Panduan Lampiran 4). Butuh trait CreatesLabActionPlans + actionFormData(). --}}
<flux:modal name="lab-action-form" class="w-full max-w-2xl">
    <form wire:submit="saveActionPlan" class="space-y-4">
        <div>
            <flux:heading size="lg">{{ $aPlanId ? 'Ubah rencana tindak lanjut' : 'Buat rencana tindak lanjut (RTL)' }}</flux:heading>
            <flux:text class="mt-1">Kolom mengikuti format Lampiran 4. PIC dan target waktu wajib agar temuan bisa dipantau (Bab 9.2).</flux:text>
            @if ($actionSourceLabel)
                <p class="mt-2 inline-flex items-center gap-1.5 rounded-lg bg-primary-50 px-2.5 py-1 text-xs font-semibold text-primary-700"><flux:icon.link variant="micro" /> {{ $actionSourceLabel }}</p>
            @endif
        </div>
        <flux:textarea wire:model="aFinding" label="Temuan / kesenjangan" rows="2" required />
        <flux:textarea wire:model="aRisk" label="Risiko / dampak" rows="2" />
        <flux:textarea wire:model="aCorrectiveAction" label="Tindakan korektif" rows="2" required />
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <flux:label for="a-pic">PIC</flux:label>
                <select id="a-pic" wire:model="aPicId" class="mt-2 h-10 w-full rounded-lg border border-line bg-white px-3 text-sm text-ink focus:outline-hidden focus:ring-2 focus:ring-primary-200">
                    <option value="">Pilih penanggung jawab…</option>
                    @foreach ($actionPicOptions as $user)
                        <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->roles->map(fn ($r) => \App\Enums\AppRole::tryFrom($r->name)?->label())->filter()->implode(', ') }})</option>
                    @endforeach
                </select>
                @error('aPicId')<p class="mt-1 text-xs text-danger-text">{{ $message }}</p>@enderror
            </div>
            <flux:input type="date" wire:model="aDueOn" label="Target waktu" required />
        </div>
        <div class="flex justify-end gap-2">
            <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
            <flux:button type="submit" variant="primary">Simpan RTL</flux:button>
        </div>
    </form>
</flux:modal>
