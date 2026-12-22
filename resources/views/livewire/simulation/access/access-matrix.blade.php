<div>
    <x-ui.page-header title="Peran & hak akses" description="Setiap petugas hanya bisa melakukan tindakan sesuai perannya. Petugas mencatat transaksi unitnya, pimpinan melihat ringkasan, dan isi klinis rekam medis hanya terbuka untuk peran yang berwenang." />

    <div class="grid gap-6 xl:grid-cols-3">
        <x-ui.card padding="p-0" class="overflow-hidden xl:col-span-1">
            <div class="px-5 pt-5">
                <h2 class="text-lg font-extrabold text-primary-900">Pemegang peran</h2>
                <p class="text-xs text-muted">Dibagikan dosen saat sesi disiapkan. Ganti peran aktif lewat <em>Bertugas sebagai</em>.</p>
            </div>
            <ul class="mt-3 divide-y divide-line">
                @forelse ($members as $member)
                    <li class="flex items-start gap-3 px-5 py-3" wire:key="m-{{ $member['user']->id }}">
                        <x-ui.avatar :user="$member['user']" size="size-8" class="shrink-0" />
                        <div class="min-w-0">
                            <div class="font-semibold text-ink">{{ $member['user']->name }}@if ($member['user']->is(auth()->user())) <span class="text-xs font-normal text-muted">(Anda)</span>@endif</div>
                            <div class="mt-1 flex flex-wrap gap-1">
                                @forelse ($member['roles'] as $role)
                                    <x-ui.chip :tone="$role === $activeRole && $member['user']->is(auth()->user()) ? 'info' : 'gray'">{{ $role->label() }}</x-ui.chip>
                                @empty
                                    <span class="text-xs text-muted">Belum diberi peran</span>
                                @endforelse
                            </div>
                        </div>
                    </li>
                @empty
                    <li><x-ui.empty-state title="Belum ada anggota" description="Anggota ruang simulasi tampil setelah sesi disiapkan." /></li>
                @endforelse
            </ul>
        </x-ui.card>

        <x-ui.card padding="p-0" class="overflow-hidden xl:col-span-2">
            <div class="px-5 pt-5">
                <h2 class="text-lg font-extrabold text-primary-900">Matriks hak akses</h2>
                <p class="text-xs text-muted">✓ = peran boleh melakukan tindakan itu. Dosen pengampu hanya membaca (isi klinis dan laporan). Setelah hasil dikumpulkan, semua peran menjadi mode baca.</p>
            </div>
            <div class="mt-3 overflow-x-auto">
                <table class="w-full min-w-[900px] text-left text-xs">
                    <thead class="bg-surface text-muted">
                        <tr>
                            <th class="sticky left-0 bg-surface px-4 py-2.5 font-semibold uppercase tracking-wide">Tindakan</th>
                            @foreach ($roles as $role)
                                <th @class(['px-2 py-2.5 text-center font-semibold', 'bg-primary-50 text-primary-800' => $role === $activeRole]) wire:key="h-{{ $role->value }}">
                                    <span class="block text-[10px] text-muted">{{ $role->unitCode() }}</span>{{ $role->label() }}
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($abilityGroups as $module => $abilities)
                            <tr class="bg-primary-50/50" wire:key="g-{{ $loop->index }}"><td colspan="{{ count($roles) + 1 }}" class="px-4 py-1.5 font-bold text-primary-800">{{ $module }}</td></tr>
                            @foreach ($abilities as $ability)
                                <tr wire:key="a-{{ $ability->value }}">
                                    <td class="sticky left-0 bg-white px-4 py-2 text-ink first-letter:uppercase">{{ $ability->label() }}</td>
                                    @foreach ($roles as $role)
                                        <td @class(['px-2 py-2 text-center', 'bg-primary-50/60' => $role === $activeRole])>
                                            @if ($role->can($ability))
                                                <span class="font-bold text-success-text" aria-label="boleh">✓</span>
                                            @else
                                                <span class="text-line" aria-label="tidak">·</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    </div>
</div>
