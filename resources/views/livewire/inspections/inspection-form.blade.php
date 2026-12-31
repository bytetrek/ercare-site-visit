<div>
    {{--
        Answers stay in the browser (plain wire:model) and are sent in one request by
        Save draft, the auto-save and Submit. Alpine keeps only the UI state:
        current  = the section on screen (0, 1, 2… or 'review')
        openNote = id of the question whose note was opened with the pencil button
        changed  = something was answered or typed since the last save
        changedDuringSave = something was answered or typed after a save was sent,
                            so that save does not include it
    --}}
    <div
        class="mx-auto flex max-w-6xl flex-col gap-4"
        data-start-section="{{ $firstUnfinishedSection }}"
        data-report-url="{{ route('inspections.show', $inspection) }}"
        x-data="{
            current: 0,
            openNote: null,
            changed: false,
            changedDuringSave: false,
            timer: null,

            init() {
                // The section to open first is read once, when the page loads.
                // It is not written inside x-data: a changed x-data would restart
                // Alpine after a save and jump to another section.
                const startSection = this.$el.dataset.startSection;

                if (startSection === 'review') {
                    this.current = 'review';
                } else {
                    this.current = Number(startSection);
                }

                this.timer = setInterval(() => this.autoSave(), 20000);
            },

            destroy() {
                clearInterval(this.timer);
            },

            autoSave() {
                if (this.changed && navigator.onLine) {
                    this.saveStarted();
                    this.$wire.saveDraft(true);
                }
            },

            answerChanged() {
                this.changed = true;
                this.changedDuringSave = true;
            },

            // Called when a save is sent to the server.
            saveStarted() {
                this.changedDuringSave = false;
            },

            // Called when the server confirms the save ('draft-saved').
            // If the save fails, this never runs and the warning stays on.
            draftSaved() {
                if (this.changedDuringSave) {
                    return;
                }

                this.changed = false;
            },

            show(position) {
                this.current = position;
                window.scrollTo({ top: 0 });
            },

            noteIsOpen(questionId, openingAnswer) {
                if (this.openNote === questionId) {
                    return true;
                }

                if (this.$wire.answers[questionId].explanation !== '') {
                    return true;
                }

                return this.$wire.answers[questionId].answer === openingAnswer;
            },

            jumpToNextUnanswered() {
                // The first question on the page with no answer ticked.
                const question = document.querySelector('[data-question]:not(:has(input:checked))');

                if (question === null) {
                    this.show('review');

                    return;
                }

                this.current = Number(question.dataset.section);
                this.$nextTick(() => question.scrollIntoView({ block: 'center' }));
            },

            // Counted here in the browser, so the progress bar moves on every tap.
            answeredCount() {
                let count = 0;

                for (const questionId in this.$wire.answers) {
                    if (this.$wire.answers[questionId].answer) {
                        count = count + 1;
                    }
                }

                return count;
            },

            // The answered questions of one section, for its count in the section list.
            sectionAnsweredCount(position) {
                const questions = document.querySelectorAll('[data-question][data-section=\'' + position + '\']');
                let count = 0;

                for (const question of questions) {
                    if (this.$wire.answers[question.dataset.questionId].answer) {
                        count = count + 1;
                    }
                }

                return count;
            },

            progressWidth() {
                const total = {{ $totalQuestions }};

                if (total === 0) {
                    return 'width: 0%';
                }

                return 'width: ' + Math.round(this.answeredCount() / total * 100) + '%';
            },

            scrollUpIfNearBottom(event) {
                const question = event.target.closest('[data-question]');
                const top = question.getBoundingClientRect().top;

                // Only a question in the bottom quarter of the screen scrolls.
                if (top < window.innerHeight * 0.75) {
                    return;
                }

                // Bring the question to the top of the screen: the ones above it are done.
                // Its scroll-mt-16 class keeps it clear of the sticky progress bar.
                this.$nextTick(() => question.scrollIntoView({ behavior: 'smooth', block: 'start' }));
            },

            warnBeforeClosing(event) {
                if (this.changed) {
                    event.preventDefault();
                }
            },

            warnBeforeNavigating(event) {
                // After a submit the server sends the browser to the report.
                // The answers are saved by then, so there is nothing to warn about.
                if (event.detail.url.href === this.$el.dataset.reportUrl) {
                    return;
                }

                if (this.changed && ! confirm('You have unsaved answers. Leave without saving?')) {
                    event.preventDefault();
                }
            },
        }"
        x-on:input="answerChanged()"
        x-on:draft-saved.window="draftSaved()"
        x-on:beforeunload.window="warnBeforeClosing($event)"
        x-on:livewire:navigate.document="warnBeforeNavigating($event)"
    >
        <div wire:offline class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-900/20 dark:text-amber-100">
            {{ __("You're offline. Keep answering: nothing is lost while this page stays open. Saving is off until you're back online.") }}
        </div>

        {{-- Header: facility and date. It scrolls away with the page. --}}
        <section class="rounded-lg border border-ink-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="flex flex-wrap items-center gap-2">
                <flux:heading size="xl" level="1">{{ $inspection->location->name }}</flux:heading>
                <flux:badge size="sm" color="amber">{{ __('Draft') }}</flux:badge>
            </div>
            <flux:text class="mt-1">
                {{ $inspection->inspection_date->format('M j, Y') }} · {{ __('Evaluator') }}: {{ $inspection->user->name }}
            </flux:text>
        </section>

        {{-- Progress: a slim bar that stays at the top of the screen while scrolling --}}
        <section class="sticky top-0 z-10 flex flex-wrap items-center gap-x-4 gap-y-1.5 rounded-lg border border-ink-200 bg-white px-4 py-2 text-xs shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <span class="font-semibold tabular-nums text-ink-600 dark:text-zinc-300">
                <span x-text="answeredCount()">{{ $answeredCount }}</span>
                {{ __('of :total answered', ['total' => $totalQuestions]) }}
            </span>

            {{-- On phones the bar sits on its own line, under the count and the link --}}
            <div class="order-last h-2 w-full rounded-full bg-ink-100 sm:order-none sm:w-auto sm:flex-1 dark:bg-zinc-700">
                <div class="h-2 rounded-full bg-brand-500 transition-all" x-bind:style="progressWidth()"></div>
            </div>

            <button type="button" @click="jumpToNextUnanswered()" class="ml-auto py-2 font-semibold text-brand-700 underline underline-offset-2 dark:text-brand-300">
                {{ __('Jump to next unanswered') }}
            </button>
        </section>

        <div class="grid gap-4 lg:grid-cols-[15rem_minmax(0,1fr)]">
            {{-- Section list: a scroll row on phones, a column on desktop --}}
            <nav class="flex gap-2 overflow-x-auto pb-1 lg:flex-col lg:self-start lg:overflow-visible lg:pb-0" aria-label="{{ __('Sections') }}">
                @foreach ($sections as $section)
                    <button
                        type="button"
                        wire:key="section-button-{{ $section['id'] }}"
                        @click="show({{ $loop->index }})"
                        class="flex shrink-0 items-center gap-2 rounded-lg border px-3 py-2 text-left text-sm lg:w-full"
                        :class="current === {{ $loop->index }}
                            ? 'border-brand-300 bg-brand-50 text-brand-900 dark:border-brand-700 dark:bg-brand-900/30 dark:text-brand-100'
                            : 'border-ink-200 bg-white text-ink-700 hover:border-ink-300 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:border-zinc-600'"
                    >
                        {{-- The number is filled in once every question of the section is answered --}}
                        <span @class([
                            'grid size-5 shrink-0 place-items-center rounded-full text-[11px] font-bold',
                            'bg-brand-600 text-white' => $section['answeredCount'] === $section['questionCount'],
                            'bg-ink-100 text-ink-500 dark:bg-zinc-700 dark:text-zinc-300' => $section['answeredCount'] < $section['questionCount'],
                        ])>{{ $loop->iteration }}</span>

                        <span class="flex-1 whitespace-nowrap font-semibold">{{ $section['name'] }}</span>

                        @if ($section['issueCount'] > 0)
                            <span title="{{ __('No answers that will create an issue') }}" class="rounded-full bg-rose-100 px-1.5 text-[11px] font-bold tabular-nums text-rose-700 dark:bg-rose-900/40 dark:text-rose-200">{{ $section['issueCount'] }}</span>
                        @endif

                        <span class="text-[11px] tabular-nums text-ink-400"><span x-text="sectionAnsweredCount({{ $loop->index }})">{{ $section['answeredCount'] }}</span>/{{ $section['questionCount'] }}</span>
                    </button>
                @endforeach

                {{-- Opening the review saves first, so its counts are up to date --}}
                <button
                    type="button"
                    wire:click="saveDraft(true)"
                    @click="show('review'); saveStarted()"
                    class="flex shrink-0 items-center gap-2 rounded-lg border px-3 py-2 text-left text-sm font-semibold lg:w-full"
                    :class="current === 'review'
                        ? 'border-ink-900 bg-ink-900 text-white dark:border-white dark:bg-white dark:text-ink-900'
                        : 'border-ink-200 bg-white text-ink-700 hover:border-ink-300 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:border-zinc-600'"
                >
                    <flux:icon.paper-airplane variant="mini" class="size-4" />
                    <span class="whitespace-nowrap">{{ __('Review & submit') }}</span>
                </button>
            </nav>

            <div class="min-w-0">
                {{-- One card per section; only the current one is shown --}}
                @foreach ($sections as $section)
                    <section
                        wire:key="section-{{ $section['id'] }}"
                        x-show="current === {{ $loop->index }}"
                        x-cloak
                        class="overflow-hidden rounded-lg border border-ink-200 bg-white dark:border-zinc-700 dark:bg-zinc-900"
                    >
                        <div class="flex flex-wrap items-center gap-3 border-b border-ink-100 px-4 py-3 dark:border-zinc-700">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-ink-400">
                                    {{ __('Section :number of :total', ['number' => $loop->iteration, 'total' => count($sections)]) }}
                                </p>
                                <flux:heading size="lg" level="2">{{ $section['name'] }}</flux:heading>
                            </div>

                            <flux:button size="sm" variant="outline" icon="check-circle" class="ml-auto border-emerald-600! bg-transparent! text-emerald-700! shadow-none! hover:bg-emerald-600! hover:text-white! dark:border-emerald-500! dark:text-emerald-400! dark:hover:bg-emerald-600! dark:hover:text-white!" wire:click="markUnanswered({{ $section['id'] }})" @click="saveStarted()" wire:offline.attr="disabled">
                                @if ($section['defaultAnswer'] === 'no')
                                    {{ __('Mark unanswered as No') }}
                                @else
                                    {{ __('Mark unanswered as Yes') }}
                                @endif
                            </flux:button>
                        </div>

                        @if ($section['defaultAnswer'] === 'no')
                            <p class="border-b border-ink-100 bg-sky-50 px-4 py-2.5 text-xs text-sky-900 dark:border-zinc-700 dark:bg-sky-900/20 dark:text-sky-100">
                                {{ __("Answers in this section are for follow-up and don't create issues. If you answer Yes, add the details.") }}
                            </p>
                        @endif

                        <div class="divide-y divide-ink-100 dark:divide-zinc-800">
                            @foreach ($section['rows'] as $row)
                                @if ($row['isGroup'])
                                    {{-- A group heading: its sub-questions follow --}}
                                    <div wire:key="question-{{ $row['id'] }}" class="flex gap-3 bg-ink-50/70 px-4 pb-2 pt-3 dark:bg-zinc-800/40">
                                        <span class="w-8 shrink-0 text-xs leading-5 tabular-nums text-ink-400">{{ $row['number'] }}</span>
                                        <span class="text-sm font-semibold text-ink-900 dark:text-white">{{ $row['text'] }}</span>
                                    </div>
                                @else
                                    {{-- A "No" on a question that creates an issue tints the whole row --}}
                                    <div
                                        wire:key="question-{{ $row['id'] }}"
                                        data-question
                                        data-question-id="{{ $row['id'] }}"
                                        data-section="{{ $loop->parent->index }}"
                                        @class([
                                            'scroll-mt-16 px-4 py-3',
                                            'has-[input[value=no]:checked]:bg-rose-50/70 dark:has-[input[value=no]:checked]:bg-rose-900/20' => $row['createsIssue'],
                                        ])
                                    >
                                        <div @class(['flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-4', 'sm:pl-8' => $row['isSub']])>
                                            <div class="flex min-w-0 flex-1 gap-3">
                                                <span class="w-8 shrink-0 text-xs leading-5 tabular-nums text-ink-400">{{ $row['number'] }}</span>
                                                <span class="text-sm leading-5 text-ink-800 dark:text-zinc-200">
                                                    {{ $row['text'] }}

                                                    @if (! $row['createsIssue'] && $section['defaultAnswer'] === 'yes')
                                                        <flux:badge size="sm" color="sky" class="ml-1">{{ __('Info only') }}</flux:badge>
                                                    @endif
                                                </span>
                                            </div>

                                            <div class="flex items-center gap-2 pl-11 sm:pl-0">
                                                {{-- Radio buttons drawn as a button group: the radio itself is hidden --}}
                                                <div class="inline-flex rounded-lg bg-ink-100 p-0.5 dark:bg-zinc-800" role="radiogroup" x-on:change="scrollUpIfNearBottom($event)" aria-label="{{ __('Answer for :question', ['question' => $row['text']]) }}">
                                                    @foreach ($answerOptions as $option)
                                                        <label wire:key="answer-{{ $row['id'] }}-{{ $option['value'] }}" class="cursor-pointer">
                                                            <input
                                                                type="radio"
                                                                name="answer-{{ $row['id'] }}"
                                                                value="{{ $option['value'] }}"
                                                                wire:model="answers.{{ $row['id'] }}.answer"
                                                                class="peer sr-only"
                                                            >
                                                            <span class="grid min-h-11 min-w-14 place-items-center rounded-md px-3 text-sm font-bold text-ink-500 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500 dark:text-zinc-400 {{ $option['chosenClass'] }}">{{ $option['label'] }}</span>
                                                        </label>
                                                    @endforeach
                                                </div>

                                                <flux:button
                                                    variant="ghost"
                                                    icon="pencil-square"
                                                    @click="openNote = {{ $row['id'] }}"
                                                    title="{{ __('Add a note') }}"
                                                    :aria-label="__('Add a note')"
                                                />
                                            </div>
                                        </div>

                                        <div
                                            x-show="noteIsOpen({{ $row['id'] }}, '{{ $row['noteOpensOn'] }}')"
                                            x-cloak
                                            @class(['mt-2 pl-11', 'sm:pl-19' => $row['isSub']])
                                        >
                                            <flux:textarea
                                                wire:model="answers.{{ $row['id'] }}.explanation"
                                                rows="2"
                                                maxlength="2000"
                                                :placeholder="__('Explanation / action / resolution')"
                                                :aria-label="__('Explanation for :question', ['question' => $row['text']])"
                                            />

                                            @if ($row['createsIssue'])
                                                <p x-show="$wire.answers[{{ $row['id'] }}].answer === 'no'" class="mt-1 flex items-center gap-1.5 text-xs font-medium text-rose-700 dark:text-rose-300">
                                                    <flux:icon.exclamation-triangle variant="micro" />
                                                    {{ __('This will create an issue when the report is submitted.') }}
                                                </p>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>

                        <div class="flex items-center justify-between gap-3 border-t border-ink-100 px-4 py-3 dark:border-zinc-700">
                            @if ($loop->first)
                                <span></span>
                            @else
                                <flux:button size="sm" icon="arrow-left" @click="show({{ $loop->index - 1 }})">
                                    {{ $sections[$loop->index - 1]['name'] }}
                                </flux:button>
                            @endif

                            @if ($loop->last)
                                <flux:button size="sm" variant="filled" icon:trailing="arrow-right" wire:click="saveDraft(true)" @click="show('review'); saveStarted()">
                                    {{ __('Review & submit') }}
                                </flux:button>
                            @else
                                <flux:button size="sm" variant="filled" icon:trailing="arrow-right" @click="show({{ $loop->index + 1 }})">
                                    {{ $sections[$loop->index + 1]['name'] }}
                                </flux:button>
                            @endif
                        </div>
                    </section>
                @endforeach

                {{-- Review & submit. Its numbers come from the last save. --}}
                <div x-show="current === 'review'" x-cloak class="flex flex-col gap-4">
                    <section class="rounded-lg border border-ink-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
                        <flux:heading size="lg" level="2">{{ __('Review & submit') }}</flux:heading>

                        <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                            <div class="rounded-lg bg-emerald-50 p-3 dark:bg-emerald-900/20">
                                <div class="text-2xl font-bold tabular-nums text-emerald-700 dark:text-emerald-300">{{ $counts['yes'] }}</div>
                                <div class="text-xs font-semibold text-emerald-800 dark:text-emerald-200">{{ __('Yes') }}</div>
                            </div>
                            <div class="rounded-lg bg-rose-50 p-3 dark:bg-rose-900/20">
                                <div class="text-2xl font-bold tabular-nums text-rose-700 dark:text-rose-300">{{ $counts['no'] }}</div>
                                <div class="text-xs font-semibold text-rose-800 dark:text-rose-200">{{ __('No') }}</div>
                            </div>
                            <div class="rounded-lg bg-ink-100 p-3 dark:bg-zinc-800">
                                <div class="text-2xl font-bold tabular-nums text-ink-700 dark:text-zinc-200">{{ $counts['na'] }}</div>
                                <div class="text-xs font-semibold text-ink-600 dark:text-zinc-300">{{ __('N/A') }}</div>
                            </div>
                            <div class="rounded-lg bg-amber-50 p-3 dark:bg-amber-900/20">
                                <div class="text-2xl font-bold tabular-nums text-amber-700 dark:text-amber-300">{{ $counts['unanswered'] }}</div>
                                <div class="text-xs font-semibold text-amber-800 dark:text-amber-200">{{ __('Unanswered') }}</div>
                            </div>
                        </div>

                        @if ($counts['unanswered'] > 0)
                            <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-900/20 dark:text-amber-100">
                                {{ __('Every question needs an answer before you can submit. Unanswered in:') }}

                                @foreach ($sections as $section)
                                    @if ($section['answeredCount'] < $section['questionCount'])
                                        <button
                                            type="button"
                                            wire:key="unanswered-{{ $section['id'] }}"
                                            @click="show({{ $loop->index }})"
                                            class="ml-1 font-semibold underline underline-offset-2"
                                        >{{ $section['name'] }} ({{ $section['questionCount'] - $section['answeredCount'] }})</button>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                    </section>

                    <section class="rounded-lg border border-ink-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                        <div class="border-b border-ink-100 px-4 py-3 dark:border-zinc-700">
                            <flux:heading level="3">{{ __('Issues that will be created') }} ({{ count($issuesToCreate) }})</flux:heading>
                            <flux:text size="sm" class="mt-0.5">
                                {{ __('Each "No" answer becomes an open issue for the facility to resolve.') }}
                            </flux:text>
                        </div>

                        <ul class="divide-y divide-ink-100 dark:divide-zinc-800">
                            @forelse ($issuesToCreate as $issue)
                                <li wire:key="issue-{{ $issue['id'] }}" class="flex gap-3 px-4 py-3">
                                    <flux:icon.exclamation-triangle variant="mini" class="mt-0.5 shrink-0 text-rose-600" />
                                    <div class="min-w-0">
                                        <div class="text-sm font-semibold text-ink-900 dark:text-white">{{ $issue['label'] }}</div>
                                        <div class="text-xs text-ink-500 dark:text-zinc-400">
                                            {{ $issue['sectionName'] }} ·
                                            @if ($issue['explanation'] === '')
                                                {{ __('No explanation added') }}
                                            @else
                                                {{ $issue['explanation'] }}
                                            @endif
                                        </div>
                                    </div>
                                </li>
                            @empty
                                <li class="px-4 py-4 text-sm text-ink-500 dark:text-zinc-400">
                                    {{ __('No issues. The report will close as soon as it is submitted.') }}
                                </li>
                            @endforelse
                        </ul>
                    </section>

                    <section class="rounded-lg border border-ink-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
                        <flux:textarea
                            wire:model="additionalNotes"
                            rows="4"
                            maxlength="5000"
                            :label="__('Additional notes')"
                            :placeholder="__('Anything else from the visit')"
                        />
                        <p class="mt-2 flex items-center gap-1.5 text-xs text-ink-500 dark:text-zinc-400">
                            <flux:icon.shield-check variant="micro" />
                            {{ __("Don't enter patient names or other patient information.") }}
                        </p>
                    </section>
                </div>
            </div>
        </div>

        {{-- Sticky action bar --}}
        <div class="sticky bottom-0 z-10 -mx-4 -mb-4 border-t border-ink-200 bg-white/95 px-4 py-3 backdrop-blur lg:-mx-6 lg:-mb-6 lg:px-6 dark:border-zinc-700 dark:bg-zinc-800/95">
            <div class="mx-auto flex max-w-6xl items-center gap-3">
                <span class="min-w-0 flex-1 truncate text-sm text-ink-500 dark:text-zinc-400">
                    {{-- Phones only have room for one word here --}}
                    <span x-show="changed">
                        <span class="sm:hidden">{{ __('Unsaved') }}</span>
                        <span class="hidden sm:inline">{{ __('Unsaved answers · auto-saves every 20s') }}</span>
                    </span>
                    <span x-show="! changed">
                        <span class="sm:hidden">{{ __('Saved') }}</span>
                        <span class="hidden sm:inline">{{ __('All answers saved') }}</span>
                    </span>
                </span>

                <flux:button wire:click="saveDraft" @click="saveStarted()" wire:offline.attr="disabled">
                    {{ __('Save draft') }}
                </flux:button>

                <flux:button x-show="current !== 'review'" variant="primary" wire:click="saveDraft(true)" @click="show('review'); saveStarted()">
                    {{ __('Review & submit') }}
                </flux:button>

                <flux:button x-show="current === 'review'" x-cloak variant="primary" wire:click="submit" @click="saveStarted()" wire:offline.attr="disabled">
                    {{ __('Submit report') }}
                </flux:button>
            </div>
        </div>
    </div>
</div>
