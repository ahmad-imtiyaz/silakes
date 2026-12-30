@php($selectClass = 'h-10 w-full rounded-lg border border-line bg-white px-3 text-sm text-ink focus:outline-hidden focus:ring-2 focus:ring-primary-200')
<flux:modal name="lab-survey-form" class="w-full max-w-2xl">
    <form wire:submit="saveSurvey" class="space-y-4">
        <div>
            <flux:heading size="lg">{{ $surveyHeading }}</flux:heading>
            <flux:text class="mt-1">Survei anonim: hasil hanya menampilkan rekap, tanpa nama responden. Setiap pertanyaan dinilai 1–5; satu isian saran ditambahkan otomatis.</flux:text>
        </div>
        <flux:input wire:model="sTitle" label="Judul survei" />
        @error('sTitle')<p class="-mt-3 text-xs text-danger-text">{{ $message }}</p>@enderror
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <flux:label for="s-term">Semester</flux:label>
                <select id="s-term" wire:model="sTermId" class="mt-2 {{ $selectClass }}">
                    @foreach ($terms as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <flux:label for="s-aud">Responden</flux:label>
                <select id="s-aud" wire:model="sAudience" class="mt-2 {{ $selectClass }}">
                    @foreach (\App\Enums\LabSurveyAudience::cases() as $aud)<option value="{{ $aud->value }}">{{ $aud->label() }}</option>@endforeach
                </select>
            </div>
            <flux:input type="date" wire:model="sOpensOn" label="Dibuka mulai" />
            <div>
                <flux:input type="date" wire:model="sClosesOn" label="Ditutup pada" />
                @error('sClosesOn')<p class="mt-1 text-xs text-danger-text">{{ $message }}</p>@enderror
            </div>
        </div>
        <div>
            <flux:textarea wire:model="sQuestions" label="Pertanyaan skala 1–5 (satu per baris, 3–15 pertanyaan)" rows="8" />
            @error('sQuestions')<p class="mt-1 text-xs text-danger-text">{{ $message }}</p>@enderror
        </div>
        <div class="flex justify-end gap-2">
            <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
            <flux:button type="submit" variant="primary">Simpan draf</flux:button>
        </div>
    </form>
</flux:modal>
