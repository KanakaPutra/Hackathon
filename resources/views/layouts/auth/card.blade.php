<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen flex flex-col bg-slate-100/80 antialiased dark:bg-linear-to-b dark:from-neutral-950 dark:to-neutral-900">
        <x-navbar />

        <div class="flex flex-1 flex-col items-center justify-center gap-6 p-6 md:p-10">
            <div class="flex w-full max-w-md flex-col gap-6">
                <a href="{{ route('home') }}" class="flex flex-col items-center gap-2 font-medium" wire:navigate>
                    <img
                        src="/images/branding/kaldera-logo.png"
                        alt="{{ config('app.name', 'KALDERA') }}"
                        class="h-7 sm:h-8 w-auto object-contain"
                    />

                    <span class="sr-only">{{ config('app.name', 'KALDERA') }}</span>
                </a>

                <div class="flex flex-col gap-6">
                    <div class="liquid-glass rounded-3xl text-stone-800 dark:text-stone-100">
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
