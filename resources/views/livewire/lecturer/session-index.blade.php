<div>
    <x-ui.page-header title="Sesi Praktikum" description="Siapkan sesi, buka presensi, bagi peran, dan pantau kelompok." />

    <x-ui.card padding="p-0" class="overflow-hidden">
        @if ($sessions->isEmpty())
            <x-ui.empty-state title="Belum ada sesi" description="Sesi praktikum untuk kelas yang Anda ampu akan tampil di sini." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-5 py-3">Jadwal</th>
                            <th class="px-5 py-3">Skenario</th>
                            <th class="px-5 py-3">Kelas</th>
                            <th class="px-5 py-3">Ruang</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Hadir</th>
                            <th class="px-5 py-3"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($sessions as $session)
                            <tr class="hover:bg-surface/60">
                                <td class="px-5 py-3 whitespace-nowrap">{{ $session->starts_at->translatedFormat('d M Y') }}<div class="text-xs text-muted">{{ $session->starts_at->format('H:i') }}–{{ $session->ends_at->format('H:i') }}</div></td>
                                <td class="px-5 py-3 font-semibold text-ink">{{ $session->scenario->title }}</td>
                                <td class="px-5 py-3">{{ $session->practicumClass->name }}<div class="text-xs text-muted">{{ $session->practicumClass->course->code }}</div></td>
                                <td class="px-5 py-3">{{ $session->room?->name ?? '–' }}</td>
                                <td class="px-5 py-3"><x-ui.chip :tone="$session->status->color()" dot>{{ $session->status->label() }}</x-ui.chip></td>
                                <td class="px-5 py-3 text-right">{{ $session->attendances_count }}</td>
                                <td class="px-5 py-3 text-right"><flux:button size="sm" variant="ghost" :href="route('lecturer.sessions.show', $session)" wire:navigate icon:trailing="chevron-right">Kelola</flux:button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-line px-5 py-3">{{ $sessions->links() }}</div>
        @endif
    </x-ui.card>
</div>
