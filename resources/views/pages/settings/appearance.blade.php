<?php

use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Appearance settings')] class extends Component {
    //
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Appearance settings') }}</flux:heading>

    <x-pages::settings.layout :heading="__('Appearance')" :subheading="__('Application theme is configured for Dark Mode')">
        <div class="inline-flex items-center gap-2 rounded-xl border border-zinc-700 bg-zinc-900 px-4 py-2.5 text-sm font-medium text-zinc-100">
            <flux:icon.moon class="size-4 text-emerald-400" />
            <span>{{ __('Dark Mode Active') }}</span>
        </div>
    </x-pages::settings.layout>
</section>
