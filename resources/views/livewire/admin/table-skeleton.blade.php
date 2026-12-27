{{-- Shown while the Users, Facilities or Facility access page loads its data. --}}
<div>
    <flux:skeleton.group animate="shimmer" class="flex flex-col gap-4">
        <div>
            <flux:skeleton class="h-7 w-56" />
            <flux:skeleton.line class="mt-2 max-w-xl" />
        </div>

        <div class="rounded-lg border border-ink-200 bg-white px-4 dark:border-zinc-700 dark:bg-zinc-900">
            @foreach (range(1, 6) as $row)
                <div class="flex items-center gap-4 border-b border-ink-100 py-3 last:border-b-0 dark:border-zinc-800">
                    <flux:skeleton class="size-6 shrink-0 rounded-full" />
                    <flux:skeleton.line class="w-1/2 sm:w-1/4" />
                    <flux:skeleton.line class="hidden w-1/6 sm:block" />
                    <flux:skeleton.line class="hidden w-1/6 sm:block" />
                    <div class="flex-1"></div>
                    <flux:skeleton class="h-6 w-16 shrink-0" />
                </div>
            @endforeach
        </div>
    </flux:skeleton.group>
</div>
