<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800">
        @php($workspaceLinks = \App\Support\Workspace::links(auth()->user()?->roleName()))
        <flux:header container class="border-b border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.toggle class="lg:hidden mr-2" icon="bars-2" inset="left" />

            <x-app-logo href="{{ route('dashboard') }}" wire:navigate />

            <flux:navbar class="-mb-px max-lg:hidden">
                <flux:navbar.item icon="layout-grid" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                    {{ __('Dashboard') }}
                </flux:navbar.item>
                <flux:navbar.item icon="map" :href="route('destinations.index')" :current="request()->routeIs('destinations.*')" wire:navigate>
                    {{ __('Explore destinations') }}
                </flux:navbar.item>
                @if (isset($workspaceLinks[0]))
                    <flux:navbar.item
                        :icon="$workspaceLinks[0]['icon']"
                        :href="route($workspaceLinks[0]['route'])"
                        :current="request()->routeIs(\Illuminate\Support\Str::beforeLast($workspaceLinks[0]['route'], '.').'.*')"
                        wire:navigate
                    >
                        {{ __($workspaceLinks[0]['title']) }}
                    </flux:navbar.item>
                @endif
            </flux:navbar>

            <flux:spacer />

            <x-desktop-user-menu />
        </flux:header>

        <!-- Mobile Menu -->
        <flux:sidebar collapsible="mobile" sticky class="lg:hidden border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse class="in-data-flux-sidebar-on-desktop:not-in-data-flux-sidebar-collapsed-desktop:-mr-2" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.group :heading="__('Workspace')">
                    <flux:sidebar.item icon="layout-grid" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                        {{ __('Dashboard')  }}
                    </flux:sidebar.item>
                    @foreach ($workspaceLinks as $link)
                        <flux:sidebar.item
                            :icon="$link['icon']"
                            :href="route($link['route'])"
                            :current="request()->routeIs(\Illuminate\Support\Str::beforeLast($link['route'], '.').'.*')"
                            wire:navigate
                        >
                            {{ __($link['title']) }}
                        </flux:sidebar.item>
                    @endforeach
                </flux:sidebar.group>
                <flux:sidebar.group :heading="__('Explore')">
                    <flux:sidebar.item icon="map" :href="route('destinations.index')" :current="request()->routeIs('destinations.*')" wire:navigate>
                        {{ __('Explore destinations') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>
            </flux:sidebar.nav>
        </flux:sidebar>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
