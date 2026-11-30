<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800">
        <flux:sidebar sticky collapsible="mobile" class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('admin.dashboard') }}" wire:navigate />
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.group :heading="__('Platform')" class="grid">
                    <flux:sidebar.item icon="home" :href="route('admin.dashboard')" :current="request()->routeIs('admin.dashboard')" wire:navigate>
                        {{ __('Dashboard') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>

                <flux:sidebar.group :heading="__('Company Settings')" icon="building-office-2" expandable>
                    <flux:sidebar.item :href="route('admin.companies')" :current="request()->routeIs('admin.companies')" wire:navigate>
                        {{ __('Companies') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item :href="route('admin.branches')" :current="request()->routeIs('admin.branches')" wire:navigate>
                        {{ __('Branches') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item :href="route('admin.warehouses')" :current="request()->routeIs('admin.warehouses')" wire:navigate>
                        {{ __('Warehouses') }}
                    </flux:sidebar.item>
                    {{-- <flux:sidebar.item :href="route('admin.warehouse-locations')" :current="request()->routeIs('admin.warehouse-locations')" wire:navigate>
                        {{ __('Warehouse Locations') }}
                    </flux:sidebar.item> --}}
                </flux:sidebar.group>

                @can('View Products')
                    <flux:sidebar.group :heading="__('Product Catalog')" icon="archive-box" expandable>
                        <flux:sidebar.item icon="cube" :href="route('admin.catalog.products')" :current="request()->routeIs('admin.catalog.products')" wire:navigate>
                            {{ __('Products') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="tag" :href="route('admin.catalog.categories')" :current="request()->routeIs('admin.catalog.categories')" wire:navigate>
                            {{ __('Categories') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="building-storefront" :href="route('admin.catalog.brands')" :current="request()->routeIs('admin.catalog.brands')" wire:navigate>
                            {{ __('Brands') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="scale" :href="route('admin.catalog.units')" :current="request()->routeIs('admin.catalog.units')" wire:navigate>
                            {{ __('Units of Measure') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="currency-dollar" :href="route('admin.catalog.price-lists')" :current="request()->routeIs('admin.catalog.price-lists')" wire:navigate>
                            {{ __('Price Lists') }}
                        </flux:sidebar.item>
                        @can('Manage Products')
                            <flux:sidebar.item icon="plus" :href="route('admin.products.create')" :current="request()->routeIs('admin.products.create', 'admin.products.edit')" wire:navigate>
                                {{ __('Add Product') }}
                            </flux:sidebar.item>
                        @endcan
                    </flux:sidebar.group>
                @endcan

                <flux:sidebar.group :heading="__('User Management')" icon="users" expandable>
                    @can('View Users')
                        <flux:sidebar.item icon="user" :href="route('admin.users')" :current="request()->routeIs('admin.users', 'admin.users.show')" wire:navigate>
                            {{ __('Users') }}
                        </flux:sidebar.item>
                    @endcan
                    <flux:sidebar.item icon="shield-check" :href="route('admin.roles')" :current="request()->routeIs('admin.roles')" wire:navigate>
                        {{ __('Roles') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="key" :href="route('admin.permissions')" :current="request()->routeIs('admin.permissions')" wire:navigate>
                        {{ __('Permissions') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>
            </flux:sidebar.nav>

            <flux:spacer />

            <flux:sidebar.nav>
                <flux:sidebar.item icon="folder-git-2" href="https://github.com/laravel/livewire-starter-kit" target="_blank">
                    {{ __('Repository') }}
                </flux:sidebar.item>

                <flux:sidebar.item icon="book-open-text" href="https://laravel.com/docs/starter-kits#livewire" target="_blank">
                    {{ __('Documentation') }}
                </flux:sidebar.item>
            </flux:sidebar.nav>

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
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
