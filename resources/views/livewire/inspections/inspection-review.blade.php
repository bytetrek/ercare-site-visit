<div class="mx-auto flex max-w-5xl flex-col gap-4">
    {{-- Header: facility, status and the answer counts --}}
    <section class="rounded-lg border border-ink-200 bg-white p-4 sm:p-6 dark:border-zinc-700 dark:bg-zinc-900">
        <div class="flex flex-wrap items-center gap-2">
            <flux:heading size="xl" level="1">{{ $inspection->location->name }}</flux:heading>

            @if ($inspection->status === 'closed')
                <flux:badge size="sm" color="emerald">{{ __('Closed') }}</flux:badge>
            @else
                <flux:badge size="sm" color="amber">{{ __('Open') }}</flux:badge>
            @endif
        </div>

        <dl class="mt-3 flex flex-wrap gap-x-6 gap-y-1 text-sm">
            <div class="flex gap-1.5">
                <dt class="text-ink-500 dark:text-zinc-400">{{ __('Visit date') }}</dt>
                <dd class="font-semibold text-ink-800 dark:text-zinc-100">{{ $inspection->inspection_date->format('M j, Y') }}</dd>
            </div>
            <div class="flex gap-1.5">
                <dt class="text-ink-500 dark:text-zinc-400">{{ __('Evaluator') }}</dt>
                <dd class="font-semibold text-ink-800 dark:text-zinc-100">{{ $inspection->user->name }}</dd>
            </div>
            <div class="flex gap-1.5">
                <dt class="text-ink-500 dark:text-zinc-400">{{ __('Submitted') }}</dt>
                <dd class="font-semibold text-ink-800 dark:text-zinc-100">{{ $inspection->submitted_at->format('M j, Y g:i A') }}</dd>
            </div>
        </dl>

        <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="rounded-lg bg-emerald-50 p-3 dark:bg-emerald-900/20">
                <div class="text-xl font-bold tabular-nums text-emerald-700 dark:text-emerald-300">{{ $counts['yes'] }}</div>
                <div class="text-xs font-semibold text-emerald-800 dark:text-emerald-200">{{ __('Yes') }}</div>
            </div>
            <div class="rounded-lg bg-rose-50 p-3 dark:bg-rose-900/20">
                <div class="text-xl font-bold tabular-nums text-rose-700 dark:text-rose-300">{{ $counts['no'] }}</div>
                <div class="text-xs font-semibold text-rose-800 dark:text-rose-200">{{ __('No') }}</div>
            </div>
            <div class="rounded-lg bg-ink-100 p-3 dark:bg-zinc-800">
                <div class="text-xl font-bold tabular-nums text-ink-700 dark:text-zinc-200">{{ $counts['na'] }}</div>
                <div class="text-xs font-semibold text-ink-600 dark:text-zinc-300">{{ __('N/A') }}</div>
            </div>
            <div class="rounded-lg bg-amber-50 p-3 dark:bg-amber-900/20">
                <div class="text-xl font-bold tabular-nums text-amber-700 dark:text-amber-300">{{ $openIssueCount }} / {{ $inspection->issues->count() }}</div>
                <div class="text-xs font-semibold text-amber-800 dark:text-amber-200">{{ __('Open issues') }}</div>
            </div>
        </div>

        @if ($inspection->status === 'open')
            <p class="mt-4 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:bg-amber-900/20 dark:text-amber-100">
                {{ __('This report closes automatically once all its issues are resolved.') }}
            </p>
        @endif
    </section>

    {{-- The issues of this visit. Users who can inspect the facility can resolve and reopen them. --}}
    @if ($inspection->issues->isNotEmpty())
        <section class="overflow-hidden rounded-lg border border-ink-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
            <div class="border-b border-ink-100 px-4 py-3 dark:border-zinc-700">
                <flux:heading size="lg" level="2">{{ __('Issues') }}</flux:heading>
            </div>

            <ul class="divide-y divide-ink-100 dark:divide-zinc-800">
                @foreach ($inspection->issues as $issue)
                    <li wire:key="issue-{{ $issue->id }}" class="px-4 py-3">
                        <div class="flex items-start gap-3">
                            <div class="min-w-0 flex-1 text-sm leading-5">
                                <div class="font-semibold text-ink-900 dark:text-white">{{ $issue->description }}</div>

                                @if ($issue->question->explanation !== null)
                                    <p class="mt-1 whitespace-pre-line italic text-ink-600 dark:text-zinc-400">{{ $issue->question->explanation }}</p>
                                @endif

                                @if ($issue->status === 'resolved')
                                    <p class="mt-1 text-xs font-semibold text-emerald-700 dark:text-emerald-300">
                                        {{ __('Resolved by :name on :date', ['name' => $issue->resolver->name, 'date' => $issue->resolved_at->format('M j, Y')]) }}
                                    </p>
                                    <p class="mt-1 whitespace-pre-line text-ink-700 dark:text-zinc-300">{{ $issue->resolution_notes }}</p>
                                @endif
                            </div>

                            @if ($issue->status === 'resolved')
                                <flux:badge size="sm" color="emerald">{{ __('Resolved') }}</flux:badge>
                            @else
                                <flux:badge size="sm" color="rose">{{ __('Open') }}</flux:badge>
                            @endif
                        </div>

                        @if ($canInspect)
                            @if ($issue->status === 'resolved')
                                <div class="mt-2">
                                    <flux:button
                                        size="sm"
                                        wire:click="reopenIssue({{ $issue->id }})"
                                        wire:confirm="{{ __('Reopen this issue? Its notes will be cleared.') }}"
                                    >
                                        {{ __('Reopen') }}
                                    </flux:button>
                                </div>
                            @else
                                <div class="mt-3 flex flex-col gap-2 rounded-lg bg-ink-50 p-3 dark:bg-zinc-800/60">
                                    <flux:textarea
                                        wire:model="issueNotes.{{ $issue->id }}"
                                        rows="2"
                                        maxlength="2000"
                                        :placeholder="__('Resolution notes')"
                                        :aria-label="__('Resolution notes for :issue', ['issue' => $issue->description])"
                                    />
                                    <flux:error name="issueNotes.{{ $issue->id }}" />

                                    <div>
                                        <flux:button
                                            size="sm"
                                            variant="primary"
                                            color="emerald"
                                            icon="check"
                                            wire:click="resolveIssue({{ $issue->id }})"
                                        >
                                            {{ __('Mark resolved') }}
                                        </flux:button>
                                    </div>
                                </div>
                            @endif
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- The answers, section by section --}}
    @foreach ($sections as $section)
        <section wire:key="section-{{ $section['id'] }}" class="overflow-hidden rounded-lg border border-ink-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
            <div class="flex items-center gap-3 border-b border-ink-100 px-4 py-3 dark:border-zinc-700">
                <flux:heading size="lg" level="2" class="flex-1">{{ $section['name'] }}</flux:heading>

                @if ($section['issueCount'] > 0)
                    <flux:badge size="sm" color="rose">{{ trans_choice(':count issue|:count issues', $section['issueCount']) }}</flux:badge>
                @endif
            </div>

            <div class="divide-y divide-ink-100 dark:divide-zinc-800">
                @foreach ($section['rows'] as $row)
                    @if ($row['isGroup'])
                        <div wire:key="question-{{ $row['id'] }}" class="flex gap-3 bg-ink-50/70 px-4 pb-2 pt-3 dark:bg-zinc-800/40">
                            <span class="w-8 shrink-0 text-xs leading-5 tabular-nums text-ink-400">{{ $row['number'] }}</span>
                            <span class="text-sm font-semibold text-ink-900 dark:text-white">{{ $row['text'] }}</span>
                        </div>
                    @else
                        <div
                            wire:key="question-{{ $row['id'] }}"
                            @class([
                                'flex items-start gap-3 px-4 py-2.5',
                                'sm:pl-12' => $row['isSub'],
                                'bg-rose-50/70 dark:bg-rose-900/20' => $row['createdIssue'],
                            ])
                        >
                            <span class="w-8 shrink-0 text-xs leading-5 tabular-nums text-ink-400">{{ $row['number'] }}</span>

                            <div class="min-w-0 flex-1 text-sm leading-5">
                                <span class="text-ink-800 dark:text-zinc-200">{{ $row['text'] }}</span>

                                @if ($row['createdIssue'])
                                    <span class="ml-1 text-xs font-semibold text-rose-700 dark:text-rose-300">{{ __('Issue created') }}</span>
                                @endif

                                @if ($row['explanation'] !== null)
                                    <p class="mt-1 whitespace-pre-line italic text-ink-600 dark:text-zinc-400">{{ $row['explanation'] }}</p>
                                @endif
                            </div>

                            @if ($row['createdIssue'])
                                <flux:badge size="sm" color="rose" variant="solid">{{ __('No') }}</flux:badge>
                            @else
                                <flux:badge size="sm" :color="$answerColors[$row['answer']]">{{ $answerLabels[$row['answer']] }}</flux:badge>
                            @endif
                        </div>
                    @endif
                @endforeach
            </div>
        </section>
    @endforeach

    <section class="rounded-lg border border-ink-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
        <flux:heading level="2">{{ __('Additional notes') }}</flux:heading>

        @if ($inspection->additional_notes === null)
            <flux:text class="mt-2">{{ __('No additional notes.') }}</flux:text>
        @else
            <p class="mt-2 whitespace-pre-line text-sm text-ink-700 dark:text-zinc-300">{{ $inspection->additional_notes }}</p>
        @endif
    </section>
</div>
