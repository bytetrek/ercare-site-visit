{{-- Shown while the Inspections page loads its reports. --}}
<div>
    <flux:skeleton.group animate="shimmer" class="flex flex-col gap-4">
        <div>
            <flux:skeleton class="h-7 w-40" />
            <flux:skeleton.line class="mt-2 max-w-xl" />
        </div>

        {{-- Filters --}}
        <div class="grid grid-cols-2 gap-3 rounded-lg border border-ink-200 bg-white p-4 md:grid-cols-6 dark:border-zinc-700 dark:bg-zinc-900">
            @foreach (range(1, 6) as $filter)
                <flux:skeleton class="h-9 w-full" />
            @endforeach
        </div>

        {{-- Rows --}}
        <div class="rounded-lg border border-ink-200 bg-white px-4 dark:border-zinc-700 dark:bg-zinc-900">
            @foreach (range(1, 8) as $row)
                <div class="flex items-center gap-4 border-b border-ink-100 py-3 last:border-b-0 dark:border-zinc-800">
                    <flux:skeleton.line class="w-1/3 sm:w-1/6" />
                    <flux:skeleton.line class="w-1/3 sm:w-1/5" />
                    <flux:skeleton.line class="hidden w-1/5 sm:block" />
                    <div class="flex-1"></div>
                    <flux:skeleton class="h-6 w-16 shrink-0" />
                </div>
            @endforeach
        </div>
    </flux:skeleton.group>
</div>
