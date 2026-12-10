@props([
    'title' => null,
    'fullBleed' => false,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-gradient-to-br from-sky-50 via-slate-100 to-emerald-50/70 text-zinc-900 antialiased dark:from-zinc-950 dark:via-zinc-950 dark:to-emerald-950/20 dark:text-zinc-100">
        <x-navbar :floating="$fullBleed" />

        @if ($fullBleed)
            <div class="w-full overflow-x-clip">
                {{ $slot }}
            </div>
        @else
            <div class="mx-auto w-full max-w-7xl overflow-x-clip px-3 py-4 sm:px-6 sm:py-6">
                {{ $slot }}
            </div>
        @endif

        <x-kaldera-chatbot />

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
