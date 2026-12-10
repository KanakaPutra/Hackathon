@php
    $source = config('magma.attribution.source', 'MAGMA Indonesia, PVMBG');
    $officialUrl = config('magma.attribution.official_url', 'https://magma.esdm.go.id');
    $disclaimer = config('magma.attribution.disclaimer', 'Aplikasi ini bukan merupakan kanal peringatan resmi PVMBG.');
@endphp

<div
    data-magma-attribution
    class="liquid-glass-pill mt-4 flex min-w-0 flex-wrap items-center justify-between gap-2 rounded-2xl px-4 py-2.5 text-[11px] text-zinc-300 break-words"
>
    <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
        <span>
            {{ __('Sumber informasi:') }}
            <a href="{{ $officialUrl }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-white underline underline-offset-2 hover:text-emerald-300">
                {{ $source }}
            </a>
        </span>
        <span aria-hidden="true" class="text-zinc-500">&bull;</span>
        <span>
            {{ __('Pembaruan:') }}
            <strong data-magma-updated-at class="font-medium text-zinc-100">{{ __('Menunggu sinkronisasi') }}</strong>
        </span>
    </div>

    <div class="text-zinc-400">
        {{ $disclaimer }}
    </div>
</div>
