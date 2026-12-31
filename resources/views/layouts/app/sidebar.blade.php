<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    {{-- x-data="pulse": live updates for every signed-in page (resources/js/pulse.js) --}}
    <body class="min-h-screen bg-white dark:bg-zinc-800" x-data="pulse">
        {{-- lg:transition-[width] makes the sidebar slide when it collapses or opens on desktop --}}
        <flux:sidebar sticky collapsible class="overflow-x-hidden border-e border-zinc-200 bg-zinc-50 lg:transition-[width] lg:duration-200 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.header>
                <x-app-logo href="{{ route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                    {{ __('Dashboard') }}
                </flux:sidebar.item>

                <flux:sidebar.item icon="document-text" :href="route('inspections.index')" :current="request()->routeIs('inspections.index')" wire:navigate>
                    {{ __('Inspections') }}
                </flux:sidebar.item>

                <flux:sidebar.item icon="exclamation-triangle" :href="route('issues.index')" :current="request()->routeIs('issues.index')" wire:navigate>
                    {{ __('Issues') }}
                </flux:sidebar.item>

                <flux:sidebar.item icon="clipboard-document-list" :href="route('inspections.create')" :current="request()->routeIs('inspections.create')" wire:navigate>
                    {{ __('New inspection') }}
                </flux:sidebar.item>

                @can('manage-users')
                    <flux:sidebar.group :heading="__('Administration')" class="grid">
                        <flux:sidebar.item icon="users" :href="route('admin.users')" :current="request()->routeIs('admin.users')" wire:navigate>
                            {{ __('Users') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="map-pin" :href="route('admin.facilities')" :current="request()->routeIs('admin.facilities')" wire:navigate>
                            {{ __('Facilities') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="lock-closed" :href="route('admin.access')" :current="request()->routeIs('admin.access')" wire:navigate>
                            {{ __('Facility access') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="clipboard-document-check" :href="route('admin.checklist')" :current="request()->routeIs('admin.checklist')" wire:navigate>
                            {{ __('Checklist') }}
                        </flux:sidebar.item>
                    </flux:sidebar.group>
                @endcan
            </flux:sidebar.nav>

            <flux:spacer />

            {{-- Shows "Stale" and a Reconnect button when live updates stop. Hidden while the sidebar is collapsed: there is no room for it. --}}
            <x-pulse class="px-1 in-data-flux-sidebar-collapsed-desktop:hidden" />

            {{-- Footer tools: the notification bell and the theme button. --}}
            <div class="flex items-center gap-1 in-data-flux-sidebar-collapsed-desktop:flex-col">
                <livewire:notification-bell />

                <flux:button
                    x-data
                    x-on:click="$flux.dark = ! $flux.dark"
                    variant="subtle"
                    size="sm"
                    square
                    :aria-label="__('Switch between light and dark mode')"
                >
                    {{-- Both icons sit in the same spot; one rotates and shrinks away while the other comes in --}}
                    <span class="grid place-items-center">
                        <flux:icon.moon variant="mini" class="col-start-1 row-start-1 transition duration-300 dark:-rotate-90 dark:scale-0" />
                        <flux:icon.sun variant="mini" class="col-start-1 row-start-1 rotate-90 scale-0 transition duration-300 dark:rotate-0 dark:scale-100" />
                    </span>
                </flux:button>
            </div>

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <!-- Mobile header -->
        <flux:header class="border-b border-zinc-200 px-4! lg:hidden dark:border-zinc-700">
            <flux:sidebar.toggle icon="bars-2" inset="left" />

            <img src="/images/signaturecare-mark.png" alt="SignatureCare" class="ms-2 size-6" />

            <flux:spacer />

            <flux:button
                x-data
                x-on:click="$flux.dark = ! $flux.dark"
                variant="subtle"
                size="sm"
                square
                class="me-2"
                :aria-label="__('Switch between light and dark mode')"
            >
                {{-- Both icons sit in the same spot; one rotates and shrinks away while the other comes in --}}
                <span class="grid place-items-center">
                    <flux:icon.moon variant="mini" class="col-start-1 row-start-1 transition duration-300 dark:-rotate-90 dark:scale-0" />
                    <flux:icon.sun variant="mini" class="col-start-1 row-start-1 rotate-90 scale-0 transition duration-300 dark:rotate-0 dark:scale-100" />
                </span>
            </flux:button>

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :avatar:name="auth()->user()->name"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                            {{ __('Settings') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Log out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
