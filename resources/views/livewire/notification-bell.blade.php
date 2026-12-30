<div>
    {{-- For resources/js/pulse.js: a fresh pulse URL and the unread count, new on every render. --}}
    <span class="hidden" data-pulse-url="{{ $pulseUrl }}" data-pulse-unread="{{ $unreadCount }}"></span>

    <flux:dropdown position="top" align="start">
        <flux:button variant="subtle" size="sm" square class="relative" :aria-label="__('Notifications')">
            <flux:icon.bell variant="mini" />

            @if ($unreadCount > 0)
                <span class="absolute -right-1 -top-1 grid h-4 min-w-4 place-items-center rounded-full bg-rose-600 px-1 text-[10px] font-semibold leading-none text-white">
                    {{ $unreadCount }}
                </span>
            @endif
        </flux:button>

        <flux:menu class="w-80">
            <div class="flex items-center justify-between gap-3 px-2 py-1.5">
                <flux:heading>{{ __('Notifications') }}</flux:heading>

                @if ($unreadCount > 0)
                    <flux:button size="xs" variant="ghost" wire:click="markAllAsRead">{{ __('Mark all as read') }}</flux:button>
                @endif
            </div>

            <flux:menu.separator />

            @if ($notifications->isEmpty())
                <flux:text class="px-2 py-4 text-center">{{ __('No notifications yet.') }}</flux:text>
            @endif

            @foreach ($notifications as $notification)
                <flux:menu.item wire:key="notification-{{ $notification->id }}" wire:click="openNotification('{{ $notification->id }}')">
                    <div class="flex items-start gap-2 whitespace-normal">
                        {{-- A dot marks an unread notification. --}}
                        @if ($notification->read_at === null)
                            <span class="mt-1.5 size-2 shrink-0 rounded-full bg-brand-500"></span>
                        @else
                            <span class="mt-1.5 size-2 shrink-0"></span>
                        @endif

                        <div>
                            <div @class(['text-sm', 'font-semibold' => $notification->read_at === null])>{{ $notification->data['text'] }}</div>
                            <div class="text-xs text-ink-500 dark:text-zinc-400">{{ $notification->created_at->diffForHumans() }}</div>
                        </div>
                    </div>
                </flux:menu.item>
            @endforeach
        </flux:menu>
    </flux:dropdown>
</div>
