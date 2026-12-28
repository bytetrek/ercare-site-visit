<div class="mx-auto flex max-w-xl flex-col gap-4">
    <section class="rounded-lg border border-ink-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
        <div class="grid size-10 place-items-center rounded-lg bg-brand-50 text-brand-700 dark:bg-brand-900/30 dark:text-brand-200">
            <flux:icon.clipboard-document-check class="size-6" />
        </div>

        <flux:heading size="xl" level="1" class="mt-4">{{ __('Start an inspection') }}</flux:heading>
        <flux:text class="mt-1">
            {{ __("Choose the facility you're visiting. Your answers are saved as a draft, so you can finish later.") }}
        </flux:text>

        @if ($facilities->isEmpty())
            <div class="mt-6 rounded-lg bg-amber-50 p-4 text-sm text-amber-900 dark:bg-amber-900/20 dark:text-amber-100">
                {{ __("You don't have inspect access to any facility. Ask an admin to give you access.") }}
            </div>
        @else
            <form wire:submit="begin" class="mt-6 flex flex-col gap-4">
                <flux:select wire:model="locationId" :label="__('Facility')" :placeholder="__('Select a facility…')">
                    @foreach ($facilities as $facility)
                        <flux:select.option :value="$facility->id" wire:key="facility-{{ $facility->id }}">
                            {{ $facility->name }}
                            @if ($facility->name_to_be_confirmed)
                                ({{ __('name to be confirmed') }})
                            @endif
                        </flux:select.option>
                    @endforeach
                </flux:select>

                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input type="date" wire:model="inspectionDate" :label="__('Visit date')" :max="today()->toDateString()" />

                    <flux:input :label="__('Evaluator')" :value="auth()->user()->name" readonly variant="filled" />
                </div>

                <flux:button type="submit" variant="primary" class="mt-2 w-full">
                    {{ __('Begin inspection') }}
                </flux:button>
            </form>
        @endif
    </section>

    @if ($drafts->isNotEmpty())
        <section class="rounded-lg border border-ink-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
            <div class="border-b border-ink-100 px-4 py-3 dark:border-zinc-700">
                <flux:heading level="2">{{ __('Your drafts') }}</flux:heading>
            </div>

            <ul class="divide-y divide-ink-100 dark:divide-zinc-800">
                @foreach ($drafts as $draft)
                    <li wire:key="draft-{{ $draft->id }}" class="flex items-center gap-3 px-4 py-3">
                        <div class="min-w-0 flex-1">
                            <div class="truncate text-sm font-semibold text-ink-900 dark:text-white">{{ $draft->location->name }}</div>
                            <div class="text-xs text-ink-500 dark:text-zinc-400">
                                {{ __('Visit date') }} {{ $draft->inspection_date->format('M j, Y') }}
                            </div>
                        </div>

                        <flux:button size="sm" :href="route('inspections.edit', $draft)" wire:navigate.hover>
                            {{ __('Continue') }}
                        </flux:button>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <flux:text size="sm" class="text-center">
        {{ __('The facility list only shows facilities you are allowed to inspect.') }}
    </flux:text>
</div>
