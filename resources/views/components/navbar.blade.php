@props([
    'floating' => false,
])

@php
    $navItems = [
        [
            'id' => 'peta',
            'label' => 'Peta',
            'href' => route('home'),
            'active' => request()->routeIs('home') || request()->routeIs('dashboard'),
            'children' => [],
        ],
        [
            'id' => 'gunung-api',
            'label' => 'Gunung Api',
            'href' => route('gunung-api'),
            'active' => request()->routeIs('gunung-api'),
            'children' => [
                ['label' => 'Perubahan Tingkat Aktivitas', 'href' => route('gunung-api', ['bagian' => 'Perubahan Tingkat Aktivitas'])],
                ['label' => 'VAR (Laporan Aktivitas)', 'href' => route('gunung-api', ['bagian' => 'VAR (Laporan Aktivitas)'])],
                ['label' => 'VEN (Laporan Erupsi)', 'href' => route('gunung-api', ['bagian' => 'VEN (Laporan Erupsi)'])],
                ['label' => 'VONA (Industri Penerbangan)', 'href' => route('gunung-api', ['bagian' => 'VONA (Industri Penerbangan)'])],
                ['label' => 'Peta KRB', 'href' => route('gunung-api', ['bagian' => 'Peta KRB'])],
                ['label' => 'Pengamatan Visual', 'href' => route('gunung-api', ['bagian' => 'Pengamatan Visual'])],
                ['label' => 'Live Seismograf', 'href' => route('gunung-api', ['bagian' => 'Live Seismograf'])],
            ],
        ],
        [
            'id' => 'gerakan-tanah',
            'label' => 'Gerakan Tanah',
            'href' => route('gerakan-tanah'),
            'active' => request()->routeIs('gerakan-tanah'),
            'children' => [
                ['label' => 'Prakiraan Gerakan Tanah', 'href' => route('gerakan-tanah', ['bagian' => 'Prakiraan Gerakan Tanah'])],
                ['label' => 'Tanggapan Kejadian', 'href' => route('gerakan-tanah', ['bagian' => 'Tanggapan Kejadian'])],
                ['label' => 'Peta Zona Kerentanan', 'href' => route('gerakan-tanah', ['bagian' => 'Peta Zona Kerentanan'])],
            ],
        ],
        [
            'id' => 'gempa-bumi-tsunami',
            'label' => 'Gempa Bumi & Tsunami',
            'href' => route('gempa-bumi-tsunami'),
            'active' => request()->routeIs('gempa-bumi-tsunami'),
            'children' => [
                ['label' => 'Gempabumi Terkini', 'href' => route('gempa-bumi-tsunami', ['bagian' => 'Gempabumi Terkini'])],
                ['label' => 'Kajian Kejadian', 'href' => route('gempa-bumi-tsunami', ['bagian' => 'Kajian Kejadian'])],
                ['label' => 'Peta Guncangan & Tsunami', 'href' => route('gempa-bumi-tsunami', ['bagian' => 'Peta Guncangan & Tsunami'])],
            ],
        ],
        [
            'id' => 'edukasi',
            'label' => 'Edukasi',
            'href' => route('edukasi'),
            'active' => request()->routeIs('edukasi'),
            'children' => [
                ['label' => 'Panduan Kesiapsiagaan', 'href' => route('edukasi', ['bagian' => 'Panduan Kesiapsiagaan'])],
                ['label' => 'Tas Siaga Bencana', 'href' => route('edukasi', ['bagian' => 'Tas Siaga Bencana'])],
                ['label' => 'Prosedur Evakuasi', 'href' => route('edukasi', ['bagian' => 'Prosedur Evakuasi'])],
                ['label' => 'Video & Infografis', 'href' => route('edukasi', ['bagian' => 'Video & Infografis'])],
            ],
        ],
    ];
@endphp

<header @class([
    'top-0 z-40 w-full px-3 pt-2.5 sm:px-6 sm:pt-3',
    'fixed inset-x-0 pointer-events-none' => $floating,
    'sticky' => ! $floating,
])>
    <div class="mx-auto max-w-7xl">
        <nav
            aria-label="{{ __('Main Navigation') }}"
            class="pointer-events-auto relative flex w-full min-w-0 items-center justify-between gap-1.5 sm:gap-2.5 py-1.5 sm:py-2"
        >
            {{-- Brand --}}
            <a
                href="{{ route('home') }}"
                wire:navigate
                aria-label="{{ config('app.name', 'KALDERA') }}"
                class="liquid-glass-pill inline-flex h-9 sm:h-10 shrink-0 items-center justify-center rounded-full px-2.5 sm:px-3.5 transition hover:bg-white/10"
            >
                <img
                    src="/images/branding/kaldera-logo.png"
                    alt="{{ config('app.name', 'KALDERA') }}"
                    class="h-3.5 sm:h-[18px] w-auto max-w-[92px] sm:max-w-none object-contain"
                />
            </a>

            {{-- Desktop Segmented Pill Nav (no icons, hidden on mobile) --}}
            <div class="liquid-glass-pill hidden lg:flex h-10 items-center gap-0.5 xl:gap-1 rounded-full p-1">
                @foreach ($navItems as $item)
                    @if ($item['children'] === [])
                        <a
                            href="{{ $item['href'] }}"
                            wire:navigate
                            @class([
                                'inline-flex h-8 items-center justify-center rounded-full px-2 xl:px-3.5 text-[11.5px] xl:text-[13px] font-medium whitespace-nowrap transition',
                                'bg-zinc-950 text-white dark:bg-white dark:text-zinc-950 shadow-xs' => $item['active'],
                                'text-zinc-600 hover:text-zinc-950 hover:bg-white/75 dark:text-zinc-300 dark:hover:text-white dark:hover:bg-zinc-700/60' => ! $item['active'],
                            ])
                        >
                            {{ $item['label'] }}
                        </a>
                    @else
                        <div class="relative group" data-navbar-popover data-navbar-dropdown-wrapper>
                            <a
                                href="{{ $item['href'] }}"
                                wire:navigate
                                data-navbar-dropdown-toggle
                                aria-expanded="false"
                                aria-controls="desktop-nav-dropdown-{{ $item['id'] }}"
                                @class([
                                    'inline-flex h-8 items-center justify-center gap-1 rounded-full px-2 xl:px-3.5 text-[11.5px] xl:text-[13px] font-medium whitespace-nowrap transition cursor-pointer',
                                    'bg-zinc-950 text-white dark:bg-white dark:text-zinc-950 shadow-xs' => $item['active'],
                                    'text-zinc-600 hover:text-zinc-950 hover:bg-white/75 dark:text-zinc-300 dark:hover:text-white dark:hover:bg-zinc-700/60' => ! $item['active'],
                                ])
                            >
                                <span>{{ $item['label'] }}</span>
                                <svg class="size-3.5 opacity-75 transition-transform duration-200 group-hover:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </a>

                            <div
                                id="desktop-nav-dropdown-{{ $item['id'] }}"
                                data-navbar-dropdown-menu
                                class="hidden group-hover:block absolute left-0 top-full pt-2 w-64 z-50"
                            >
                                <div class="rounded-2xl border border-white/60 bg-white/95 dark:border-white/10 dark:bg-zinc-900/95 backdrop-blur-xl p-1.5 shadow-xl">
                                    @foreach ($item['children'] as $child)
                                        <a
                                            href="{{ $child['href'] }}"
                                            wire:navigate
                                            class="flex items-center rounded-xl px-3 py-2 text-xs font-medium text-zinc-700 hover:bg-zinc-100 hover:text-zinc-950 dark:text-zinc-200 dark:hover:bg-zinc-800 dark:hover:text-white transition"
                                        >
                                            {{ $child['label'] }}
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>

            {{-- Right Cluster: Search + Mobile Hamburger + Theme + Notifications + Admin Controls --}}
            <div class="flex flex-1 lg:flex-initial items-center justify-end gap-1.5 sm:gap-2 min-w-0">
                {{-- Search Pill --}}
                <div class="relative flex-1 min-w-0 max-w-[165px] sm:flex-initial sm:max-w-none sm:w-32 lg:w-24 xl:w-40" data-navbar-popover>
                    <div class="liquid-glass-pill flex h-9 sm:h-10 w-full items-center gap-1.5 sm:gap-2 rounded-full px-2.5 sm:px-3 transition">
                        <svg class="size-3.5 sm:size-4 shrink-0 text-zinc-400 dark:text-zinc-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" />
                            <path d="m20 20-3.5-3.5" stroke-linecap="round" />
                        </svg>

                        <input
                            type="search"
                            data-navbar-search
                            placeholder="{{ __('Search...') }}"
                            aria-label="{{ __('Search') }}"
                            class="w-full min-w-0 bg-transparent text-xs sm:text-sm text-zinc-900 dark:text-zinc-100 placeholder:text-zinc-400 dark:placeholder:text-zinc-500 focus:outline-none"
                        />

                        <button
                            type="button"
                            data-navbar-filter-toggle
                            title="{{ __('Filter') }}"
                            aria-label="{{ __('Filter') }}"
                            class="shrink-0 text-zinc-500 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white transition cursor-pointer"
                        >
                            <svg class="size-3.5 sm:size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path d="M3 5h18l-7 8v5l-4 2v-7L3 5Z" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </button>
                    </div>

                    {{-- Filter Popover --}}
                    <div
                        data-navbar-filter-menu
                        class="hidden absolute right-0 mt-2 w-48 max-w-[calc(100vw-1.5rem)] rounded-2xl border border-white/60 bg-white/95 dark:border-white/10 dark:bg-zinc-900/95 backdrop-blur-xl p-1.5 shadow-lg z-50"
                    >
                        <div class="px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wider text-zinc-400">
                            {{ __('Filter scope') }}
                        </div>
                        @foreach (['All', 'Peta', 'Gunung Api', 'Gerakan Tanah', 'Gempa Bumi & Tsunami', 'Edukasi'] as $filterOption)
                            <button
                                type="button"
                                data-navbar-filter-option="{{ $filterOption }}"
                                class="flex w-full items-center rounded-xl px-2.5 py-1.5 text-left text-xs font-medium text-zinc-700 hover:bg-zinc-100 dark:text-zinc-200 dark:hover:bg-zinc-800 transition cursor-pointer"
                            >
                                {{ __($filterOption) }}
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Mobile Hamburger Button (immediately to the right of Search) --}}
                <button
                    type="button"
                    data-navbar-mobile-toggle
                    aria-expanded="false"
                    aria-controls="mobile-navbar-menu"
                    aria-label="{{ __('Toggle navigation menu') }}"
                    class="liquid-glass-pill lg:hidden inline-flex size-9 sm:size-10 shrink-0 items-center justify-center rounded-full text-zinc-700 dark:text-zinc-200 hover:bg-white/90 dark:hover:bg-zinc-800 transition cursor-pointer"
                >
                    <svg data-icon-open class="size-4 sm:size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M4 7h16M4 12h16M4 17h16" stroke-linecap="round" />
                    </svg>
                    <svg data-icon-close class="hidden size-4 sm:size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M6 6l12 12M18 6L6 18" stroke-linecap="round" />
                    </svg>
                </button>

                {{-- Notification Bell (Desktop / Tablet) --}}
                <div class="relative hidden sm:block shrink-0" data-navbar-popover>
                    <button
                        type="button"
                        data-navbar-notif-toggle
                        aria-label="{{ __('Notifications') }}"
                        class="liquid-glass-pill relative inline-flex size-9 sm:size-10 items-center justify-center rounded-full text-zinc-700 dark:text-zinc-200 hover:bg-white/90 dark:hover:bg-zinc-800 transition cursor-pointer"
                    >
                        <svg class="size-4 sm:size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 1 0-12 0v3.2a2 2 0 0 1-.6 1.4L4 17h5m6 0a3 3 0 1 1-6 0h6Z" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <span data-notif-dot class="absolute top-2 right-2.5 size-1.5 rounded-full bg-emerald-500"></span>
                    </button>

                    <div
                        data-navbar-notif-menu
                        class="hidden absolute right-0 mt-2 w-72 max-w-[calc(100vw-1.5rem)] rounded-2xl border border-white/60 bg-white/95 dark:border-white/10 dark:bg-zinc-900/95 backdrop-blur-xl p-3.5 shadow-lg z-50"
                    >
                        <div data-notif-title class="text-xs font-semibold text-zinc-900 dark:text-white">{{ __('Peringatan Radius Siaga') }}</div>
                        <p data-notif-body class="mt-1 text-xs leading-relaxed text-zinc-500 dark:text-zinc-400">
                            {{ __('Lokasi Anda aman di luar radius 15 km gunung api Level III (Siaga) / Level IV (Awas).') }}
                        </p>
                    </div>
                </div>

                {{-- Settings & Profile Menu (Auth) / Log in & Register (Guest) --}}
                @auth
                    <a
                        href="{{ route('profile.edit') }}"
                        wire:navigate
                        aria-label="{{ __('Settings') }}"
                        class="liquid-glass-pill hidden sm:inline-flex size-9 sm:size-10 shrink-0 items-center justify-center rounded-full text-zinc-700 dark:text-zinc-200 hover:bg-white/90 dark:hover:bg-zinc-800 transition"
                    >
                        <svg class="size-4 sm:size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <circle cx="12" cy="12" r="3" />
                            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l-.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </a>

                    <div class="relative shrink-0" data-navbar-popover>
                        <button
                            type="button"
                            data-navbar-user-toggle
                            aria-expanded="false"
                            data-test="sidebar-menu-button"
                            @class([
                                'flex items-center gap-2 rounded-full py-0.5 ps-0.5 pe-0.5 xl:pe-2.5 transition cursor-pointer',
                                'hover:bg-white/60' => $floating,
                                'hover:bg-zinc-800/70' => ! $floating,
                            ])
                        >
                            <span class="flex size-8 sm:size-9 shrink-0 items-center justify-center rounded-full bg-emerald-950 text-emerald-300 text-xs font-semibold ring-1 ring-emerald-700/40 shadow-xs">
                                {{ auth()->user()->initials() }}
                            </span>

                            <span class="hidden xl:flex flex-col text-start leading-tight">
                                <span @class([
                                    'text-xs font-semibold truncate max-w-[120px]',
                                    'text-zinc-950 drop-shadow-[0_1px_2px_rgba(255,255,255,0.85)]' => $floating,
                                    'text-white' => ! $floating,
                                ])>
                                    {{ auth()->user()->name }}
                                </span>
                                <span @class([
                                    'text-[11px] font-medium truncate max-w-[120px]',
                                    'text-zinc-800 drop-shadow-[0_1px_2px_rgba(255,255,255,0.85)]' => $floating,
                                    'text-zinc-400' => ! $floating,
                                ])>
                                    {{ auth()->user()->email }}
                                </span>
                            </span>

                            <svg @class([
                                'hidden xl:block size-3.5',
                                'text-zinc-900' => $floating,
                                'text-zinc-400' => ! $floating,
                            ]) viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </button>

                        <div
                            data-navbar-user-menu
                            class="hidden absolute right-0 mt-2 w-56 max-w-[calc(100vw-1.5rem)] rounded-2xl border border-white/60 bg-white/95 dark:border-white/10 dark:bg-zinc-900/95 backdrop-blur-xl p-1.5 shadow-lg z-50"
                        >
                            <div class="px-2.5 py-2 border-b border-zinc-100 dark:border-zinc-800">
                                <div class="text-xs font-semibold text-zinc-900 dark:text-white truncate">{{ auth()->user()->name }}</div>
                                <div class="text-[11px] text-zinc-500 dark:text-zinc-400 truncate">{{ auth()->user()->email }}</div>
                            </div>

                            <div class="py-1 flex flex-col gap-0.5">
                                <a
                                    href="{{ route('profile.edit') }}"
                                    wire:navigate
                                    class="flex items-center gap-2 rounded-xl px-2.5 py-1.5 text-xs font-medium text-zinc-700 hover:bg-zinc-100 dark:text-zinc-200 dark:hover:bg-zinc-800 transition"
                                >
                                    {{ __('Settings') }}
                                </a>
                                @if (! auth()->user()->hasVerifiedEmail() && Route::has('verification.notice'))
                                    <a
                                        href="{{ route('verification.notice') }}"
                                        wire:navigate
                                        class="flex items-center gap-2 rounded-xl px-2.5 py-1.5 text-xs font-medium text-amber-400 hover:bg-zinc-800 transition"
                                    >
                                        {{ __('Verify Email') }}
                                    </a>
                                @endif
                            </div>

                            <form method="POST" action="{{ route('logout') }}" class="border-t border-zinc-100 dark:border-zinc-800 pt-1">
                                @csrf
                                <button
                                    type="submit"
                                    data-test="logout-button"
                                    class="flex w-full items-center gap-2 rounded-xl px-2.5 py-1.5 text-left text-xs font-medium text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-950/40 transition cursor-pointer"
                                >
                                    {{ __('Log out') }}
                                </button>
                            </form>
                        </div>
                    </div>
                @else
                    <div class="hidden sm:flex shrink-0 items-center gap-1.5">
                        @if (Route::has('login'))
                            <a
                                href="{{ route('login') }}"
                                wire:navigate
                                class="liquid-glass-pill inline-flex h-9 sm:h-10 items-center justify-center rounded-full px-3 xl:px-3.5 text-xs xl:text-[13px] font-medium text-zinc-100 hover:bg-white/15 transition whitespace-nowrap"
                            >
                                {{ __('Log in') }}
                            </a>
                        @endif

                        @if (Route::has('register'))
                            <a
                                href="{{ route('register') }}"
                                wire:navigate
                                class="inline-flex h-9 sm:h-10 items-center justify-center rounded-full bg-white px-3.5 xl:px-4 text-xs xl:text-[13px] font-semibold text-zinc-950 shadow-xs hover:bg-zinc-200 transition whitespace-nowrap"
                            >
                                {{ __('Register') }}
                            </a>
                        @endif
                    </div>
                @endauth
            </div>
        </nav>

        {{-- Mobile Hamburger Menu Drawer (no icons on menu items) --}}
        <div
            id="mobile-navbar-menu"
            data-navbar-popover
            class="pointer-events-auto liquid-glass hidden lg:hidden mt-2 rounded-2xl p-3.5 max-h-[75dvh] overflow-y-auto"
        >
            <div class="flex flex-col gap-1">
                @foreach ($navItems as $item)
                    @if ($item['children'] === [])
                        <a
                            href="{{ $item['href'] }}"
                            wire:navigate
                            @class([
                                'flex items-center justify-between rounded-full px-4 py-2.5 text-sm font-medium transition',
                                'bg-zinc-950 text-white dark:bg-white dark:text-zinc-950 shadow-xs' => $item['active'],
                                'text-zinc-700 hover:bg-white/70 dark:text-zinc-200 dark:hover:bg-zinc-800/70' => ! $item['active'],
                            ])
                        >
                            <span>{{ $item['label'] }}</span>
                        </a>
                    @else
                        <div>
                            <button
                                type="button"
                                data-mobile-submenu-toggle
                                aria-expanded="{{ $item['active'] ? 'true' : 'false' }}"
                                aria-controls="mobile-submenu-{{ $item['id'] }}"
                                @class([
                                    'flex w-full items-center justify-between rounded-full px-4 py-2.5 text-sm font-medium transition cursor-pointer',
                                    'bg-zinc-950 text-white dark:bg-white dark:text-zinc-950 shadow-xs' => $item['active'],
                                    'text-zinc-700 hover:bg-white/70 dark:text-zinc-200 dark:hover:bg-zinc-800/70' => ! $item['active'],
                                ])
                            >
                                <span>{{ $item['label'] }}</span>
                                <svg
                                    data-mobile-chevron
                                    @class(['size-4 transition-transform', 'rotate-180' => $item['active']])
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    aria-hidden="true"
                                >
                                    <path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </button>

                            <div
                                id="mobile-submenu-{{ $item['id'] }}"
                                @class(['mt-1 ms-3 flex flex-col gap-0.5 border-s border-zinc-300/60 dark:border-zinc-700/60 ps-3', 'hidden' => ! $item['active']])
                            >
                                @foreach ($item['children'] as $child)
                                    <a
                                        href="{{ $child['href'] }}"
                                        wire:navigate
                                        class="rounded-xl px-3 py-1.5 text-xs font-medium text-zinc-700 hover:bg-white/60 dark:text-zinc-300 dark:hover:bg-zinc-800/60 transition"
                                    >
                                        {{ $child['label'] }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>

            @auth
                <div class="mt-3 pt-3 border-t border-zinc-200/70 dark:border-zinc-700/60 sm:hidden">
                    <div class="flex items-center justify-between gap-2">
                        <a
                            href="{{ route('profile.edit') }}"
                            wire:navigate
                            class="liquid-glass-pill inline-flex flex-1 items-center justify-center rounded-full px-3 py-2 text-xs font-medium text-zinc-700 dark:text-zinc-200"
                        >
                            {{ __('Settings') }}
                        </a>
                        <form method="POST" action="{{ route('logout') }}" class="flex-1">
                            @csrf
                            <button
                                type="submit"
                                class="inline-flex w-full items-center justify-center rounded-full bg-red-500/10 px-3 py-2 text-xs font-medium text-red-600 dark:text-red-400 cursor-pointer"
                            >
                                {{ __('Log out') }}
                            </button>
                        </form>
                    </div>
                </div>
            @else
                <div class="mt-3 pt-3 border-t border-zinc-200/70 dark:border-zinc-700/60 sm:hidden">
                    <div class="flex items-center justify-between gap-2">
                        @if (Route::has('login'))
                            <a
                                href="{{ route('login') }}"
                                wire:navigate
                                class="liquid-glass-pill inline-flex flex-1 items-center justify-center rounded-full px-3 py-2 text-xs font-medium text-zinc-100"
                            >
                                {{ __('Log in') }}
                            </a>
                        @endif
                        @if (Route::has('register'))
                            <a
                                href="{{ route('register') }}"
                                wire:navigate
                                class="inline-flex flex-1 items-center justify-center rounded-full bg-white px-3 py-2 text-xs font-semibold text-zinc-950 shadow-xs"
                            >
                                {{ __('Register') }}
                            </a>
                        @endif
                    </div>
                </div>
            @endauth
        </div>
    </div>
</header>
