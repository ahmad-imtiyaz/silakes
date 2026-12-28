@php($menu = \App\Support\SimNavigation::for($gate, $supervisor, $facility?->type))
<!DOCTYPE html>
<html lang="id">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen" x-data="{ menuOpen: false }">
        <div x-show="menuOpen" x-transition.opacity class="fixed inset-0 z-30 bg-primary-900/50 lg:hidden" @click="menuOpen = false" x-cloak></div>

        {{-- Sidebar simulasi: ungu tua + identitas fasilitas fiktif (AGENT.md §8.2) --}}
        <aside class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-primary-900 text-white transition-transform duration-200 lg:translate-x-0"
               :class="menuOpen && 'translate-x-0'" aria-label="Menu simulasi">
            <a href="{{ route('sim.home', $workspace) }}" wire:navigate class="flex items-center gap-3 px-5 pt-6 pb-4">
                <x-ui.image :name="$facility?->logoSlot() ?? 'logo-rs-simulasi'" alt="" eager class="size-11 shrink-0" width="44" height="44" />
                <span class="min-w-0 leading-tight">
                    <span class="block line-clamp-2 font-display text-base font-extrabold leading-tight">{{ $facility?->name ?? 'Fasilitas simulasi' }}</span>
                    <span class="block text-[11px] text-primary-200">Fasilitas fiktif · Ruang #{{ $workspace->id }}</span>
                </span>
            </a>

            <div class="mx-4 mb-4 rounded-xl bg-white/10 p-3">
                <div class="text-[11px] font-semibold uppercase tracking-wide text-primary-200">Bertugas sebagai</div>
                @if ($supervisor)
                    <div class="mt-1 text-sm font-bold">Dosen pengampu <span class="font-normal text-primary-200">(mode baca)</span></div>
                @elseif ($activeRole && count($roles) > 1)
                    <form method="POST" action="{{ route('sim.role.switch', $workspace) }}" class="mt-1">
                        @csrf
                        <label for="sim-role" class="sr-only">Pilih peran</label>
                        <select id="sim-role" name="role" @change="$el.form.submit()" class="w-full rounded-lg border-0 bg-white/15 py-1.5 pr-8 pl-2 text-sm font-bold text-white focus:ring-2 focus:ring-primary-300">
                            @foreach ($roles as $role)
                                <option value="{{ $role->value }}" @selected($role === $activeRole) class="text-ink">{{ $role->label() }}</option>
                            @endforeach
                        </select>
                    </form>
                @elseif ($activeRole)
                    <div class="mt-1 text-sm font-bold">{{ $activeRole->label() }}</div>
                @else
                    <div class="mt-1 text-sm text-primary-200">Hanya melihat{{ ($readOnlyReason ?? null) ? ' ('.lcfirst($readOnlyReason).')' : '' }}</div>
                @endif
                @if (($readOnlyReason ?? null) && $activeRole)
                    <div class="mt-1.5 inline-flex items-center gap-1 rounded-md bg-white/15 px-1.5 py-0.5 text-[11px] font-semibold text-primary-100"><flux:icon.eye variant="micro" /> Mode baca</div>
                @endif
            </div>

            <nav class="flex-1 space-y-5 overflow-y-auto px-3">
                <a href="{{ route('sim.home', $workspace) }}" wire:navigate @class(['flex min-h-10 items-center gap-3 rounded-xl px-3 text-sm font-medium transition', 'bg-white text-primary-900' => request()->routeIs('sim.home'), 'text-primary-100 hover:bg-white/10' => ! request()->routeIs('sim.home')])>
                    <flux:icon.home variant="outline" class="size-5" /> Beranda fasilitas
                </a>
                @foreach ($menu as $group)
                    <div>
                        <div class="mb-1 px-3 text-[11px] font-semibold uppercase tracking-wide text-primary-300">{{ $group['heading'] }}</div>
                        @foreach ($group['items'] as $item)
                            @php($active = request()->routeIs($item['route'], ...$item['also']) || ($item['route'] === 'sim.queue' && request()->routeIs('sim.visit')))
                            <a href="{{ route($item['route'], $workspace) }}" wire:navigate @class(['flex min-h-10 items-center gap-3 rounded-xl px-3 text-sm font-medium transition', 'bg-white text-primary-900' => $active, 'text-primary-100 hover:bg-white/10' => ! $active]) @if ($active) aria-current="page" @endif>
                                <flux:icon :icon="$item['icon']" variant="outline" class="size-5" /> {{ $item['label'] }}
                            </a>
                        @endforeach
                    </div>
                @endforeach
            </nav>

            <div class="border-t border-white/10 p-3">
                <a href="{{ $backUrl }}" class="flex min-h-10 items-center gap-3 rounded-xl px-3 text-sm font-medium text-primary-100 hover:bg-white/10">
                    <flux:icon.arrow-uturn-left variant="outline" class="size-5" /> Kembali ke halaman praktikum
                </a>
            </div>
        </aside>

        <div class="lg:pl-64">
            <div class="sticky top-0 z-20">
                <x-sim.banner />
                <header class="flex h-14 items-center gap-3 border-b border-line bg-white/90 px-4 backdrop-blur sm:px-6">
                    <button type="button" class="grid size-10 place-items-center rounded-xl text-ink-2 hover:bg-surface lg:hidden" @click="menuOpen = true" aria-label="Buka menu">
                        <flux:icon.bars-3 />
                    </button>
                    <div class="min-w-0 flex-1 truncate font-display text-base font-bold text-ink">{{ $title ?? 'Simulasi' }}</div>
                    @if ($readOnlyReason ?? null)
                        <x-ui.chip tone="gray" class="hidden md:inline-flex"><flux:icon.lock-closed variant="micro" /> Mode baca · {{ $readOnlyReason }}</x-ui.chip>
                    @endif
                    @if ($activeRole)
                        <x-ui.chip tone="info" class="hidden sm:inline-flex"><flux:icon.user variant="micro" /> {{ $activeRole->label() }}</x-ui.chip>
                    @elseif ($supervisor)
                        <x-ui.chip tone="teal" class="hidden sm:inline-flex"><flux:icon.eye variant="micro" /> Mode pantau</x-ui.chip>
                    @endif
                    <x-ui.avatar :user="auth()->user()" size="size-8" />
                </header>
            </div>

            <main id="konten" class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                {{ $slot }}
            </main>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
