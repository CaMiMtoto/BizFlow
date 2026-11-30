<?php

use App\Constants\AppPermission;
use App\Models\User;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public User $user;

    public function mount(User $user): void
    {
        $this->authorize(AppPermission::VIEW_USERS);
        $this->user = $user->load([
            'roles.permissions',
            'accessibleBranches.branch',
            'accessibleWarehouses.warehouse.branch',
            'defaultBranch',
        ]);
    }

    #[Computed]
    public function inheritedPermissions(): Collection
    {
        return $this->user->roles->flatMap(fn ($role) => $role->permissions)->unique('id')->sortBy('name')->values();
    }
};
?>

<div class="space-y-6">
    <flux:breadcrumbs><flux:breadcrumbs.item href="{{ route('admin.dashboard') }}" icon="home" wire:navigate>{{ __('Admin') }}</flux:breadcrumbs.item><flux:breadcrumbs.item href="{{ route('admin.users') }}" wire:navigate>{{ __('Users') }}</flux:breadcrumbs.item><flux:breadcrumbs.item>{{ $user->name }}</flux:breadcrumbs.item></flux:breadcrumbs>
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div><flux:heading size="xl" level="2">{{ $user->name }}</flux:heading><flux:text size="lg" variant="subtle">{{ __('User account details and access summary.') }}</flux:text></div>
        <div class="flex items-center gap-2"><flux:badge :color="$user->is_active ? 'green' : 'zinc'">{{ $user->is_active ? __('Active') : __('Inactive') }}</flux:badge><flux:button variant="ghost" :href="route('admin.users')" wire:navigate icon="arrow-left">{{ __('Back to users') }}</flux:button></div>
    </div>
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        <flux:card class="space-y-4">
            <flux:heading>{{ __('Personal Information') }}</flux:heading>
            <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div><dt class="text-sm text-zinc-500">{{ __('Full name') }}</dt><dd class="mt-1 font-medium">{{ $user->name }}</dd></div>
                <div><dt class="text-sm text-zinc-500">{{ __('Email address') }}</dt><dd class="mt-1 font-medium">{{ $user->email }}</dd></div>
                <div><dt class="text-sm text-zinc-500">{{ __('Phone number') }}</dt><dd class="mt-1 font-medium">{{ $user->phone ?: '—' }}</dd></div>
                <div><dt class="text-sm text-zinc-500">{{ __('Account created') }}</dt><dd class="mt-1 font-medium">{{ $user->created_at?->format('M j, Y H:i') ?? '—' }}</dd></div>
                <div><dt class="text-sm text-zinc-500">{{ __('Last login') }}</dt><dd class="mt-1 font-medium">{{ $user->last_login_at?->format('M j, Y H:i') ?? __('Never') }}</dd></div>
            </dl>
        </flux:card>
        <flux:card class="space-y-4">
            <div><flux:heading>{{ __('Assigned Roles') }}</flux:heading><flux:text size="sm" variant="subtle">{{ __('Permissions are inherited from these roles.') }}</flux:text></div>
            <div class="flex flex-wrap gap-2">@forelse ($user->roles as $role)<flux:badge color="blue">{{ $role->name }}</flux:badge>@empty<flux:text variant="subtle">{{ __('No roles assigned.') }}</flux:text>@endforelse</div>
            <flux:separator /><flux:heading size="sm">{{ __('Inherited Permissions') }}</flux:heading>
            <div class="flex flex-wrap gap-2">@forelse ($this->inheritedPermissions as $permission)<flux:badge size="sm" color="zinc">{{ $permission->name }}</flux:badge>@empty<flux:text variant="subtle">{{ __('No permissions are inherited from assigned roles.') }}</flux:text>@endforelse</div>
        </flux:card>
        <flux:card class="space-y-4">
            <div><flux:heading>{{ __('Branch Access') }}</flux:heading><flux:text size="sm" variant="subtle">{{ __('The user can access only assigned branches.') }}</flux:text></div>
            <div class="space-y-2">@forelse ($user->accessibleBranches as $access)<div class="flex items-center justify-between gap-2 rounded-lg border border-zinc-200 px-3 py-2 dark:border-zinc-700"><span class="font-medium">{{ $access->branch->name }} <span class="text-sm text-zinc-500">({{ $access->branch->code }})</span></span>@if ($access->is_default || $user->default_branch_id === $access->branch_id)<flux:badge size="sm" color="blue">{{ __('Default') }}</flux:badge>@endif</div>@empty<flux:text variant="subtle">{{ __('No branches assigned.') }}</flux:text>@endforelse</div>
            <div><dt class="text-sm text-zinc-500">{{ __('Default branch') }}</dt><dd class="mt-1 font-medium">{{ $user->defaultBranch?->name ?? '—' }}</dd></div>
        </flux:card>
        <flux:card class="space-y-4">
            <div><flux:heading>{{ __('Warehouse Access') }}</flux:heading><flux:text size="sm" variant="subtle">{{ __('Each warehouse must belong to one of the assigned branches.') }}</flux:text></div>
            <div class="space-y-2">@forelse ($user->accessibleWarehouses as $access)<div class="rounded-lg border border-zinc-200 px-3 py-2 dark:border-zinc-700"><div class="font-medium">{{ $access->warehouse->name }} <span class="text-sm text-zinc-500">({{ $access->warehouse->code }})</span></div><div class="text-sm text-zinc-500">{{ $access->warehouse->branch->name }}</div></div>@empty<flux:text variant="subtle">{{ __('No warehouses assigned.') }}</flux:text>@endforelse</div>
            <flux:callout variant="warning" icon="information-circle"><flux:callout.heading>{{ __('Default warehouse not stored') }}</flux:callout.heading><flux:callout.text>{{ __('The schema has no default-warehouse field, so no default warehouse can be displayed or saved.') }}</flux:callout.text></flux:callout>
        </flux:card>
    </div>
</div>
