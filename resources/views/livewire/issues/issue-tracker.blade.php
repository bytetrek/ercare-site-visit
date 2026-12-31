<div class="flex flex-col gap-4">
    <div>
        <flux:heading size="xl" level="1">{{ __('Issues') }}</flux:heading>
        <flux:text class="mt-1 max-w-2xl">
            {{ __('Everything answered "No" at your facilities. Open a row to fix the issue on its report.') }}
        </flux:text>
    </div>

    {{-- Filters --}}
    <div class="grid grid-cols-2 gap-3 rounded-lg border border-ink-200 bg-white p-4 md:grid-cols-4 dark:border-zinc-700 dark:bg-zinc-900">
        <flux:select wire:model.live="status" :label="__('Status')" size="sm" class="data-loading:opacity-50">
            <flux:select.option value="open">{{ __('Open') }}</flux:select.option>
            <flux:select.option value="resolved">{{ __('Resolved') }}</flux:select.option>
            <flux:select.option value="all">{{ __('All') }}</flux:select.option>
        </flux:select>

        <flux:select wire:model.live="facility" :label="__('Facility')" size="sm" class="data-loading:opacity-50">
            <flux:select.option value="">{{ __('All facilities') }}</flux:select.option>
            @foreach ($facilities as $facilityOption)
                <flux:select.option :value="$facilityOption->id" wire:key="facility-{{ $facilityOption->id }}">{{ $facilityOption->name }}</flux:select.option>
            @endforeach
        </flux:select>
    </div>

    {{-- The list dims while a filter is loading, but not on a live refresh. --}}
    <div
        class="flex flex-col gap-4"
        wire:loading.class="opacity-50"
        wire:target="status, facility"
    >
        @if ($issues->isEmpty())
            <div class="flex flex-col items-center gap-2 rounded-lg border border-dashed border-ink-200 bg-white px-6 py-12 text-center dark:border-zinc-700 dark:bg-zinc-900">
                <flux:icon.check-circle class="size-8 text-ink-300" />
                <flux:heading>{{ __('No issues match these filters') }}</flux:heading>
            </div>
        @else
            {{-- One row per issue. The whole row is a link to the report, where the issue is fixed. --}}
            <div class="divide-y divide-ink-100 rounded-lg border border-ink-200 bg-white dark:divide-zinc-800 dark:border-zinc-700 dark:bg-zinc-900">
                @foreach ($issues as $issue)
                    <a
                        wire:key="issue-{{ $issue->id }}"
                        href="{{ route('inspections.show', $issue->inspection_id) }}"
                        wire:navigate.hover
                        class="flex items-start justify-between gap-4 px-4 py-3 hover:bg-ink-50 dark:hover:bg-zinc-800"
                    >
                        <div class="min-w-0">
                            <div class="text-xs font-semibold text-ink-500 dark:text-zinc-400">
                                {{ $issue->location->name }} · {{ $issue->question->section->section_name }}
                            </div>

                            <div class="mt-0.5 text-sm font-medium text-ink-900 dark:text-white">{{ $issue->description }}</div>

                            @if ($issue->status === 'resolved')
                                <div class="mt-1 text-xs text-ink-500 dark:text-zinc-400">
                                    {{ __('Resolved by :name on :date', ['name' => $issue->resolver->name, 'date' => $issue->resolved_at->format('M j, Y')]) }}
                                </div>
                            @elseif (in_array($issue->id, $overdueIds))
                                <div class="mt-1 text-xs font-semibold text-rose-600">
                                    {{ __('Overdue · open :days days', ['days' => $daysOpen[$issue->id]]) }}
                                </div>
                            @elseif ($daysOpen[$issue->id] === 0)
                                <div class="mt-1 text-xs text-ink-500 dark:text-zinc-400">{{ __('open since today') }}</div>
                            @elseif ($daysOpen[$issue->id] === 1)
                                <div class="mt-1 text-xs text-ink-500 dark:text-zinc-400">{{ __('open 1 day') }}</div>
                            @else
                                <div class="mt-1 text-xs text-ink-500 dark:text-zinc-400">
                                    {{ __('open :days days', ['days' => $daysOpen[$issue->id]]) }}
                                </div>
                            @endif
                        </div>

                        @if ($issue->status === 'resolved')
                            <flux:badge size="sm" color="emerald" class="shrink-0">{{ __('Resolved') }}</flux:badge>
                        @else
                            <flux:badge size="sm" color="amber" class="shrink-0">{{ __('Open') }}</flux:badge>
                        @endif
                    </a>
                @endforeach
            </div>

            <flux:pagination :paginator="$issues" />
        @endif
    </div>
</div>
