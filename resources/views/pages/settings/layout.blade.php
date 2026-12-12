@php
    $user = auth()->user();
@endphp

<div class="grid min-w-0 gap-6 lg:grid-cols-[260px_minmax(0,1fr)] items-start">
    {{-- Left Account Summary Card (clean soft slate on white canvas) --}}
    <aside class="rounded-3xl bg-slate-50 p-5 text-slate-900">
        <div class="flex items-center gap-3">
            <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-slate-900 text-sm font-bold text-emerald-300">
                {{ $user?->initials() ?? 'U' }}
            </span>
            <div class="min-w-0">
                <div class="truncate text-sm font-bold text-slate-900">{{ $user?->name }}</div>
                <div class="truncate text-xs text-slate-500">{{ $user?->email }}</div>
            </div>
        </div>

        <div class="mt-4 flex flex-wrap items-center gap-1.5">
            @if ($user?->hasVerifiedEmail())
                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-semibold text-emerald-800">
                    <span class="size-1.5 rounded-full bg-emerald-500"></span>
                    {{ __('Email Terverifikasi') }}
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-2.5 py-1 text-[11px] font-semibold text-amber-800">
                    <span class="size-1.5 rounded-full bg-amber-500"></span>
                    {{ __('Belum Verifikasi Email') }}
                </span>
            @endif
        </div>

        <p class="mt-4 text-xs leading-relaxed text-slate-500">
            {{ __('Akun aktif menerima notifikasi email peringatan dini saat lokasi Anda berada dalam radius gunung api Level III (Siaga) atau Level IV (Awas).') }}
        </p>

        <form method="POST" action="{{ route('logout') }}" class="mt-5">
            @csrf
            <button
                type="submit"
                class="w-full rounded-xl bg-rose-50 px-3.5 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition cursor-pointer"
            >
                {{ __('Log out') }}
            </button>
        </form>
    </aside>

    {{-- Right Settings Form Panel (high-contrast dark surface matching Flux dark components) --}}
    <div class="min-w-0 rounded-3xl bg-zinc-900 p-5 sm:p-7 text-zinc-100 shadow-lg shadow-slate-900/10">
        <div class="border-b border-white/10 pb-4">
            <flux:heading size="lg">{{ $heading ?? '' }}</flux:heading>
            <flux:subheading class="mt-1">{{ $subheading ?? '' }}</flux:subheading>
        </div>

        <div class="mt-6 w-full max-w-xl">
            {{ $slot }}
        </div>
    </div>
</div>
