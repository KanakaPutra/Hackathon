<x-layouts::app :title="__('Dashboard')">
    <div class="flex h-full w-full flex-1 flex-col gap-3 sm:gap-4">
        <div class="liquid-glass relative min-h-[200px] sm:min-h-[260px] flex-1 overflow-hidden rounded-3xl">
            <x-placeholder-pattern class="absolute inset-0 size-full stroke-gray-900/15 dark:stroke-neutral-100/15" />
        </div>

        <div class="grid gap-3 sm:gap-4 lg:grid-cols-3">
            <div class="liquid-glass relative min-h-[160px] sm:min-h-[220px] overflow-hidden rounded-3xl">
                <x-placeholder-pattern class="absolute inset-0 size-full stroke-gray-900/15 dark:stroke-neutral-100/15" />
            </div>

            <div class="liquid-glass relative min-h-[160px] sm:min-h-[220px] overflow-hidden rounded-3xl">
                <x-placeholder-pattern class="absolute inset-0 size-full stroke-gray-900/15 dark:stroke-neutral-100/15" />
            </div>

            {{-- Bottom-Right Wind Status Card --}}
            <x-wind-status-card />
        </div>
    </div>
</x-layouts::app>
