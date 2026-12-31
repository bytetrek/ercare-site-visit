{{--
    highlightedIds: the reports that just changed. The component sends "reports-changed"
    after a live refresh; the rows light up and go back to normal after 2 seconds.
--}}
<div
    class="flex flex-col gap-4"
    x-data="{
        highlightedIds: [],

        showHighlight(ids) {
            this.highlightedIds = ids;

            setTimeout(() => {
                this.highlightedIds = [];
            }, 2000);
        },
    }"
    x-on:reports-changed="showHighlight($event.detail.ids)"
>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Inspections') }}</flux:heading>
            <flux:text class="mt-1 max-w-2xl">
                {{ __('Submitted reports from your facilities.') }}
            </flux:text>
        </div>

        <flux:button variant="primary" icon="plus" :href="route('inspections.create')" wire:navigate.hover>
            {{ __('New inspection') }}
        </flux:button>
    </div>

    {{-- Filters: stacked on phones, 3 per row on tablets, one row on desktop --}}
    <div class="grid grid-cols-2 gap-3 rounded-lg border border-ink-200 bg-white p-4 md:grid-cols-3 lg:grid-cols-6 dark:border-zinc-700 dark:bg-zinc-900">
        <div class="col-span-2 md:col-span-1">
            <flux:select wire:model.live="facility" :label="__('Facility')" size="sm" class="data-loading:opacity-50">
                <flux:select.option value="">{{ __('All facilities') }}</flux:select.option>
                @foreach ($facilities as $facilityOption)
                    <flux:select.option :value="$facilityOption->id" wire:key="facility-{{ $facilityOption->id }}">{{ $facilityOption->name }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>

        <div class="col-span-2 md:col-span-1">
            <flux:select wire:model.live="status" :label="__('Status')" size="sm" class="data-loading:opacity-50">
                <flux:select.option value="">{{ __('Open and closed') }}</flux:select.option>
                <flux:select.option value="open">{{ __('Open') }}</flux:select.option>
                <flux:select.option value="closed">{{ __('Closed') }}</flux:select.option>
            </flux:select>
        </div>

        <div class="col-span-2 md:col-span-1">
            <flux:select wire:model.live="evaluator" :label="__('Evaluator')" size="sm" class="data-loading:opacity-50">
                <flux:select.option value="">{{ __('Anyone') }}</flux:select.option>
                @foreach ($evaluators as $evaluatorOption)
                    <flux:select.option :value="$evaluatorOption->id" wire:key="evaluator-{{ $evaluatorOption->id }}">{{ $evaluatorOption->name }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>

        {{-- A date box can't shrink to half a phone's width, so each one gets its own row there --}}
        <div class="col-span-2 md:col-span-1">
            <flux:input type="date" wire:model.live="from" :label="__('From')" size="sm" />
        </div>

        <div class="col-span-2 md:col-span-1">
            <flux:input type="date" wire:model.live="to" :label="__('To')" size="sm" />
        </div>

        <div class="col-span-2 flex items-end md:col-span-1">
            <flux:button size="sm" class="w-full" wire:click="clearFilters">{{ __('Clear filters') }}</flux:button>
        </div>
    </div>

    {{-- The list dims while a filter is loading, but not on a live refresh. --}}
    <div
        class="flex flex-col gap-4"
        wire:loading.class="opacity-50"
        wire:target="facility, status, evaluator, from, to, clearFilters"
    >
        @if ($inspections->isEmpty())
            <div class="flex flex-col items-center gap-2 rounded-lg border border-dashed border-ink-200 bg-white px-6 py-12 text-center dark:border-zinc-700 dark:bg-zinc-900">
                <flux:icon.clipboard-document-list class="size-8 text-ink-300" />
                <flux:heading>{{ __('No inspections match these filters') }}</flux:heading>
                <flux:text>{{ __('Submitted reports show up here. Drafts stay on the New inspection page.') }}</flux:text>
            </div>
        @else
            {{-- Desktop: a table. A click anywhere on a row opens the report. --}}
            <div class="hidden rounded-lg border border-ink-200 bg-white px-4 md:block dark:border-zinc-700 dark:bg-zinc-900">
                <flux:table class="[&_td]:py-2.5 [&_th]:py-2">
                    <flux:table.columns>
                        <flux:table.column>{{ __('Visit date') }}</flux:table.column>
                        <flux:table.column>{{ __('Facility') }}</flux:table.column>
                        <flux:table.column>{{ __('Evaluator') }}</flux:table.column>
                        <flux:table.column>{{ __('Status') }}</flux:table.column>
                        <flux:table.column>{{ __('Issues') }}</flux:table.column>
                        {{-- Left out on tablets, so the table fits without scrolling sideways --}}
                        <flux:table.column class="hidden lg:table-cell">{{ __('Submitted') }}</flux:table.column>
                        <flux:table.column></flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @foreach ($inspections as $inspection)
                            <flux:table.row
                                :key="$inspection->id"
                                class="cursor-pointer transition-colors duration-700 hover:bg-ink-50 dark:hover:bg-zinc-800"
                                x-bind:class="{ 'bg-brand-50 dark:bg-brand-900/30': highlightedIds.includes({{ $inspection->id }}) }"
                                x-on:click="Livewire.navigate('{{ route('inspections.show', $inspection) }}')"
                            >
                                <flux:table.cell class="tabular-nums">{{ $inspection->inspection_date->format('M j, Y') }}</flux:table.cell>

                                <flux:table.cell>
                                    {{-- A real link too, so the report can be opened with the keyboard. --}}
                                    <a
                                        href="{{ route('inspections.show', $inspection) }}"
                                        wire:navigate.hover
                                        x-on:click.stop
                                        class="font-semibold text-ink-900 hover:underline dark:text-white"
                                    >{{ $inspection->location->name }}</a>
                                </flux:table.cell>

                                {{-- A long name is cut off with "…" so the table still fits on a tablet --}}
                                <flux:table.cell class="max-w-40 truncate">{{ $inspection->user->name }}</flux:table.cell>

                                <flux:table.cell>
                                    @if ($inspection->status === 'closed')
                                        <flux:badge size="sm" color="emerald">{{ __('Closed') }}</flux:badge>
                                    @else
                                        <flux:badge size="sm" color="amber">{{ __('Open') }}</flux:badge>
                                    @endif
                                </flux:table.cell>

                                <flux:table.cell class="tabular-nums">
                                    @if ($inspection->issues_count === 0)
                                        <span class="text-ink-400">{{ __('None') }}</span>
                                    @else
                                        {{ __(':open open of :total', ['open' => $inspection->open_issues_count, 'total' => $inspection->issues_count]) }}
                                    @endif
                                </flux:table.cell>

                                <flux:table.cell class="hidden tabular-nums text-ink-500 lg:table-cell dark:text-zinc-400">{{ $inspection->submitted_at->format('M j, g:i A') }}</flux:table.cell>

                                <flux:table.cell align="end">
                                    <flux:button
                                        size="sm"
                                        icon:trailing="arrow-right"
                                        :href="route('inspections.show', $inspection)"
                                        wire:navigate.hover
                                        x-on:click.stop
                                    >
                                        {{ __('Open') }}
                                    </flux:button>
                                </flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            </div>

            {{-- Phones: one card per report. --}}
            <div class="flex flex-col gap-3 md:hidden">
                @foreach ($inspections as $inspection)
                    <a
                        wire:key="card-{{ $inspection->id }}"
                        href="{{ route('inspections.show', $inspection) }}"
                        wire:navigate.hover
                        class="rounded-lg border border-ink-200 bg-white p-4 transition-colors duration-700 dark:border-zinc-700 dark:bg-zinc-900"
                        x-bind:class="{ 'bg-brand-50 dark:bg-brand-900/30': highlightedIds.includes({{ $inspection->id }}) }"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="truncate font-semibold text-ink-900 dark:text-white">{{ $inspection->location->name }}</div>
                                <div class="mt-0.5 text-sm text-ink-500 dark:text-zinc-400">
                                    {{ $inspection->inspection_date->format('M j, Y') }} · {{ $inspection->user->name }}
                                </div>
                            </div>

                            @if ($inspection->status === 'closed')
                                <flux:badge size="sm" color="emerald">{{ __('Closed') }}</flux:badge>
                            @else
                                <flux:badge size="sm" color="amber">{{ __('Open') }}</flux:badge>
                            @endif
                        </div>

                        <div class="mt-3 flex items-center justify-between border-t border-ink-100 pt-3 text-sm text-ink-600 dark:border-zinc-800 dark:text-zinc-300">
                            <span>{{ __('Submitted') }} {{ $inspection->submitted_at->format('M j, g:i A') }}</span>

                            @if ($inspection->issues_count === 0)
                                <span>{{ __('No issues') }}</span>
                            @else
                                <span>{{ __(':open open of :total issues', ['open' => $inspection->open_issues_count, 'total' => $inspection->issues_count]) }}</span>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>

            <flux:pagination :paginator="$inspections" />
        @endif
    </div>
</div>
