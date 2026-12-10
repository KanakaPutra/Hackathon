<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="relative min-h-screen flex flex-col bg-slate-950 text-zinc-100 antialiased">
        {{-- Atmospheric Volcanic Caldera Nature Background --}}
        <div
            aria-hidden="true"
            class="pointer-events-none fixed inset-0 z-0 bg-cover bg-center bg-no-repeat"
            style="background-image: url('/images/branding/auth-nature-bg.jpg');"
        ></div>
        <div
            aria-hidden="true"
            class="pointer-events-none fixed inset-0 z-0 bg-gradient-to-b from-slate-950/50 via-slate-950/35 to-slate-950/65"
        ></div>

        <div class="relative z-10 flex min-h-screen flex-col">
            <x-navbar />

            <div class="flex w-full flex-1 flex-col items-center justify-center gap-6 overflow-x-clip p-4 sm:p-6 md:p-10">
                <div class="flex w-full min-w-0 max-w-md flex-col items-center gap-4">
                    <a
                        href="{{ route('home') }}"
                        class="liquid-glass-pill inline-flex items-center justify-center rounded-full px-5 py-2.5 font-medium transition hover:bg-white/15"
                        wire:navigate
                    >
                        <img
                            src="/images/branding/kaldera-logo.png"
                            alt="{{ config('app.name', 'KALDERA') }}"
                            class="h-6 sm:h-7 w-auto object-contain"
                        />
                        <span class="sr-only">{{ config('app.name', 'KALDERA') }}</span>
                    </a>

                    <div class="liquid-glass w-full rounded-3xl text-stone-100 shadow-2xl shadow-black/40">
                        <div class="px-6 py-7 sm:px-10 sm:py-8">{{ $slot }}</div>
                    </div>
                </div>
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
