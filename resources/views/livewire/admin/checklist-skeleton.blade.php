{{-- Shown while the Checklist page loads its sections and questions. --}}
<div>
    <flux:skeleton.group animate="shimmer" class="flex flex-col gap-4">
        <div>
            <flux:skeleton class="h-7 w-56" />
            <flux:skeleton.line class="mt-2 max-w-xl" />
        </div>

        <div class="grid gap-4 lg:grid-cols-[14rem_minmax(0,1fr)]">
            {{-- Section list --}}
            <div class="flex gap-2 overflow-hidden lg:flex-col">
                @foreach (range(1, 7) as $sectionButton)
                    <flux:skeleton class="h-10 w-32 shrink-0 rounded-lg lg:w-full" />
                @endforeach
            </div>

            {{-- Questions --}}
            <div class="rounded-lg border border-ink-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                <div class="border-b border-ink-100 px-4 py-3 dark:border-zinc-700">
                    <flux:skeleton class="h-6 w-40" />
                </div>

                @foreach (range(1, 8) as $row)
                    <div class="flex items-center gap-3 border-b border-ink-100 px-4 py-2.5 last:border-b-0 dark:border-zinc-800">
                        <flux:skeleton class="size-4 shrink-0" />
                        <flux:skeleton.line class="w-2/3 sm:w-1/2" />
                        <div class="flex-1"></div>
                        <flux:skeleton class="hidden h-5 w-24 shrink-0 rounded-full sm:block" />
                        <flux:skeleton class="h-5 w-20 shrink-0" />
                    </div>
                @endforeach
            </div>
        </div>
    </flux:skeleton.group>
</div>
