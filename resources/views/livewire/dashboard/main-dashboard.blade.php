<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Dashboard') }}</flux:heading>
            <flux:text class="mt-1 max-w-2xl">
                {{ __("What's happening at your facilities.") }}
            </flux:text>
        </div>

        @if ($canStartInspection)
            <flux:button variant="primary" icon="plus" :href="route('inspections.create')" wire:navigate.hover>
                {{ __('New inspection') }}
            </flux:button>
        @endif
    </div>

    {{-- The four number cards. Each one opens the list behind its number. --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
        <a
            href="{{ route('inspections.index', ['from' => $monthStart, 'to' => $monthEnd]) }}"
            wire:navigate.hover
            class="rounded-lg border border-ink-200 bg-white p-4 hover:border-ink-300 dark:border-zinc-700 dark:bg-zinc-900"
        >
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wide text-ink-500 dark:text-zinc-400">{{ __('Inspections') }}</span>
                <flux:icon.clipboard-document-list class="size-5 text-brand-600" />
            </div>
            <div class="mt-3 text-3xl font-bold tabular-nums text-ink-900 dark:text-white">{{ $inspectionsThisMonth }}</div>
            <div class="mt-1 text-xs text-ink-500 dark:text-zinc-400">{{ __('Submitted visits this month') }}</div>
        </a>

        <a
            href="{{ route('inspections.index', ['status' => 'open']) }}"
            wire:navigate.hover
            class="rounded-lg border border-ink-200 bg-white p-4 hover:border-ink-300 dark:border-zinc-700 dark:bg-zinc-900"
        >
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wide text-ink-500 dark:text-zinc-400">{{ __('Open reports') }}</span>
                <flux:icon.document-text class="size-5 text-amber-600" />
            </div>
            <div class="mt-3 text-3xl font-bold tabular-nums text-ink-900 dark:text-white">{{ $openReportCount }}</div>
            <div class="mt-1 text-xs text-ink-500 dark:text-zinc-400">{{ __('Waiting on issue fixes') }}</div>
        </a>

        <a
            href="{{ route('issues.index') }}"
            wire:navigate.hover
            class="rounded-lg border border-ink-200 bg-white p-4 hover:border-ink-300 dark:border-zinc-700 dark:bg-zinc-900"
        >
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wide text-ink-500 dark:text-zinc-400">{{ __('Open issues') }}</span>
                <flux:icon.exclamation-triangle class="size-5 text-rose-600" />
            </div>
            <div class="mt-3 text-3xl font-bold tabular-nums text-ink-900 dark:text-white">{{ $openIssueCount }}</div>
            <div class="mt-1 text-xs text-ink-500 dark:text-zinc-400">{{ __('Across your facilities') }}</div>
        </a>

        <a
            href="{{ route('issues.index') }}"
            wire:navigate.hover
            class="rounded-lg border border-ink-200 bg-white p-4 hover:border-ink-300 dark:border-zinc-700 dark:bg-zinc-900"
        >
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wide text-ink-500 dark:text-zinc-400">{{ __('Overdue issues') }}</span>
                <flux:icon.clock class="size-5 text-ink-500" />
            </div>
            <div class="mt-3 text-3xl font-bold tabular-nums text-ink-900 dark:text-white">{{ $overdueIssueCount }}</div>
            <div class="mt-1 text-xs text-ink-500 dark:text-zinc-400">{{ __('Open for more than 30 days') }}</div>
        </a>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Due for inspection --}}
        <section class="rounded-lg border border-ink-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
            <div class="border-b border-ink-100 px-5 py-4 dark:border-zinc-800">
                <flux:heading>{{ __('Due for inspection') }}</flux:heading>
                <flux:text class="mt-0.5 text-xs">{{ __('No submitted visit in the last 30 days') }}</flux:text>
            </div>

            @if ($dueFacilities === [])
                <div class="flex items-center gap-3 px-5 py-4 text-sm text-ink-600 dark:text-zinc-300">
                    <flux:icon.check class="size-5 text-emerald-600" />
                    {{ __('All your facilities are up to date.') }}
                </div>
            @else
                <ul class="divide-y divide-ink-100 dark:divide-zinc-800">
                    @foreach ($dueFacilities as $dueFacility)
                        <li wire:key="due-{{ $dueFacility['id'] }}" class="flex items-center gap-3 px-5 py-3">
                            <flux:icon.clock class="size-5 shrink-0 text-amber-600" />

                            <div class="min-w-0 flex-1">
                                <a
                                    href="{{ route('inspections.index', ['facility' => $dueFacility['id']]) }}"
                                    wire:navigate.hover
                                    class="block truncate text-sm font-semibold text-ink-900 hover:underline dark:text-white"
                                >{{ $dueFacility['name'] }}</a>
                                <div class="text-xs text-ink-500 dark:text-zinc-400">{{ $dueFacility['lastVisitText'] }}</div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Open issues by facility: a click opens the Issues page for that facility. --}}
        <section class="rounded-lg border border-ink-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:heading>{{ __('Open issues by facility') }}</flux:heading>

            @if ($issueBars === [])
                <div class="mt-4 flex items-center gap-3 text-sm text-ink-600 dark:text-zinc-300">
                    <flux:icon.check class="size-5 text-emerald-600" />
                    {{ __('No open issues.') }}
                </div>
            @else
                <div class="mt-4 flex flex-col gap-3">
                    @foreach ($issueBars as $issueBar)
                        <a
                            wire:key="bar-{{ $issueBar['id'] }}"
                            href="{{ route('issues.index', ['facility' => $issueBar['id']]) }}"
                            wire:navigate.hover
                            class="group block"
                        >
                            <div class="flex justify-between gap-3 text-sm">
                                <span class="truncate font-medium text-ink-700 group-hover:underline dark:text-zinc-200">{{ $issueBar['name'] }}</span>
                                <span class="font-semibold tabular-nums text-rose-600">{{ $issueBar['count'] }}</span>
                            </div>

                            <div class="mt-1.5 h-2 rounded-full bg-ink-100 dark:bg-zinc-800">
                                <div class="h-2 rounded-full bg-rose-500" style="width: {{ $issueBar['width'] }}%"></div>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</div>
