{{-- Shown while the Dashboard loads its numbers. --}}
<div>
    <flux:skeleton.group animate="shimmer" class="flex flex-col gap-6">
        <div>
            <flux:skeleton class="h-7 w-40" />
            <flux:skeleton.line class="mt-2 max-w-xs" />
        </div>

        {{-- The four number cards --}}
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
            @foreach (range(1, 4) as $card)
                <div class="rounded-lg border border-ink-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:skeleton.line class="w-2/3" />
                    <flux:skeleton class="mt-3 h-9 w-16" />
                    <flux:skeleton.line class="mt-2 w-full" />
                </div>
            @endforeach
        </div>

        {{-- The two blocks --}}
        <div class="grid gap-6 lg:grid-cols-2">
            @foreach (range(1, 2) as $block)
                <div class="rounded-lg border border-ink-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:skeleton class="h-5 w-48" />

                    @foreach (range(1, 4) as $row)
                        <flux:skeleton.line class="mt-4 w-full" />
                    @endforeach
                </div>
            @endforeach
        </div>
    </flux:skeleton.group>
</div>
