{{-- Shown while the New inspection page loads its facilities and drafts. --}}
<div>
    <flux:skeleton.group animate="shimmer" class="mx-auto flex max-w-xl flex-col gap-4">
        <div class="rounded-lg border border-ink-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:skeleton class="h-7 w-56" />
            <flux:skeleton.line class="mt-2" />

            <flux:skeleton class="mt-6 h-10 w-full" />

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <flux:skeleton class="h-10 w-full" />
                <flux:skeleton class="h-10 w-full" />
            </div>

            <flux:skeleton class="mt-6 h-10 w-full" />
        </div>

        <div class="rounded-lg border border-ink-200 bg-white px-4 dark:border-zinc-700 dark:bg-zinc-900">
            @foreach (range(1, 2) as $row)
                <div class="flex items-center gap-4 border-b border-ink-100 py-3 last:border-b-0 dark:border-zinc-800">
                    <flux:skeleton.line class="w-1/2" />
                    <div class="flex-1"></div>
                    <flux:skeleton class="h-6 w-20 shrink-0" />
                </div>
            @endforeach
        </div>
    </flux:skeleton.group>
</div>
