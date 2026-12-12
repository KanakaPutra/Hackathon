<?php

use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Appearance settings')] class extends Component {
    //
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Appearance settings') }}</flux:heading>

    <x-pages::settings.layout :heading="__('Appearance')" :subheading="__('Application theme is configured for KALDERA Hybrid Dark Glass')">
        <div class="flex items-start gap-3.5 rounded-2xl bg-white/6 p-4">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-emerald-500/20 text-emerald-300">
                <flux:icon.moon class="size-5" />
            </span>
            <div class="min-w-0">
                <div class="text-sm font-semibold text-white">{{ __('Dark Mode Active') }}</div>
                <p class="mt-1 text-xs leading-relaxed text-zinc-400">
                    {{ __('Tampilan KALDERA dirancang khusus dengan kontras tinggi (Liquid Glass gelap di atas peta & kanvas putih bersih di halaman informasi) agar data kebencanaan tetap mudah dibaca siang maupun malam.') }}
                </p>
            </div>
        </div>
    </x-pages::settings.layout>
</section>
