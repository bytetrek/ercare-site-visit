{{--
    Live updates: shows nothing while they work. When they stop, it shows "Stale"
    with a Reconnect button.

    It sits inside the layout's <body x-data="pulse"> (resources/js/pulse.js) and tells
    pulse.js when this page was rendered. The pulse URL itself comes from the
    notification bell, which hands out a fresh one on every render.
--}}
<div
    data-pulse
    {{-- When the server started this request, in milliseconds, e.g. 1767000000000. --}}
    data-pulse-rendered-at="{{ request()->server('REQUEST_TIME') * 1000 }}"
    {{ $attributes->class('flex items-center gap-2') }}
>
    <flux:badge size="sm" color="amber" icon="exclamation-triangle" x-cloak x-show="stale">{{ __('Stale') }}</flux:badge>

    <flux:button size="xs" icon="arrow-path" x-cloak x-show="stale" x-on:click="reconnect()">{{ __('Reconnect') }}</flux:button>
</div>
