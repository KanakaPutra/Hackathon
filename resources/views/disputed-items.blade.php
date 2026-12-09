<x-layouts::app :title="__('Disputed Items')">
    <div class="flex h-full w-full flex-1 flex-col gap-4 rounded-xl">
        <div class="rounded-2xl border border-neutral-200 bg-white p-6 dark:border-neutral-700 dark:bg-zinc-900">
            <flux:heading size="lg">{{ __('Disputed Items') }}</flux:heading>
            <flux:subheading class="mt-1">{{ __('Review and manage items currently under dispute.') }}</flux:subheading>
        </div>

        <div class="relative flex-1 overflow-hidden rounded-2xl border border-neutral-200 dark:border-neutral-700 min-h-[280px]">
            <x-placeholder-pattern class="absolute inset-0 size-full stroke-gray-900/20 dark:stroke-neutral-100/20" />
        </div>
    </div>
</x-layouts::app>
