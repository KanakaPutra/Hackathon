<div class="mb-6 py-2">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 text-[11px] font-medium text-slate-700">
            <span class="size-1.5 rounded-full bg-emerald-500"></span>
            {{ __('Pengaturan Akun') }}
        </span>

        <a
            href="{{ route('home') }}"
            wire:navigate
            class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-3.5 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 transition"
        >
            <span>{{ __('Lihat di Peta') }}</span>
            <span aria-hidden="true">&rarr;</span>
        </a>
    </div>

    <h1 class="mt-3 text-xl sm:text-2xl font-bold tracking-tight text-slate-900">
        {{ __('Settings') }}
    </h1>
    <p class="mt-1 max-w-2xl text-xs sm:text-sm text-slate-500">
        {{ __('Manage your profile and account settings') }}
    </p>

    {{-- Clean Horizontal Pill Navigation --}}
    <nav aria-label="{{ __('Settings') }}" class="mt-4 flex flex-wrap gap-1.5">
        <a
            href="{{ route('profile.edit') }}"
            wire:navigate
            @class([
                'rounded-full px-3.5 py-1.5 text-xs font-medium transition',
                'bg-slate-900 text-white' => request()->routeIs('profile.edit'),
                'bg-slate-100 text-slate-600 hover:bg-slate-200/80 hover:text-slate-900' => ! request()->routeIs('profile.edit'),
            ])
        >
            {{ __('Profile') }}
        </a>
        <a
            href="{{ route('security.edit') }}"
            wire:navigate
            @class([
                'rounded-full px-3.5 py-1.5 text-xs font-medium transition',
                'bg-slate-900 text-white' => request()->routeIs('security.edit'),
                'bg-slate-100 text-slate-600 hover:bg-slate-200/80 hover:text-slate-900' => ! request()->routeIs('security.edit'),
            ])
        >
            {{ __('Security') }}
        </a>
        <a
            href="{{ route('appearance.edit') }}"
            wire:navigate
            @class([
                'rounded-full px-3.5 py-1.5 text-xs font-medium transition',
                'bg-slate-900 text-white' => request()->routeIs('appearance.edit'),
                'bg-slate-100 text-slate-600 hover:bg-slate-200/80 hover:text-slate-900' => ! request()->routeIs('appearance.edit'),
            ])
        >
            {{ __('Appearance') }}
        </a>
    </nav>
</div>
