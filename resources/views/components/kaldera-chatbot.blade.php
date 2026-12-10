<div data-chatbot-root class="pointer-events-none">
    {{-- Floating Launcher Button (Bottom-Left so it never overlaps map zoom controls or centered scroll CTA) --}}
    <button
        type="button"
        data-chatbot-toggle
        data-open="false"
        aria-expanded="false"
        aria-controls="kaldera-chatbot-panel"
        aria-label="{{ __('Buka HaloKALDERA Chatbot') }}"
        class="kaldera-launcher pointer-events-auto liquid-glass-pill fixed bottom-[calc(0.95rem_+_var(--pwa-ui-offset,0px))] sm:bottom-5 left-3 sm:left-6 z-40 inline-flex items-center gap-2 rounded-full p-1.5 sm:ps-1.5 sm:pe-3.5 shadow-xl transition-[bottom,transform] duration-200 hover:scale-[1.03] active:scale-[0.96] cursor-pointer"
    >
        <span class="kaldera-avatar relative flex size-8 shrink-0 items-center justify-center rounded-full border border-amber-500/40 text-sm shadow-inner">
            <span class="kaldera-launcher-k kaldera-logo-k font-extrabold" aria-hidden="true">K</span>
            <svg class="kaldera-launcher-x absolute size-4 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                <path d="M6 6l12 12M18 6 6 18" stroke-linecap="round" />
            </svg>
            <span class="kaldera-launcher-dot absolute -bottom-0.5 -right-0.5 size-2.5 rounded-full border-2 border-zinc-900 bg-emerald-400"></span>
        </span>
        <span class="hidden sm:block">
            <x-kaldera-logo size="sm" />
        </span>
    </button>

    {{-- Chatbot Floating Liquid Glass Panel --}}
    <section
        id="kaldera-chatbot-panel"
        data-chatbot-panel
        data-open="false"
        aria-hidden="true"
        inert
        aria-label="{{ __('HaloKALDERA Chatbot') }}"
        class="kaldera-chat-panel liquid-glass fixed bottom-[calc(4.15rem_+_var(--pwa-ui-offset,0px))] sm:bottom-20 inset-x-3 sm:inset-x-auto sm:left-6 z-50 flex h-[min(520px,calc(100dvh_-_10.5rem_-_var(--pwa-ui-offset,0px)))] sm:h-[min(540px,76dvh)] sm:w-[390px] flex-col overflow-hidden rounded-3xl shadow-2xl"
    >
        {{-- Header --}}
        <header class="flex items-center justify-between gap-2 border-b border-white/10 px-4 py-3">
            <button
                type="button"
                data-chatbot-reset
                title="{{ __('Mulai ulang percakapan') }}"
                aria-label="{{ __('Mulai ulang percakapan') }}"
                class="liquid-glass-pill inline-flex size-8 shrink-0 items-center justify-center rounded-full text-zinc-400 hover:text-white transition cursor-pointer"
            >
                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M21 12a9 9 0 1 1-2.64-6.36" stroke-linecap="round" />
                    <path d="M21 3v6h-6" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </button>

            <div class="min-w-0 text-center">
                <x-kaldera-logo size="lg" />
                <div class="mt-1 flex items-center justify-center gap-1.5 text-[10px] font-medium text-zinc-400">
                    <span data-chatbot-status-dot class="size-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span data-chatbot-status-text>{{ __('Asisten Siaga • 114 Panduan Resmi') }}</span>
                </div>
            </div>

            <button
                type="button"
                data-chatbot-close
                title="{{ __('Tutup chatbot') }}"
                aria-label="{{ __('Tutup chatbot') }}"
                class="liquid-glass-pill inline-flex size-8 shrink-0 items-center justify-center rounded-full text-zinc-300 hover:text-white transition cursor-pointer"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M6 6l12 12M18 6 6 18" stroke-linecap="round" />
                </svg>
            </button>
        </header>

        {{-- Messages Scroll Area --}}
        <div
            data-chatbot-messages
            aria-live="polite"
            class="flex-1 overflow-y-auto px-3.5 py-4 space-y-3.5"
        ></div>

        {{-- Quick Disaster Prompt Chips --}}
        <div
            data-chatbot-prompts
            data-fade-left="false"
            data-fade-right="true"
            title="{{ __('Gulir mouse atau seret untuk melihat topik lain') }}"
            class="kaldera-prompt-scroller flex items-center gap-1.5 overflow-x-auto overscroll-x-contain border-t border-white/10 px-3.5 pt-2.5 pb-1.5 no-scrollbar select-none"
        >
            @foreach ([
                ['label' => 'Gunung terdekat', 'prompt' => 'Gunung terdekat'],
                ['label' => 'Status gunung api', 'prompt' => 'Apa arti tingkat status gunung api?'],
                ['label' => 'Saat gempa', 'prompt' => 'Apa yang harus dilakukan saat gempa?'],
                ['label' => 'Tanda tsunami', 'prompt' => 'Bagaimana cara mengetahui tsunami akan terjadi?'],
                ['label' => 'Hujan abu', 'prompt' => 'Bagaimana melindungi air bersih saat hujan abu vulkanik?'],
                ['label' => 'Tanda longsor', 'prompt' => 'Apa yang perlu dilakukan saat hujan lebat berlangsung lama di daerah lereng?'],
                ['label' => 'Nomor darurat', 'prompt' => 'Nomor darurat'],
                ['label' => 'Tas siaga', 'prompt' => 'Tas siaga'],
            ] as $chip)
                <button
                    type="button"
                    data-chatbot-quick="{{ $chip['prompt'] }}"
                    class="liquid-glass-pill shrink-0 rounded-full px-2.5 py-1 text-[11px] font-medium text-zinc-200 hover:bg-white/12 hover:text-white transition cursor-pointer"
                >
                    {{ __($chip['label']) }}
                </button>
            @endforeach
        </div>

        {{-- Composer Form --}}
        <form data-chatbot-form class="px-3.5 pt-1 pb-3.5">
            <div class="liquid-glass-pill flex items-center gap-2 rounded-full ps-4 pe-1.5 py-1.5 focus-within:ring-1 focus-within:ring-emerald-400/60">
                <input
                    type="text"
                    data-chatbot-input
                    autocomplete="off"
                    maxlength="400"
                    placeholder="{{ __('Ketuk untuk menyapa KALDERA') }}"
                    aria-label="{{ __('Ketuk untuk menyapa KALDERA') }}"
                    class="w-full min-w-0 bg-transparent text-xs sm:text-[13px] text-white placeholder:text-zinc-400 focus:outline-none"
                />
                <button
                    type="submit"
                    aria-label="{{ __('Kirim pesan') }}"
                    class="inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-emerald-400 text-zinc-950 shadow-xs hover:bg-emerald-300 active:scale-95 transition cursor-pointer"
                >
                    <svg class="size-4 -translate-x-[0.5px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M22 2 11 13" stroke-linecap="round" stroke-linejoin="round" />
                        <path d="m22 2-7 20-4-9-9-4 20-7Z" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </button>
            </div>
        </form>
    </section>
</div>
