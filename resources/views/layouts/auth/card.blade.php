<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen flex flex-col bg-white text-zinc-100 antialiased">
        <x-navbar />

        <div class="flex w-full flex-1 flex-col items-center justify-center gap-6 overflow-x-clip p-4 sm:p-6 md:p-10">
            <div class="flex w-full min-w-0 max-w-md flex-col gap-4">
                <a href="{{ route('home') }}" class="flex flex-col items-center gap-2 font-medium" wire:navigate>
                    <img
                        src="/images/branding/kaldera-logo.png"
                        alt="{{ config('app.name', 'KALDERA') }}"
                        class="h-7 sm:h-8 w-auto object-contain"
                    />
                    <span class="sr-only">{{ config('app.name', 'KALDERA') }}</span>
                </a>

                <div class="liquid-glass rounded-3xl text-stone-100">
                    <div class="px-6 py-7 sm:px-10 sm:py-8">{{ $slot }}</div>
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