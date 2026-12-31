<div class="flex flex-col gap-4">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('SignatureCare facilities') }}</flux:heading>
            <flux:text class="mt-1 max-w-2xl">
                {{ __('Active facilities appear in the "Start inspection" list. Departments like Pharmacy and Lab are sections of the checklist, not facilities.') }}
            </flux:text>
        </div>

        <flux:button variant="primary" icon="plus" wire:click="addFacility">
            {{ __('Add facility') }}
        </flux:button>
    </div>

    @if ($locations->isEmpty())
        <div class="flex flex-col items-center gap-2 rounded-lg border border-dashed border-ink-200 bg-white px-6 py-12 text-center dark:border-zinc-700 dark:bg-zinc-900">
            <flux:icon.building-office-2 class="size-8 text-ink-300" />
            <flux:heading>{{ __('No facilities yet') }}</flux:heading>
            <flux:text>{{ __('Add your first SignatureCare facility to start inspecting it.') }}</flux:text>
        </div>
    @else
        <div class="rounded-lg border border-ink-200 bg-white px-4 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:table class="[&_td]:py-2 [&_th]:py-2">
                <flux:table.columns>
                    <flux:table.column>{{ __('Facility') }}</flux:table.column>
                    <flux:table.column>{{ __('City') }}</flux:table.column>
                    <flux:table.column>{{ __('Status') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('Managers') }}</flux:table.column>
                    {{-- "relative" keeps the hidden label inside the table, so it can't make the page scroll sideways --}}
                    <flux:table.column class="relative"><span class="sr-only">{{ __('Actions') }}</span></flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($locations as $location)
                        <flux:table.row :key="$location->id">
                            <flux:table.cell>
                                <div @class(['flex items-center gap-2', 'opacity-60' => ! $location->is_active])>
                                    <span class="font-semibold text-ink-900 dark:text-white">{{ $location->name }}</span>

                                    @if ($location->name_to_be_confirmed)
                                        <flux:badge size="sm" color="amber">{{ __('Name to be confirmed') }}</flux:badge>
                                    @endif
                                </div>
                            </flux:table.cell>

                            <flux:table.cell>
                                {{ collect([$location->city, $location->state])->filter()->implode(', ') }}
                            </flux:table.cell>

                            <flux:table.cell>
                                @if ($location->is_active)
                                    <flux:badge size="sm" color="emerald">{{ __('Active') }}</flux:badge>
                                @else
                                    <flux:badge size="sm" color="zinc">{{ __('Inactive') }}</flux:badge>
                                @endif
                            </flux:table.cell>

                            <flux:table.cell align="end" class="tabular-nums">
                                {{ $location->managers_count }}
                            </flux:table.cell>

                            <flux:table.cell align="end">
                                <div class="flex justify-end gap-1">
                                    <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="editFacility({{ $location->id }})">
                                        {{ __('Edit') }}
                                    </flux:button>
                                    <flux:button size="sm" variant="ghost" wire:click="toggleActive({{ $location->id }})">
                                        {{ $location->is_active ? __('Deactivate') : __('Activate') }}
                                    </flux:button>
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </div>
    @endif

    <flux:modal name="facility-form" class="w-full max-w-md">
        <form wire:submit="saveFacility" class="flex flex-col gap-5">
            <flux:heading size="lg">
                {{ $editingLocationId === null ? __('Add facility') : __('Edit facility') }}
            </flux:heading>

            <flux:input wire:model="name" :label="__('Facility name')" :placeholder="__('e.g. Midland')" required />

            <flux:input wire:model="address" :label="__('Street address')" />

            <div class="grid grid-cols-[1fr_5rem] gap-3">
                <flux:input wire:model="city" :label="__('City')" />
                <flux:input wire:model="state" :label="__('State')" maxlength="2" class:input="uppercase" required />
            </div>

            <flux:checkbox
                wire:model="nameToBeConfirmed"
                :label="__('Name to be confirmed')"
                :description="__('Tick this while the client still has to confirm the facility’s name.')"
            />

            <div class="grid grid-cols-2 gap-3">
                <flux:modal.close>
                    <flux:button class="w-full">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary" class="w-full">{{ __('Save') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
