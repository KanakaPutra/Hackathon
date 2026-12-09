@php
    $navItems = [
        [
            'label' => __('Dashboard'),
            'href' => route('dashboard'),
            'active' => request()->routeIs('dashboard'),
        ],
        [
            'label' => __('Disputed Items'),
            'href' => route('disputed-items'),
            'active' => request()->routeIs('disputed-items'),
        ],
        [
            'label' => __('Action Plan'),
            'href' => route('action-plan'),
            'active' => request()->routeIs('action-plan'),
        ],
        [
            'label' => __('Documents'),
            'href' => route('documents'),
            'active' => request()->routeIs('documents'),
        ],
    ];
@endphp

<header class="sticky top-0 z-40 w-full px-3 pt-3 sm:px-6">
    <div class="mx-auto max-w-7xl">
        <nav
            aria-label="{{ __('Main Navigation') }}"
            class="relative flex items-center justify-between gap-2 sm:gap-3 rounded-2xl bg-white/85 dark:bg-zinc-900/85 backdrop-blur-md px-3 py-2 sm:px-5 sm:py-2.5 shadow-sm ring-1 ring-zinc-950/5 dark:ring-white/10"
        >
            {{-- Brand --}}
            <a
                href="{{ route('home') }}"
                wire:navigate
                class="flex shrink-0 items-center gap-2 text-base sm:text-lg font-semibold tracking-tight whitespace-nowrap text-zinc-950 dark:text-white"
            >
                <span class="flex size-7 items-center justify-center rounded-lg bg-emerald-600/10 text-emerald-600 dark:bg-emerald-400/15 dark:text-emerald-400">
                    <x-app-logo-icon class="size-4 fill-current" />
                </span>
                <span>{{ config('app.name', 'Laravel') }}</span>
            </a>

            {{-- Desktop Segmented Pill Nav (hidden on mobile) --}}
            <div class="hidden lg:flex items-center gap-1 rounded-full bg-zinc-100/90 dark:bg-zinc-800/90 p-1 ring-1 ring-zinc-950/5 dark:ring-white/10">
                @foreach ($navItems as $item)
                    <a
                        href="{{ $item['href'] }}"
                        wire:navigate
                        @class([
                            'rounded-full px-4 py-1.5 text-sm font-medium whitespace-nowrap transition',
                            'bg-zinc-950 text-white dark:bg-white dark:text-zinc-950 shadow-xs' => $item['active'],
                            'text-zinc-600 hover:text-zinc-950 hover:bg-white/70 dark:text-zinc-300 dark:hover:text-white dark:hover:bg-zinc-700/60' => ! $item['active'],
                        ])
                    >
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </div>

            {{-- Right Cluster: Search + Mobile Hamburger + Notifications + Settings + Profile --}}
            <div class="flex items-center gap-1.5 sm:gap-2 min-w-0">
                {{-- Search Pill --}}
                <div class="relative min-w-0" data-navbar-popover>
                    <div class="flex items-center gap-1.5 sm:gap-2 rounded-full bg-white dark:bg-zinc-800/90 px-3 py-1.5 sm:py-2 ring-1 ring-zinc-950/10 dark:ring-white/10 shadow-2xs w-32 sm:w-48 lg:w-52 focus-within:ring-zinc-400 dark:focus-within:ring-zinc-500 transition">
                        <svg class="size-4 shrink-0 text-zinc-400 dark:text-zinc-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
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
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path d="M3 5h18l-7 8v5l-4 2v-7L3 5Z" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </button>
                    </div>

                    {{-- Filter Popover --}}
                    <div
                        data-navbar-filter-menu
                        class="hidden absolute right-0 mt-2 w-44 rounded-xl bg-white dark:bg-zinc-900 p-1.5 shadow-lg ring-1 ring-zinc-950/10 dark:ring-white/10 z-50"
                    >
                        <div class="px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wider text-zinc-400">
                            {{ __('Filter scope') }}
                        </div>
                        @foreach (['All', 'Disputed Items', 'Action Plan', 'Documents'] as $filterOption)
                            <button
                                type="button"
                                data-navbar-filter-option="{{ $filterOption }}"
                                class="flex w-full items-center rounded-lg px-2.5 py-1.5 text-left text-xs font-medium text-zinc-700 hover:bg-zinc-100 dark:text-zinc-200 dark:hover:bg-zinc-800 transition cursor-pointer"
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
                    class="lg:hidden inline-flex size-9 sm:size-10 shrink-0 items-center justify-center rounded-full bg-white dark:bg-zinc-800/90 text-zinc-700 dark:text-zinc-200 ring-1 ring-zinc-950/10 dark:ring-white/10 shadow-2xs hover:bg-zinc-100 dark:hover:bg-zinc-700 transition cursor-pointer"
                >
                    <svg data-icon-open class="size-4 sm:size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M4 7h16M4 12h16M4 17h16" stroke-linecap="round" />
                    </svg>
                    <svg data-icon-close class="hidden size-4 sm:size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M6 6l12 12M18 6L6 18" stroke-linecap="round" />
                    </svg>
                </button>

                {{-- Theme Toggle (Desktop / Tablet) --}}
                <button
                    type="button"
                    data-theme-toggle
                    aria-label="{{ __('Toggle color theme') }}"
                    aria-pressed="false"
                    class="hidden sm:inline-flex size-9 sm:size-10 shrink-0 items-center justify-center rounded-full bg-white dark:bg-zinc-800/90 text-zinc-700 dark:text-zinc-200 ring-1 ring-zinc-950/10 dark:ring-white/10 shadow-2xs hover:bg-zinc-100 dark:hover:bg-zinc-700 transition cursor-pointer"
                >
                    <svg data-theme-icon="sun" class="hidden size-4 sm:size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <circle cx="12" cy="12" r="4" />
                        <path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32 1.41-1.41" stroke-linecap="round" />
                    </svg>
                    <svg data-theme-icon="moon" class="size-4 sm:size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3a7 7 0 0 0 9.79 9.79Z" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </button>

                {{-- Notification Bell (Desktop / Tablet) --}}
                <div class="relative hidden sm:block shrink-0" data-navbar-popover>
                    <button
                        type="button"
                        data-navbar-notif-toggle
                        aria-label="{{ __('Notifications') }}"
                        class="relative inline-flex size-9 sm:size-10 items-center justify-center rounded-full bg-white dark:bg-zinc-800/90 text-zinc-700 dark:text-zinc-200 ring-1 ring-zinc-950/10 dark:ring-white/10 shadow-2xs hover:bg-zinc-100 dark:hover:bg-zinc-700 transition cursor-pointer"
                    >
                        <svg class="size-4 sm:size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 1 0-12 0v3.2a2 2 0 0 1-.6 1.4L4 17h5m6 0a3 3 0 1 1-6 0h6Z" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <span class="absolute top-2 right-2.5 size-1.5 rounded-full bg-emerald-500"></span>
                    </button>

                    <div
                        data-navbar-notif-menu
                        class="hidden absolute right-0 mt-2 w-64 rounded-xl bg-white dark:bg-zinc-900 p-3 shadow-lg ring-1 ring-zinc-950/10 dark:ring-white/10 z-50"
                    >
                        <div class="text-xs font-semibold text-zinc-900 dark:text-white">{{ __('Notifications') }}</div>
                        <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
                            {{ __('You are all caught up. No new alerts right now.') }}
                        </p>
                    </div>
                </div>

                {{-- Settings Button (Desktop / Tablet) --}}
                <a
                    href="{{ auth()->check() ? route('profile.edit') : route('login') }}"
                    wire:navigate
                    aria-label="{{ __('Settings') }}"
                    class="hidden sm:inline-flex size-9 sm:size-10 shrink-0 items-center justify-center rounded-full bg-white dark:bg-zinc-800/90 text-zinc-700 dark:text-zinc-200 ring-1 ring-zinc-950/10 dark:ring-white/10 shadow-2xs hover:bg-zinc-100 dark:hover:bg-zinc-700 transition"
                >
                    <svg class="size-4 sm:size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <circle cx="12" cy="12" r="3" />
                        <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </a>

                {{-- Profile Pill / Auth Actions --}}
                @auth
                    <div class="relative shrink-0" data-navbar-popover>
                        <button
                            type="button"
                            data-navbar-user-toggle
                            aria-expanded="false"
                            data-test="sidebar-menu-button"
                            class="flex items-center gap-2.5 rounded-full py-1 ps-1 pe-1.5 sm:pe-2.5 hover:bg-zinc-100/80 dark:hover:bg-zinc-800/80 transition cursor-pointer"
                        >
                            <span class="flex size-8 sm:size-9 shrink-0 items-center justify-center rounded-full bg-emerald-950 text-emerald-300 text-xs font-semibold ring-1 ring-emerald-700/40">
                                {{ auth()->user()->initials() }}
                            </span>

                            <span class="hidden md:flex flex-col text-start leading-tight">
                                <span class="text-xs font-semibold text-zinc-900 dark:text-white truncate max-w-[130px]">
                                    {{ auth()->user()->name }}
                                </span>
                                <span class="text-[11px] text-zinc-500 dark:text-zinc-400 truncate max-w-[130px]">
                                    {{ auth()->user()->email }}
                                </span>
                            </span>

                            <svg class="hidden md:block size-3.5 text-zinc-500 dark:text-zinc-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </button>

                        <div
                            data-navbar-user-menu
                            class="hidden absolute right-0 mt-2 w-56 rounded-xl bg-white dark:bg-zinc-900 p-1.5 shadow-lg ring-1 ring-zinc-950/10 dark:ring-white/10 z-50"
                        >
                            <div class="px-2.5 py-2 border-b border-zinc-100 dark:border-zinc-800">
                                <div class="text-xs font-semibold text-zinc-900 dark:text-white truncate">{{ auth()->user()->name }}</div>
                                <div class="text-[11px] text-zinc-500 dark:text-zinc-400 truncate">{{ auth()->user()->email }}</div>
                            </div>

                            <div class="py-1">
                                <a
                                    href="{{ route('profile.edit') }}"
                                    wire:navigate
                                    class="flex items-center gap-2 rounded-lg px-2.5 py-1.5 text-xs font-medium text-zinc-700 hover:bg-zinc-100 dark:text-zinc-200 dark:hover:bg-zinc-800 transition"
                                >
                                    {{ __('Settings') }}
                                </a>
                            </div>

                            <div class="border-t border-zinc-100 dark:border-zinc-800 px-2 py-2">
                                <div class="mb-1.5 px-0.5 text-[11px] font-medium text-zinc-400">{{ __('Theme') }}</div>
                                <div class="grid grid-cols-3 gap-1 rounded-full bg-zinc-100 dark:bg-zinc-800 p-0.5">
                                    <button type="button" data-theme-option="light" class="rounded-full px-2 py-1 text-[11px] font-medium transition cursor-pointer">{{ __('Light') }}</button>
                                    <button type="button" data-theme-option="dark" class="rounded-full px-2 py-1 text-[11px] font-medium transition cursor-pointer">{{ __('Dark') }}</button>
                                    <button type="button" data-theme-option="system" class="rounded-full px-2 py-1 text-[11px] font-medium transition cursor-pointer">{{ __('System') }}</button>
                                </div>
                            </div>

                            <form method="POST" action="{{ route('logout') }}" class="border-t border-zinc-100 dark:border-zinc-800 pt-1">
                                @csrf
                                <button
                                    type="submit"
                                    data-test="logout-button"
                                    class="flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-left text-xs font-medium text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-950/40 transition cursor-pointer"
                                >
                                    {{ __('Log out') }}
                                </button>
                            </form>
                        </div>
                    </div>
                @else
                    <div class="hidden sm:flex items-center gap-1.5 shrink-0">
                        @if (Route::has('login'))
                            <a
                                href="{{ route('login') }}"
                                wire:navigate
                                class="rounded-full bg-zinc-950 text-white dark:bg-white dark:text-zinc-950 px-3.5 py-1.5 text-xs font-semibold hover:opacity-90 transition whitespace-nowrap"
                            >
                                {{ __('Log in') }}
                            </a>
                        @endif
                    </div>
                @endauth
            </div>
        </nav>

        {{-- Mobile Hamburger Menu Drawer (contains Dashboard, Disputed Items, Action Plan, Documents) --}}
        <div
            id="mobile-navbar-menu"
            data-navbar-popover
            class="hidden lg:hidden mt-2 rounded-2xl bg-white/95 dark:bg-zinc-900/95 backdrop-blur-md p-3 shadow-lg ring-1 ring-zinc-950/10 dark:ring-white/10"
        >
            <div class="flex flex-col gap-1">
                @foreach ($navItems as $item)
                    <a
                        href="{{ $item['href'] }}"
                        wire:navigate
                        @class([
                            'flex items-center justify-between rounded-full px-4 py-2 text-sm font-medium transition',
                            'bg-zinc-950 text-white dark:bg-white dark:text-zinc-950 shadow-xs' => $item['active'],
                            'text-zinc-700 hover:bg-zinc-100 dark:text-zinc-200 dark:hover:bg-zinc-800' => ! $item['active'],
                        ])
                    >
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </div>

            <div class="mt-3 pt-3 border-t border-zinc-200/80 dark:border-zinc-800 flex items-center justify-between gap-2 sm:hidden">
                <span class="text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ __('Theme') }}</span>
                <div class="inline-grid grid-cols-3 gap-1 rounded-full bg-zinc-100 dark:bg-zinc-800 p-0.5">
                    <button type="button" data-theme-option="light" class="rounded-full px-2.5 py-1 text-[11px] font-medium transition cursor-pointer">{{ __('Light') }}</button>
                    <button type="button" data-theme-option="dark" class="rounded-full px-2.5 py-1 text-[11px] font-medium transition cursor-pointer">{{ __('Dark') }}</button>
                    <button type="button" data-theme-option="system" class="rounded-full px-2.5 py-1 text-[11px] font-medium transition cursor-pointer">{{ __('System') }}</button>
                </div>
            </div>

            <div class="mt-3 pt-3 border-t border-zinc-200/80 dark:border-zinc-800 flex flex-wrap items-center justify-between gap-2 sm:hidden">
                @auth
                    <a
                        href="{{ route('profile.edit') }}"
                        wire:navigate
                        class="inline-flex items-center gap-1.5 rounded-full bg-zinc-100 dark:bg-zinc-800 px-3 py-1.5 text-xs font-medium text-zinc-700 dark:text-zinc-200"
                    >
                        {{ __('Settings') }}
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex items-center rounded-full bg-red-50 dark:bg-red-950/50 px-3 py-1.5 text-xs font-medium text-red-600 dark:text-red-400 cursor-pointer"
                        >
                            {{ __('Log out') }}
                        </button>
                    </form>
                @else
                    @if (Route::has('login'))
                        <a
                            href="{{ route('login') }}"
                            wire:navigate
                            class="inline-flex items-center rounded-full bg-zinc-950 text-white dark:bg-white dark:text-zinc-950 px-4 py-1.5 text-xs font-semibold"
                        >
                            {{ __('Log in') }}
                        </a>
                    @endif
                    @if (Route::has('register'))
                        <a
                            href="{{ route('register') }}"
                            wire:navigate
                            class="inline-flex items-center rounded-full bg-zinc-100 dark:bg-zinc-800 px-4 py-1.5 text-xs font-medium text-zinc-700 dark:text-zinc-200"
                        >
                            {{ __('Register') }}
                        </a>
                    @endif
                @endauth
            </div>
        </div>
    </div>
</header>
