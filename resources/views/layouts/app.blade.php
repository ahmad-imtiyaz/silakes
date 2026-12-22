@php
    $user = auth()->user();
    $activeRole = app(\App\Support\ActiveRole::class)->for($user);
    $roles = app(\App\Support\ActiveRole::class)->available($user);
    $menu = $activeRole ? \App\Support\Navigation::for($activeRole) : [];
    $term = \App\Models\AcademicTerm::query()->where('is_active', true)->value('name');
@endphp
<!DOCTYPE html>
<html lang="id">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen" x-data="{ menuOpen: false }">
        <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-lg focus:bg-white focus:px-3 focus:py-2">Lewati ke konten</a>

        {{-- Sidebar putih 240px (AGENT.md §8.2) --}}
        <div x-show="menuOpen" x-transition.opacity class="fixed inset-0 z-30 bg-primary-900/40 lg:hidden" @click="menuOpen = false" x-cloak></div>
        <aside class="fixed inset-y-0 left-0 z-40 flex w-60 -translate-x-full flex-col border-r border-line bg-white transition-transform duration-200 lg:translate-x-0"
               :class="menuOpen && 'translate-x-0'" aria-label="Menu utama">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-5 pt-6 pb-5" wire:navigate>
                <img src="{{ asset('images/logo-silakes.svg') }}" alt="" class="size-10" width="40" height="40">
                <span class="leading-tight">
                    <span class="block font-display text-lg font-extrabold text-primary-900">{{ config('app.name') }}</span>
                    <span class="block text-[11px] text-muted">Lab Administrasi Kesehatan</span>
                </span>
            </a>

            @if ($activeRole)
                <div class="mx-4 mb-4 rounded-xl bg-primary-50 px-3 py-2 text-xs text-primary-700">
                    Masuk sebagai <span class="font-bold">{{ $activeRole->label() }}</span>
                </div>
            @endif

            <nav class="flex-1 space-y-1 overflow-y-auto px-3">
                @foreach ($menu as $item)
                    @php($active = request()->routeIs($item['active']))
                    <a href="{{ route($item['route']) }}" wire:navigate
                       @class([
                           'flex min-h-10 items-center gap-3 rounded-xl px-3 text-sm font-medium transition',
                           'bg-primary-50 text-primary-700' => $active,
                           'text-ink-2 hover:bg-surface hover:text-primary-700' => ! $active,
                       ])
                       @if ($active) aria-current="page" @endif>
                        <flux:icon :icon="$item['icon']" variant="outline" class="size-5" />
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>

            <div class="border-t border-line p-3">
                <a href="{{ route('profile.edit') }}" wire:navigate @class(['flex min-h-10 items-center gap-3 rounded-xl px-3 text-sm font-medium text-ink-2 hover:bg-surface hover:text-primary-700', 'bg-primary-50 text-primary-700' => request()->routeIs('profile.edit', 'security.edit')])>
                    <flux:icon.cog-6-tooth variant="outline" class="size-5" /> Pengaturan akun
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="flex min-h-10 w-full items-center gap-3 rounded-xl px-3 text-sm font-medium text-ink-2 hover:bg-danger-bg hover:text-danger-text" data-test="logout-button">
                        <flux:icon.arrow-right-start-on-rectangle variant="outline" class="size-5" /> Keluar
                    </button>
                </form>
            </div>
        </aside>

        <div class="lg:pl-60">
            {{-- Topbar: judul halaman, semester aktif, "Masuk sebagai", avatar --}}
            <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-line bg-white/90 px-4 backdrop-blur sm:px-6">
                <button type="button" class="grid size-10 place-items-center rounded-xl text-ink-2 hover:bg-surface lg:hidden" @click="menuOpen = true" aria-label="Buka menu">
                    <flux:icon.bars-3 />
                </button>
                <div class="min-w-0 flex-1 truncate font-display text-base font-bold text-ink">{{ $title ?? config('app.name') }}</div>

                @if ($term)
                    <x-ui.chip tone="info" class="hidden sm:inline-flex"><flux:icon.calendar variant="micro" /> {{ $term }}</x-ui.chip>
                @endif

                @if (count($roles) > 1)
                    <flux:dropdown position="bottom" align="end">
                        <flux:button size="sm" variant="ghost" icon:trailing="chevron-down">{{ $activeRole?->label() }}</flux:button>
                        <flux:menu>
                            <flux:menu.heading>Masuk sebagai</flux:menu.heading>
                            @foreach ($roles as $role)
                                <form method="POST" action="{{ route('role.switch', $role->value) }}">
                                    @csrf
                                    <flux:menu.item as="button" type="submit" class="w-full" :icon="$role === $activeRole ? 'check' : null">{{ $role->label() }}</flux:menu.item>
                                </form>
                            @endforeach
                        </flux:menu>
                    </flux:dropdown>
                @endif

                <flux:dropdown position="bottom" align="end">
                    <button type="button" class="flex items-center gap-2 rounded-full p-1 hover:bg-surface" aria-label="Menu akun">
                        <x-ui.avatar :user="$user" />
                    </button>
                    <flux:menu>
                        <div class="px-2 py-1.5">
                            <div class="truncate text-sm font-bold text-ink">{{ $user->name }}</div>
                            <div class="truncate text-xs text-muted">{{ $user->nim ?? $user->nidn ?? $user->email }}</div>
                        </div>
                        <flux:menu.separator />
                        <flux:menu.item :href="route('profile.edit')" icon="cog-6-tooth" wire:navigate>Pengaturan akun</flux:menu.item>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full">Keluar</flux:menu.item>
                        </form>
                    </flux:menu>
                </flux:dropdown>
            </header>

            <main id="konten" class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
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
