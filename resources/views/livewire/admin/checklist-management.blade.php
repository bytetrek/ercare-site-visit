<div class="flex flex-col gap-4">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Inspection checklist') }}</flux:heading>
            <flux:text class="mt-1 max-w-3xl">
                {{ __('Changes apply to new inspections. Submitted reports keep the wording they were answered with.') }}
            </flux:text>
        </div>

        <flux:text size="sm">
            <strong class="font-semibold tabular-nums text-ink-900 dark:text-white">{{ $totalQuestions }}</strong>
            {{ __('questions answered on each new inspection') }}
        </flux:text>
    </div>

    @if ($sections->isEmpty())
        <div class="flex flex-col items-center gap-2 rounded-lg border border-dashed border-ink-200 bg-white px-6 py-12 text-center dark:border-zinc-700 dark:bg-zinc-900">
            <flux:icon.clipboard-document-check class="size-8 text-ink-300" />
            <flux:heading>{{ __('No checklist yet') }}</flux:heading>
            <flux:text>{{ __('Run the TemplateSeeder to load the checklist.') }}</flux:text>
        </div>
    @else
        {{--
            Alpine keeps the UI-only state, so none of this needs the server:
            section     = the section on screen
            rewording   = id of the question being reworded
            addingSubTo = id of the question that has its "add sub-item" form open
        --}}
        <div
            class="grid gap-4 lg:grid-cols-[14rem_minmax(0,1fr)]"
            x-data="{
                section: {{ $sections->first()->id }},
                rewording: null,
                rewordText: '',
                addingSubTo: null,
                subText: '',
                showRetired: false,
            }"
        >
            {{-- Section list: a scroll row on phones, a column on desktop --}}
            <nav class="flex gap-2 overflow-x-auto pb-1 lg:flex-col lg:self-start lg:overflow-visible lg:pb-0" aria-label="{{ __('Sections') }}">
                @foreach ($sections as $section)
                    <button
                        type="button"
                        wire:key="section-button-{{ $section->id }}"
                        @click="section = {{ $section->id }}; rewording = null; addingSubTo = null; showRetired = false"
                        class="flex shrink-0 items-center gap-2 rounded-lg border px-3 py-2 text-left text-sm lg:w-full"
                        :class="section === {{ $section->id }}
                            ? 'border-brand-300 bg-brand-50 text-brand-900 dark:border-brand-700 dark:bg-brand-900/30 dark:text-brand-100'
                            : 'border-ink-200 bg-white text-ink-700 hover:border-ink-300 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:border-zinc-600'"
                    >
                        <span class="grid size-5 shrink-0 place-items-center rounded-full bg-ink-100 text-[11px] font-bold text-ink-500 dark:bg-zinc-700 dark:text-zinc-300">{{ $loop->iteration }}</span>
                        <span class="flex-1 whitespace-nowrap font-semibold">{{ $section->section_name }}</span>
                        <span class="text-xs tabular-nums text-ink-400">{{ $questionCounts[$section->id] }}</span>
                    </button>
                @endforeach
            </nav>

            <div class="min-w-0">
                @foreach ($sections as $section)
                    @php
                        $activeItems = $section->items->where('is_active', true);
                    @endphp

                    <div wire:key="section-{{ $section->id }}" x-show="section === {{ $section->id }}" x-cloak class="flex flex-col gap-4">
                        <section class="overflow-hidden rounded-lg border border-ink-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 border-b border-ink-100 px-4 py-3 dark:border-zinc-700">
                                <flux:heading size="lg" level="2">{{ $section->section_name }}</flux:heading>
                                <flux:text size="sm">{{ $questionCounts[$section->id] }} {{ __('questions') }}</flux:text>
                            </div>

                            {{-- The list dims while any change is being saved --}}
                            <ul class="divide-y divide-ink-100 transition-opacity dark:divide-zinc-800" wire:loading.class="pointer-events-none opacity-50">
                                @foreach ($activeItems as $item)
                                    @php
                                        $itemNumber = $loop->iteration;
                                        $activeSubItems = $item->children->where('is_active', true);
                                        $isGroup = $activeSubItems->isNotEmpty();
                                    @endphp

                                    <li wire:key="item-{{ $item->id }}">
                                        {{-- The question --}}
                                        <div class="flex flex-col gap-2 px-4 py-2 sm:flex-row sm:items-center sm:gap-3">
                                            <div class="flex min-w-0 flex-1 items-start gap-3">
                                                <span class="w-7 shrink-0 text-xs leading-6 tabular-nums text-ink-400">{{ $itemNumber }}</span>

                                                <div
                                                    x-show="rewording !== {{ $item->id }}"
                                                    @class([
                                                        'min-w-0 flex-1 text-sm leading-6',
                                                        'font-semibold text-ink-900 dark:text-white' => $isGroup,
                                                        'text-ink-800 dark:text-zinc-200' => ! $isGroup,
                                                    ])
                                                >
                                                    {{ $item->measure_text }}

                                                    @if ($isGroup)
                                                        <span class="ml-1 text-xs font-medium text-ink-400">({{ $activeSubItems->count() }} {{ __('sub-items') }})</span>
                                                    @endif
                                                </div>

                                                <form
                                                    x-show="rewording === {{ $item->id }}"
                                                    x-cloak
                                                    @submit.prevent="$wire.rewordQuestion({{ $item->id }}, rewordText); rewording = null"
                                                    class="flex min-w-0 flex-1 flex-col gap-2 sm:flex-row"
                                                >
                                                    <flux:input size="sm" x-model="rewordText" x-ref="reword{{ $item->id }}" @keydown.escape="rewording = null" required maxlength="255" :aria-label="__('New wording')" />

                                                    <div class="flex gap-2">
                                                        <flux:button type="submit" size="sm" variant="primary">{{ __('Save') }}</flux:button>
                                                        <flux:button type="button" size="sm" @click="rewording = null">{{ __('Cancel') }}</flux:button>
                                                    </div>
                                                </form>
                                            </div>

                                            <div x-show="rewording !== {{ $item->id }}" class="flex flex-wrap items-center gap-1 pl-10 sm:pl-0">
                                                @if (! $isGroup)
                                                    @if ($item->creates_issue)
                                                        <flux:badge as="button" size="sm" color="rose" wire:click="toggleCreatesIssue({{ $item->id }})" title="{{ __('Click to make this info only') }}">{{ __('Creates issue') }}</flux:badge>
                                                    @else
                                                        <flux:badge as="button" size="sm" color="sky" wire:click="toggleCreatesIssue({{ $item->id }})" title="{{ __('Click so a No answer creates an issue') }}">{{ __('Info only') }}</flux:badge>
                                                    @endif
                                                @endif

                                                <flux:button size="xs" variant="ghost" icon="chevron-up" wire:click="moveQuestion({{ $item->id }}, 'up')" :disabled="$loop->first" title="{{ __('Move up') }}" :aria-label="__('Move up')" />
                                                <flux:button size="xs" variant="ghost" icon="chevron-down" wire:click="moveQuestion({{ $item->id }}, 'down')" :disabled="$loop->last" title="{{ __('Move down') }}" :aria-label="__('Move down')" />
                                                <flux:button size="xs" variant="ghost" icon="pencil-square" @click="rewording = {{ $item->id }}; rewordText = {{ Js::from($item->measure_text) }}; addingSubTo = null; $nextTick(() => $refs.reword{{ $item->id }}.focus())" title="{{ __('Reword') }}" :aria-label="__('Reword')" />
                                                <flux:button size="xs" variant="ghost" icon="plus" @click="addingSubTo = {{ $item->id }}; subText = ''; rewording = null" title="{{ __('Add sub-item') }}" :aria-label="__('Add sub-item')" />
                                                <flux:button size="xs" variant="ghost" icon="archive-box" wire:click="retireQuestion({{ $item->id }})" title="{{ __('Retire') }}" :aria-label="__('Retire')" />
                                            </div>
                                        </div>

                                        {{-- Its sub-items --}}
                                        @foreach ($activeSubItems as $subItem)
                                            <div wire:key="item-{{ $subItem->id }}" class="flex flex-col gap-2 border-t border-ink-100 bg-ink-50/50 px-4 py-2 sm:flex-row sm:items-center sm:gap-3 sm:pl-12 dark:border-zinc-800 dark:bg-zinc-800/40">
                                                <div class="flex min-w-0 flex-1 items-start gap-3">
                                                    <span class="w-7 shrink-0 text-xs leading-6 tabular-nums text-ink-400">{{ $itemNumber }}.{{ $loop->iteration }}</span>

                                                    <div x-show="rewording !== {{ $subItem->id }}" class="min-w-0 flex-1 text-sm leading-6 text-ink-800 dark:text-zinc-200">
                                                        {{ $subItem->measure_text }}
                                                    </div>

                                                    <form
                                                        x-show="rewording === {{ $subItem->id }}"
                                                        x-cloak
                                                        @submit.prevent="$wire.rewordQuestion({{ $subItem->id }}, rewordText); rewording = null"
                                                        class="flex min-w-0 flex-1 flex-col gap-2 sm:flex-row"
                                                    >
                                                        <flux:input size="sm" x-model="rewordText" x-ref="reword{{ $subItem->id }}" @keydown.escape="rewording = null" required maxlength="255" :aria-label="__('New wording')" />

                                                        <div class="flex gap-2">
                                                            <flux:button type="submit" size="sm" variant="primary">{{ __('Save') }}</flux:button>
                                                            <flux:button type="button" size="sm" @click="rewording = null">{{ __('Cancel') }}</flux:button>
                                                        </div>
                                                    </form>
                                                </div>

                                                <div x-show="rewording !== {{ $subItem->id }}" class="flex flex-wrap items-center gap-1 pl-10 sm:pl-0">
                                                    @if ($subItem->creates_issue)
                                                        <flux:badge as="button" size="sm" color="rose" wire:click="toggleCreatesIssue({{ $subItem->id }})" title="{{ __('Click to make this info only') }}">{{ __('Creates issue') }}</flux:badge>
                                                    @else
                                                        <flux:badge as="button" size="sm" color="sky" wire:click="toggleCreatesIssue({{ $subItem->id }})" title="{{ __('Click so a No answer creates an issue') }}">{{ __('Info only') }}</flux:badge>
                                                    @endif

                                                    <flux:button size="xs" variant="ghost" icon="chevron-up" wire:click="moveQuestion({{ $subItem->id }}, 'up')" :disabled="$loop->first" title="{{ __('Move up') }}" :aria-label="__('Move up')" />
                                                    <flux:button size="xs" variant="ghost" icon="chevron-down" wire:click="moveQuestion({{ $subItem->id }}, 'down')" :disabled="$loop->last" title="{{ __('Move down') }}" :aria-label="__('Move down')" />
                                                    <flux:button size="xs" variant="ghost" icon="pencil-square" @click="rewording = {{ $subItem->id }}; rewordText = {{ Js::from($subItem->measure_text) }}; addingSubTo = null; $nextTick(() => $refs.reword{{ $subItem->id }}.focus())" title="{{ __('Reword') }}" :aria-label="__('Reword')" />
                                                    <flux:button size="xs" variant="ghost" icon="archive-box" wire:click="retireQuestion({{ $subItem->id }})" title="{{ __('Retire') }}" :aria-label="__('Retire')" />
                                                </div>
                                            </div>
                                        @endforeach

                                        {{-- "Add sub-item" form, opened by the plus button --}}
                                        <form
                                            x-show="addingSubTo === {{ $item->id }}"
                                            x-cloak
                                            @submit.prevent="$wire.addSubItem({{ $item->id }}, subText); addingSubTo = null"
                                            class="flex flex-col gap-2 border-t border-dashed border-ink-200 bg-brand-50/50 px-4 py-2 sm:flex-row sm:items-center sm:pl-12 dark:border-zinc-700 dark:bg-brand-900/20"
                                        >
                                            <flux:input size="sm" x-model="subText" required maxlength="255" :placeholder="__('New sub-item under :question', ['question' => $item->measure_text])" :aria-label="__('New sub-item')" />

                                            <div class="flex gap-2">
                                                <flux:button type="submit" size="sm" variant="primary" class="whitespace-nowrap">{{ __('Add sub-item') }}</flux:button>
                                                <flux:button type="button" size="sm" @click="addingSubTo = null">{{ __('Cancel') }}</flux:button>
                                            </div>
                                        </form>
                                    </li>
                                @endforeach
                            </ul>

                            <form
                                x-data="{ newText: '' }"
                                @submit.prevent="$wire.addQuestion({{ $section->id }}, newText); newText = ''"
                                class="flex flex-col gap-2 border-t border-ink-100 bg-ink-50/60 px-4 py-3 sm:flex-row sm:items-center dark:border-zinc-700 dark:bg-zinc-800/40"
                            >
                                <flux:input x-model="newText" required maxlength="255" :placeholder="__('Add a question to :section', ['section' => $section->section_name])" :aria-label="__('New question')" />

                                <flux:button type="submit" variant="primary" color="zinc" icon="plus" class="shrink-0">
                                    {{ __('Add question') }}
                                </flux:button>
                            </form>
                        </section>

                        {{-- Retired questions of this section, collapsed until opened --}}
                        @if ($retiredCounts[$section->id] > 0)
                            <section class="rounded-lg border border-ink-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                                <button type="button" @click="showRetired = ! showRetired" class="flex w-full items-center gap-3 px-4 py-3 text-left">
                                    <flux:icon.archive-box variant="mini" class="text-ink-400" />
                                    <span class="flex-1 text-sm font-semibold text-ink-900 dark:text-white">
                                        {{ __('Retired questions') }} ({{ $retiredCounts[$section->id] }})
                                    </span>
                                    <span class="text-ink-400 transition" :class="showRetired ? 'rotate-90' : ''">
                                        <flux:icon.chevron-right variant="mini" />
                                    </span>
                                </button>

                                <ul x-show="showRetired" x-cloak class="divide-y divide-ink-100 border-t border-ink-100 dark:divide-zinc-800 dark:border-zinc-700">
                                    @foreach ($section->items as $item)
                                        @if (! $item->is_active)
                                            <li wire:key="retired-{{ $item->id }}" class="flex items-center gap-3 px-4 py-2">
                                                <span class="min-w-0 flex-1 text-sm text-ink-500 line-through dark:text-zinc-400">
                                                    {{ $item->measure_text }}
                                                    @if ($item->children->isNotEmpty())
                                                        ({{ __('with :count sub-items', ['count' => $item->children->count()]) }})
                                                    @endif
                                                </span>
                                                <flux:button size="xs" wire:click="restoreQuestion({{ $item->id }})">{{ __('Restore') }}</flux:button>
                                            </li>
                                        @else
                                            @foreach ($item->children as $subItem)
                                                @if (! $subItem->is_active)
                                                    <li wire:key="retired-{{ $subItem->id }}" class="flex items-center gap-3 px-4 py-2">
                                                        <span class="min-w-0 flex-1 text-sm text-ink-500 line-through dark:text-zinc-400">
                                                            {{ $item->measure_text }}: {{ $subItem->measure_text }}
                                                        </span>
                                                        <flux:button size="xs" wire:click="restoreQuestion({{ $subItem->id }})">{{ __('Restore') }}</flux:button>
                                                    </li>
                                                @endif
                                            @endforeach
                                        @endif
                                    @endforeach
                                </ul>
                            </section>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
