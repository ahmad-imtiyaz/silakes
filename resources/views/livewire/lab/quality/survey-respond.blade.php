<div>
    <x-ui.page-header title="Survei Layanan Lab"
        description="Bantu laboratorium menjadi lebih baik. Jawaban Anda anonim: Kepala Lab hanya melihat rekap tanpa nama." />

    @if ($current)
        <x-ui.card class="mx-auto max-w-3xl">
            <button type="button" wire:click="back" class="mb-3 inline-flex items-center gap-1 text-sm font-semibold text-primary-700 hover:underline"><flux:icon.arrow-left variant="micro" /> Daftar survei</button>
            <h2 class="text-lg font-extrabold text-primary-900">{{ $current->title }}</h2>
            <p class="mb-5 text-sm text-muted">Pilih satu nilai untuk setiap pernyataan: 1 = sangat tidak puas, 5 = sangat puas.</p>
            <form wire:submit="submit" class="space-y-5">
                @foreach ($current->questions as $q)
                    @php($key = $q['key'])
                    <fieldset wire:key="ans-{{ $key }}" class="rounded-xl border border-line p-4">
                        <legend class="px-1 text-sm font-semibold text-ink">{{ $loop->iteration }}. {{ $q['text'] }}</legend>
                        @if (($q['type'] ?? 'scale') === 'scale')
                            <div class="mt-2 grid grid-cols-5 gap-2">
                                @foreach ($scale as $value => $label)
                                    <label class="flex min-h-14 cursor-pointer flex-col items-center justify-center rounded-lg border border-line px-1 py-2 text-center text-xs text-ink-2 has-checked:border-primary has-checked:bg-primary-50 has-checked:text-primary-700 hover:bg-surface">
                                        <input type="radio" wire:model="answers.{{ $key }}" value="{{ $value }}" class="sr-only" />
                                        <span class="font-display text-base font-extrabold">{{ $value }}</span>
                                        <span class="hidden sm:block">{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('answers.'.$key)<p class="mt-1 text-xs text-danger-text">{{ $message }}</p>@enderror
                        @else
                            <textarea wire:model="answers.{{ $key }}" rows="3" maxlength="1000" placeholder="Opsional" class="mt-2 w-full rounded-lg border border-line px-3 py-2 text-sm text-ink focus:outline-hidden focus:ring-2 focus:ring-primary-200"></textarea>
                        @endif
                    </fieldset>
                @endforeach
                <div class="flex justify-end gap-2">
                    <flux:button variant="ghost" wire:click="back">Batal</flux:button>
                    <flux:button type="submit" variant="primary" icon="paper-airplane">Kirim jawaban</flux:button>
                </div>
            </form>
        </x-ui.card>
    @elseif ($surveys->isEmpty())
        <x-ui.card>
            <x-ui.empty-state image="kosong-data" title="Belum ada survei yang dibuka" description="Survei kepuasan biasanya dibuka sekali per semester. Nanti akan tampil di sini dan di beranda." />
        </x-ui.card>
    @else
        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($surveys as $survey)
                <x-ui.card wire:key="open-{{ $survey->id }}">
                    <div class="flex items-start gap-3">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-primary-50 text-primary-700"><flux:icon.chat-bubble-left-right /></span>
                        <div class="min-w-0 flex-1">
                            <h2 class="font-bold text-ink">{{ $survey->title }}</h2>
                            <p class="text-xs text-muted">{{ count($survey->questions) }} pertanyaan · ±3 menit{{ $survey->closes_on ? ' · ditutup '.$survey->closes_on->translatedFormat('d M Y') : '' }}</p>
                            <div class="mt-3">
                                @if ($survey->answered)
                                    <x-ui.chip tone="success" dot>Sudah diisi. Terima kasih!</x-ui.chip>
                                @else
                                    <flux:button size="sm" variant="primary" icon="pencil-square" wire:click="startFilling({{ $survey->id }})">Isi survei</flux:button>
                                @endif
                            </div>
                        </div>
                    </div>
                </x-ui.card>
            @endforeach
        </div>
    @endif
</div>
