<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-slate-100/80 text-zinc-900 antialiased dark:bg-zinc-950 dark:text-zinc-100">
        <x-navbar />

        <div class="mx-auto w-full max-w-7xl px-3 py-6 sm:px-6">
            {{ $slot }}
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
