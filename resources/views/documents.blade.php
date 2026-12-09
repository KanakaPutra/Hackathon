<x-layouts::app :title="__('Documents')">
    <div class="flex h-full w-full flex-1 flex-col gap-3 sm:gap-4">
        <div class="liquid-glass rounded-3xl p-4 sm:p-6">
            <flux:heading size="lg">{{ __('Documents') }}</flux:heading>
            <flux:subheading class="mt-1">{{ __('Browse and organize uploaded files and reports.') }}</flux:subheading>
        </div>

        <div class="liquid-glass relative flex-1 overflow-hidden rounded-3xl min-h-[240px] sm:min-h-[280px]">
            <x-placeholder-pattern class="absolute inset-0 size-full stroke-gray-900/15 dark:stroke-neutral-100/15" />
        </div>
    </div>
</x-layouts::app>
