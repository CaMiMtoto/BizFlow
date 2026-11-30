<?php

use App\Constants\AppPermission;
use App\Models\Branch;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;

new class extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $roleFilter = '';

    #[Url]
    public string $branchFilter = '';

    #[Url]
    public string $statusFilter = '';

    public int $perPage = 10;

    public string $roleSearch = '';

    public string $branchSearch = '';

    public string $warehouseSearch = '';

    public bool $editing = false;

    #[Locked]
    public ?int $editingId = null;

    public string $name = '';

    public string $email = '';

    public ?string $phone = null;

    public string $password = '';

    public string $password_confirmation = '';

    public bool $isActive = true;

    /** @var array<int, int|string> */
    public array $selectedRoleIds = [];

    /** @var array<int, int|string> */
    public array $selectedBranchIds = [];

    /** @var array<int, int|string> */
    public array $selectedWarehouseIds = [];

    public ?int $defaultBranchId = null;

    #[Locked]
    public ?int $statusChangeId = null;

    public string $statusChangeName = '';

    public bool $statusChangeToActive = false;

    #[Locked]
    public ?int $passwordUserId = null;

    public string $passwordUserName = '';

    public string $passwordChange = '';

    public string $passwordChange_confirmation = '';

    public string $successMessage = '';

    public function mount(): void
    {
        $this->authorize(AppPermission::VIEW_USERS);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedRoleFilter(): void
    {
        $this->resetPage();
    }

    public function updatedBranchFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    public function updatedSelectedBranchIds(): void
    {
        $branchIds = array_map('intval', $this->selectedBranchIds);
        $this->selectedWarehouseIds = Warehouse::query()
            ->whereIn('id', array_map('intval', $this->selectedWarehouseIds))
            ->whereIn('branch_id', $branchIds)
            ->pluck('id')
            ->all();

        if ($this->defaultBranchId !== null && ! in_array($this->defaultBranchId, $branchIds, true)) {
            $this->defaultBranchId = null;
        }
    }

    #[Computed]
    public function users(): LengthAwarePaginator
    {
        $perPage = in_array($this->perPage, [10, 25, 50, 100], true) ? $this->perPage : 10;

        return User::query()
            ->with(['roles', 'accessibleBranches.branch', 'accessibleWarehouses.warehouse'])
            ->when($this->search !== '', function (Builder $query): void {
                $query->where(function (Builder $query): void {
                    $query->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('email', 'like', '%'.$this->search.'%')
                        ->orWhere('phone', 'like', '%'.$this->search.'%');
                });
            })
            ->when($this->roleFilter !== '', function (Builder $query): void {
                $query->whereHas('roles', fn (Builder $roles) => $roles->whereKey($this->roleFilter));
            })
            ->when($this->branchFilter !== '', function (Builder $query): void {
                $query->whereHas('accessibleBranches', fn (Builder $branches) => $branches->where('branch_id', $this->branchFilter));
            })
            ->when($this->statusFilter !== '', fn (Builder $query) => $query->where('is_active', $this->statusFilter === 'active'))
            ->orderBy('name')
            ->paginate($perPage);
    }

    #[Computed]
    public function roles(): Collection
    {
        return Role::query()
            ->where('guard_name', 'web')
            ->when($this->roleSearch !== '', fn (Builder $query) => $query->where('name', 'like', '%'.$this->roleSearch.'%'))
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function branches(): Collection
    {
        return Branch::query()
            ->when($this->branchSearch !== '', function (Builder $query): void {
                $query->where(function (Builder $query): void {
                    $query->where('name', 'like', '%'.$this->branchSearch.'%')
                        ->orWhere('code', 'like', '%'.$this->branchSearch.'%');
                });
            })
            ->orderBy('name')
            ->get(['id', 'name', 'code']);
    }

    #[Computed]
    public function availableWarehouses(): Collection
    {
        return Warehouse::query()
            ->with('branch:id,name')
            ->whereIn('branch_id', array_map('intval', $this->selectedBranchIds))
            ->when($this->warehouseSearch !== '', function (Builder $query): void {
                $query->where(function (Builder $query): void {
                    $query->where('name', 'like', '%'.$this->warehouseSearch.'%')
                        ->orWhere('code', 'like', '%'.$this->warehouseSearch.'%');
                });
            })
            ->orderBy('name')
            ->get(['id', 'branch_id', 'name', 'code']);
    }

    protected function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->editingId)],
            'phone' => ['nullable', 'string', 'max:30', Rule::unique('users', 'phone')->ignore($this->editingId)],
            'selectedRoleIds' => ['array'],
            'selectedRoleIds.*' => ['integer', Rule::exists('roles', 'id')->where('guard_name', 'web')],
            'selectedBranchIds' => ['array'],
            'selectedBranchIds.*' => ['integer', 'exists:branches,id'],
            'selectedWarehouseIds' => ['array'],
            'selectedWarehouseIds.*' => ['integer', 'exists:warehouses,id'],
            'defaultBranchId' => ['nullable', 'integer', 'exists:branches,id'],
        ];

        if ($this->editingId === null) {
            $rules['password'] = ['required', 'string', Password::default(), 'confirmed'];
            $rules['isActive'] = ['required', 'boolean'];
        }

        return $rules;
    }

    public function createUser(): void
    {
        $this->authorize(AppPermission::CREATE_USERS);
        $this->resetForm();
        $this->modal('user-modal')->show();
    }

    public function editUser(int $id): void
    {
        $this->authorize(AppPermission::UPDATE_USERS);
        $user = User::query()->with(['roles', 'accessibleBranches', 'accessibleWarehouses'])->findOrFail($id);

        $this->resetForm();
        $this->editing = true;
        $this->editingId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->phone = $user->phone;
        $this->selectedRoleIds = $user->roles->modelKeys();
        $this->selectedBranchIds = $user->accessibleBranches->pluck('branch_id')->all();
        $this->selectedWarehouseIds = $user->accessibleWarehouses->pluck('warehouse_id')->all();
        $this->defaultBranchId = in_array($user->default_branch_id, array_map('intval', $this->selectedBranchIds), true)
            ? $user->default_branch_id
            : null;
        $this->modal('user-modal')->show();
    }

    public function saveUser(): void
    {
        $isEditing = $this->editingId !== null;
        $this->authorize($isEditing ? AppPermission::UPDATE_USERS : AppPermission::CREATE_USERS);

        if (! $isEditing && ! $this->isActive) {
            $this->authorize(AppPermission::DEACTIVATE_USERS);
        }

        $this->name = trim($this->name);
        $this->email = trim($this->email);
        $this->phone = $this->phone === null ? null : trim($this->phone);

        if ($this->phone === '') {
            $this->phone = null;
        }

        $validated = $this->validate();
        $roleIds = array_values(array_unique(array_map('intval', $validated['selectedRoleIds'])));
        $branchIds = array_values(array_unique(array_map('intval', $validated['selectedBranchIds'])));
        $warehouseIds = array_values(array_unique(array_map('intval', $validated['selectedWarehouseIds'])));

        foreach ([
            'selectedRoleIds' => $roleIds,
            'selectedBranchIds' => $branchIds,
            'selectedWarehouseIds' => $warehouseIds,
        ] as $field => $ids) {
            if (count($ids) !== count($validated[$field])) {
                $this->addError($field, 'Duplicate selections are not allowed.');

                return;
            }
        }

        $roles = Role::query()->with('permissions')
            ->where('guard_name', 'web')
            ->whereIn('id', $roleIds)
            ->get();

        if ($roles->count() !== count($roleIds)) {
            $this->addError('selectedRoleIds', 'One or more selected roles are unavailable.');

            return;
        }

        if (! $this->canAssignRoles($roles)) {
            $this->addError('selectedRoleIds', 'You cannot assign roles with permissions you do not have.');

            return;
        }

        $branches = Branch::query()->whereIn('id', $branchIds)->get();
        $warehouses = Warehouse::query()->whereIn('id', $warehouseIds)->get();

        if ($branches->count() !== count($branchIds)) {
            $this->addError('selectedBranchIds', 'One or more selected branches are unavailable.');

            return;
        }

        if ($warehouses->count() !== count($warehouseIds)
            || $warehouses->contains(fn (Warehouse $warehouse): bool => ! in_array($warehouse->branch_id, $branchIds, true))) {
            $this->addError('selectedWarehouseIds', 'Each warehouse must belong to one of the selected branches.');

            return;
        }

        if ($validated['defaultBranchId'] !== null && ! in_array((int) $validated['defaultBranchId'], $branchIds, true)) {
            $this->addError('defaultBranchId', 'The default branch must be assigned to this user.');

            return;
        }

        $user = $this->editingId === null
            ? null
            : User::query()->with('roles.permissions')->findOrFail($this->editingId);
        $keepsAdminAccess = $roles->contains(fn (Role $role): bool => $role->name === 'Super Admin'
            || $role->permissions->contains(fn ($permission): bool => in_array($permission->name, [
                AppPermission::CREATE_USERS,
                AppPermission::UPDATE_USERS,
                AppPermission::DEACTIVATE_USERS,
            ], true)));

        if ($user !== null && $user->is_active && $this->isManagementAdministrator($user)
            && ! $keepsAdminAccess && ! $this->anotherActiveAdministratorExists($user->id)) {
            $this->addError('selectedRoleIds', 'At least one active user must retain user-management access.');

            return;
        }

        $attributes = ['name' => $validated['name'], 'email' => $validated['email'], 'phone' => $validated['phone']];

        if ($user === null) {
            $attributes['password'] = $validated['password'];
            $attributes['is_active'] = $validated['isActive'];
        }

        DB::transaction(function () use ($attributes, $roles, $branchIds, $warehouseIds, $validated, $user): void {
            $savedUser = $user ?? new User;
            $savedUser->fill($attributes);
            $savedUser->default_branch_id = $validated['defaultBranchId'];
            $savedUser->save();
            $savedUser->syncRoles($roles);
            $savedUser->accessibleBranches()->delete();

            foreach ($branchIds as $branchId) {
                $savedUser->accessibleBranches()->create([
                    'branch_id' => $branchId,
                    'is_default' => $validated['defaultBranchId'] !== null && $branchId === (int) $validated['defaultBranchId'],
                ]);
            }

            $savedUser->accessibleWarehouses()->delete();

            foreach ($warehouseIds as $warehouseId) {
                $savedUser->accessibleWarehouses()->create(['warehouse_id' => $warehouseId]);
            }
        });

        $this->successMessage = $user !== null ? 'User updated successfully.' : 'User created successfully.';
        session()->flash('message', $this->successMessage);
        $this->closeUserModal();
    }

    public function confirmStatusChange(int $id): void
    {
        $this->authorize(AppPermission::DEACTIVATE_USERS);
        abort_if(auth()->id() === $id, 403, 'You cannot deactivate your own account.');
        $user = User::query()->findOrFail($id);
        $this->statusChangeId = $user->id;
        $this->statusChangeName = $user->name;
        $this->statusChangeToActive = ! $user->is_active;
        $this->resetValidation();
        $this->modal('user-status-modal')->show();
    }

    public function updateUserStatus(): void
    {
        $this->authorize(AppPermission::DEACTIVATE_USERS);
        abort_if($this->statusChangeId === auth()->id(), 403, 'You cannot deactivate your own account.');
        $user = User::query()->with('roles.permissions')->findOrFail($this->statusChangeId);

        if ($user->is_active && ! $this->statusChangeToActive && $this->isManagementAdministrator($user)
            && ! $this->anotherActiveAdministratorExists($user->id)) {
            $this->addError('statusChangeId', 'The last active user with user-management access cannot be deactivated.');

            return;
        }

        DB::transaction(function () use ($user): void {
            $user->is_active = $this->statusChangeToActive;

            if (! $this->statusChangeToActive) {
                $user->remember_token = Str::random(60);
            }

            $user->save();

            if (! $this->statusChangeToActive) {
                $this->revokeDatabaseSessions($user);
            }
        });

        $this->successMessage = $this->statusChangeToActive
            ? 'User activated successfully.'
            : 'User deactivated; existing sessions were revoked where supported.';
        session()->flash('message', $this->successMessage);
        $this->statusChangeId = null;
        $this->statusChangeName = '';
        $this->modal('user-status-modal')->close();
    }

    public function openPasswordModal(int $id): void
    {
        $this->authorize(AppPermission::UPDATE_USERS);
        $user = User::query()->findOrFail($id);
        $this->passwordUserId = $user->id;
        $this->passwordUserName = $user->name;
        $this->passwordChange = '';
        $this->passwordChange_confirmation = '';
        $this->resetValidation();
        $this->modal('user-password-modal')->show();
    }

    public function updatePassword(): void
    {
        $this->authorize(AppPermission::UPDATE_USERS);
        $validated = $this->validate(['passwordChange' => ['required', 'string', Password::default(), 'confirmed']]);
        $user = User::query()->findOrFail($this->passwordUserId);

        DB::transaction(function () use ($user, $validated): void {
            $user->password = $validated['passwordChange'];
            $user->remember_token = Str::random(60);
            $user->save();
            $this->revokeDatabaseSessions($user);
        });

        $this->successMessage = 'Password updated; existing sessions were revoked where supported.';
        session()->flash('message', $this->successMessage);
        $this->passwordUserId = null;
        $this->passwordUserName = '';
        $this->passwordChange = '';
        $this->passwordChange_confirmation = '';
        $this->modal('user-password-modal')->close();
    }

    public function closeUserModal(): void
    {
        $this->modal('user-modal')->close();
        $this->resetForm();
    }

    public function resetForm(): void
    {
        $this->reset([
            'editingId', 'name', 'email', 'phone', 'password', 'password_confirmation',
            'selectedRoleIds', 'selectedBranchIds', 'selectedWarehouseIds', 'defaultBranchId',
            'roleSearch', 'branchSearch', 'warehouseSearch',
        ]);
        $this->isActive = true;
        $this->editing = false;
        $this->resetValidation();
    }

    private function canAssignRoles(Collection $roles): bool
    {
        $actor = auth()->user();

        if ($actor->hasRole('Super Admin')) {
            return true;
        }

        $actorPermissions = $actor->getAllPermissions()->pluck('name')->all();

        foreach ($roles as $role) {
            if ($role->name === 'Super Admin'
                || $role->permissions->contains(fn ($permission): bool => ! in_array($permission->name, $actorPermissions, true))) {
                return false;
            }
        }

        return true;
    }

    private function isManagementAdministrator(User $user): bool
    {
        return $user->hasRole('Super Admin')
            || $user->getAllPermissions()->contains(fn ($permission): bool => in_array($permission->name, [
                AppPermission::CREATE_USERS,
                AppPermission::UPDATE_USERS,
                AppPermission::DEACTIVATE_USERS,
            ], true));
    }

    private function anotherActiveAdministratorExists(int $exceptUserId): bool
    {
        return User::query()->where('is_active', true)->where('id', '!=', $exceptUserId)
            ->where(function (Builder $query): void {
                $query->whereHas('roles', fn (Builder $roles) => $roles->where('name', 'Super Admin'))
                    ->orWhereHas('roles.permissions', fn (Builder $permissions) => $permissions->whereIn('name', [
                        AppPermission::CREATE_USERS,
                        AppPermission::UPDATE_USERS,
                        AppPermission::DEACTIVATE_USERS,
                    ]))
                    ->orWhereHas('permissions', fn (Builder $permissions) => $permissions->whereIn('name', [
                        AppPermission::CREATE_USERS,
                        AppPermission::UPDATE_USERS,
                        AppPermission::DEACTIVATE_USERS,
                    ]));
            })->exists();
    }

    private function revokeDatabaseSessions(User $user): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        $table = config('session.table');
        $connection = config('session.connection');

        if (! is_string($table) || ! Schema::connection($connection)->hasTable($table)) {
            throw new \RuntimeException('The configured database session table is unavailable.');
        }

        DB::connection($connection)->table($table)->where('user_id', $user->id)->delete();
    }
};
?>

<div class="space-y-6">
    <flux:breadcrumbs>
        <flux:breadcrumbs.item href="{{ route('admin.dashboard') }}" icon="home" wire:navigate>{{ __('Admin') }}</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>{{ __('Users') }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>

    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <flux:heading size="xl" level="2">{{ __('Users') }}</flux:heading>
            <flux:text size="lg" variant="subtle">{{ __('Manage user accounts, roles and location access.') }}</flux:text>
        </div>
        @can('Create Users')
            <flux:button icon="plus" wire:click="createUser" variant="primary" size="sm">{{ __('Create User') }}</flux:button>
        @endcan
    </div>

    @if (! empty($successMessage) || session()->has('message'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-800 dark:bg-green-950 dark:text-green-200">
            {{ $successMessage ?: session('message') }}
        </div>
    @endif

    <flux:card>
        <div class="grid grid-cols-1 gap-3 border-b pb-4 md:grid-cols-2 xl:grid-cols-5">
            <flux:input placeholder="{{ __('Search name, email or phone...') }}" icon="magnifying-glass" wire:model.live.debounce.300ms="search" />
            <flux:select wire:model.live="roleFilter"><option value="">{{ __('All roles') }}</option>@foreach ($this->roles as $role)<option value="{{ $role->id }}">{{ $role->name }}</option>@endforeach</flux:select>
            <flux:select wire:model.live="branchFilter"><option value="">{{ __('All branches') }}</option>@foreach ($this->branches as $branch)<option value="{{ $branch->id }}">{{ $branch->name }}</option>@endforeach</flux:select>
            <flux:select wire:model.live="statusFilter"><option value="">{{ __('All statuses') }}</option><option value="active">{{ __('Active') }}</option><option value="inactive">{{ __('Inactive') }}</option></flux:select>
            <flux:select wire:model.live="perPage"><option value="10">10 {{ __('per page') }}</option><option value="25">25 {{ __('per page') }}</option><option value="50">50 {{ __('per page') }}</option><option value="100">100 {{ __('per page') }}</option></flux:select>
        </div>
        <div class="overflow-x-auto">
            <flux:table :paginate="$this->users">
                <flux:table.columns>
                    <flux:table.column>{{ __('Name') }}</flux:table.column><flux:table.column>{{ __('Email') }}</flux:table.column>
                    <flux:table.column>{{ __('Phone') }}</flux:table.column><flux:table.column>{{ __('Roles') }}</flux:table.column>
                    <flux:table.column>{{ __('Branches') }}</flux:table.column><flux:table.column>{{ __('Status') }}</flux:table.column>
                    <flux:table.column>{{ __('Last Login') }}</flux:table.column><flux:table.column>{{ __('Actions') }}</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($this->users as $user)
                        <flux:table.row :key="$user->id">
                            <flux:table.cell class="font-medium whitespace-nowrap">{{ $user->name }}</flux:table.cell>
                            <flux:table.cell>{{ $user->email }}</flux:table.cell><flux:table.cell>{{ $user->phone ?: '—' }}</flux:table.cell>
                            <flux:table.cell><div class="flex flex-wrap gap-1">@forelse ($user->roles as $role)<flux:badge size="sm">{{ $role->name }}</flux:badge>@empty<span>—</span>@endforelse</div></flux:table.cell>
                            <flux:table.cell><div class="flex flex-wrap gap-1">@forelse ($user->accessibleBranches as $access)<flux:badge size="sm" color="blue">{{ $access->branch->name }}</flux:badge>@empty<span>—</span>@endforelse</div></flux:table.cell>
                            <flux:table.cell><flux:badge :color="$user->is_active ? 'green' : 'zinc'">{{ $user->is_active ? __('Active') : __('Inactive') }}</flux:badge></flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">{{ $user->last_login_at?->format('M j, Y H:i') ?? '—' }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">
                                <flux:button variant="ghost" size="xs" icon="eye" :href="route('admin.users.show', $user)" wire:navigate aria-label="{{ __('View :name', ['name' => $user->name]) }}" />
                                @can('Update Users')
                                    <flux:button variant="ghost" size="xs" icon="pencil" wire:click="editUser({{ $user->id }})" aria-label="{{ __('Edit :name', ['name' => $user->name]) }}" />
                                    <flux:button variant="ghost" size="xs" icon="key" wire:click="openPasswordModal({{ $user->id }})" aria-label="{{ __('Change password for :name', ['name' => $user->name]) }}" />
                                @endcan
                                @can('Deactivate Users')
                                    @if (auth()->id() !== $user->id)
                                        <flux:button variant="ghost" size="xs" :icon="$user->is_active ? 'no-symbol' : 'check'" wire:click="confirmStatusChange({{ $user->id }})" aria-label="{{ $user->is_active ? __('Deactivate :name', ['name' => $user->name]) : __('Activate :name', ['name' => $user->name]) }}" />
                                    @endif
                                @endcan
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row><flux:table.cell colspan="8" class="py-8 text-center"><flux:icon name="inbox" class="mx-auto mb-2 h-8 w-8 text-zinc-400" /><p class="text-zinc-500">{{ __('No users found.') }}</p></flux:table.cell></flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>
    </flux:card>

    <flux:modal name="user-modal" class="w-full max-w-4xl" @close="resetForm">
        <form wire:submit="saveUser" class="space-y-6">
            <div><flux:heading size="lg">{{ $editing ? __('Edit User') : __('Create User') }}</flux:heading><flux:text class="mt-1" variant="subtle">{{ __('Set account details, roles and allowed locations.') }}</flux:text></div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <flux:field><flux:label>{{ __('Full name') }} *</flux:label><flux:input wire:model="name" autocomplete="name" /><flux:error name="name" /></flux:field>
                <flux:field><flux:label>{{ __('Email address') }} *</flux:label><flux:input wire:model="email" type="email" autocomplete="email" /><flux:error name="email" /></flux:field>
                <flux:field><flux:label>{{ __('Phone number') }}</flux:label><flux:input wire:model="phone" type="tel" autocomplete="tel" /><flux:error name="phone" /></flux:field>
                @if (! $editing)
                    <flux:field><flux:label>{{ __('Account status') }}</flux:label><flux:select wire:model="isActive"><option value="1">{{ __('Active') }}</option>@can('Deactivate Users')<option value="0">{{ __('Inactive') }}</option>@endcan</flux:select><flux:error name="isActive" /></flux:field>
                    <flux:field><flux:label>{{ __('Password') }} *</flux:label><flux:input wire:model="password" type="password" autocomplete="new-password" /><flux:error name="password" /></flux:field>
                    <flux:field><flux:label>{{ __('Confirm password') }} *</flux:label><flux:input wire:model="password_confirmation" type="password" autocomplete="new-password" /></flux:field>
                @endif
            </div>
            <section class="space-y-3">
                <div><flux:heading>{{ __('Roles') }}</flux:heading><flux:text size="sm" variant="subtle">{{ __('You may only assign roles whose permissions you are authorized to grant.') }}</flux:text></div>
                <flux:input placeholder="{{ __('Search roles...') }}" icon="magnifying-glass" wire:model.live.debounce.250ms="roleSearch" />
                <div class="grid max-h-40 grid-cols-1 gap-2 overflow-y-auto rounded-lg border p-3 sm:grid-cols-2">
                    @forelse ($this->roles as $role)<flux:checkbox wire:key="user-role-{{ $role->id }}" wire:model="selectedRoleIds" value="{{ $role->id }}" :label="$role->name" />@empty<flux:text variant="subtle">{{ __('No roles found.') }}</flux:text>@endforelse
                </div><flux:error name="selectedRoleIds" />
            </section>
            <section class="space-y-3">
                <div><flux:heading>{{ __('Branch Access') }}</flux:heading><flux:text size="sm" variant="subtle">{{ __('Choose assigned branches and one default branch.') }}</flux:text></div>
                <flux:input placeholder="{{ __('Search branches...') }}" icon="magnifying-glass" wire:model.live.debounce.250ms="branchSearch" />
                <div class="grid max-h-48 grid-cols-1 gap-2 overflow-y-auto rounded-lg border p-3 sm:grid-cols-2">
                    @forelse ($this->branches as $branch)<flux:checkbox wire:key="user-branch-{{ $branch->id }}" wire:model.live="selectedBranchIds" value="{{ $branch->id }}" :label="$branch->name.' ('.$branch->code.')'" />@empty<flux:text variant="subtle">{{ __('No branches found.') }}</flux:text>@endforelse
                </div><flux:error name="selectedBranchIds" />
                <flux:field><flux:label>{{ __('Default branch') }}</flux:label><flux:select wire:model="defaultBranchId"><option value="">{{ __('No default branch') }}</option>@foreach ($this->branches->whereIn('id', array_map('intval', $selectedBranchIds)) as $branch)<option value="{{ $branch->id }}">{{ $branch->name }}</option>@endforeach</flux:select><flux:error name="defaultBranchId" /></flux:field>
            </section>
            <section class="space-y-3">
                <div><flux:heading>{{ __('Warehouse Access') }}</flux:heading><flux:text size="sm" variant="subtle">{{ __('Warehouses are available only for selected branches.') }}</flux:text></div>
                @if (count($selectedBranchIds) === 0)
                    <flux:text size="sm" variant="subtle">{{ __('Select at least one branch to choose warehouses.') }}</flux:text>
                @else
                    <flux:input placeholder="{{ __('Search warehouses...') }}" icon="magnifying-glass" wire:model.live.debounce.250ms="warehouseSearch" />
                    <div class="grid max-h-48 grid-cols-1 gap-2 overflow-y-auto rounded-lg border p-3 sm:grid-cols-2">
                        @forelse ($this->availableWarehouses as $warehouse)<flux:checkbox wire:key="user-warehouse-{{ $warehouse->id }}" wire:model="selectedWarehouseIds" value="{{ $warehouse->id }}" :label="$warehouse->name.' ('.$warehouse->branch->name.')'" />@empty<flux:text variant="subtle">{{ __('No warehouses found for the selected branches.') }}</flux:text>@endforelse
                    </div>
                @endif
                <flux:error name="selectedWarehouseIds" />
                <flux:callout variant="warning" icon="information-circle"><flux:callout.heading>{{ __('Default warehouse unavailable') }}</flux:callout.heading><flux:callout.text>{{ __('The database schema does not store a default warehouse. Access is saved, but no default warehouse can be set.') }}</flux:callout.text></flux:callout>
            </section>
            <div class="flex gap-2 border-t border-zinc-200 pt-4 dark:border-zinc-700"><flux:spacer /><flux:modal.close><flux:button variant="ghost">{{ __('Cancel') }}</flux:button></flux:modal.close><flux:button type="submit" variant="primary" icon="check" wire:loading.attr="disabled" wire:target="saveUser"><span wire:loading.remove wire:target="saveUser">{{ $editing ? __('Save changes') : __('Create user') }}</span><span wire:loading wire:target="saveUser">{{ __('Saving...') }}</span></flux:button></div>
        </form>
    </flux:modal>

    <flux:modal name="user-status-modal" class="md:min-w-[28rem]">
        <form wire:submit="updateUserStatus" class="space-y-6">
            <div><flux:heading size="lg">{{ $statusChangeToActive ? __('Activate User') : __('Deactivate User') }}</flux:heading><flux:text class="mt-2">{{ $statusChangeToActive ? __('Reactivate :name and allow them to sign in?', ['name' => $statusChangeName]) : __('Deactivate :name? Their sessions will be revoked where supported.', ['name' => $statusChangeName]) }}</flux:text><flux:error name="statusChangeId" /></div>
            <div class="flex gap-2"><flux:spacer /><flux:modal.close><flux:button variant="ghost">{{ __('Cancel') }}</flux:button></flux:modal.close><flux:button type="submit" :variant="$statusChangeToActive ? 'primary' : 'danger'" wire:loading.attr="disabled" wire:target="updateUserStatus">{{ $statusChangeToActive ? __('Activate') : __('Deactivate') }}</flux:button></div>
        </form>
    </flux:modal>

    <flux:modal name="user-password-modal" class="md:min-w-[28rem]">
        <form wire:submit="updatePassword" class="space-y-6">
            <div><flux:heading size="lg">{{ __('Change Password') }}</flux:heading><flux:text class="mt-1" variant="subtle">{{ __('Set a new password for :name.', ['name' => $passwordUserName]) }}</flux:text></div>
            <flux:field><flux:label>{{ __('New password') }}</flux:label><flux:input wire:model="passwordChange" type="password" autocomplete="new-password" /><flux:error name="passwordChange" /></flux:field>
            <flux:field><flux:label>{{ __('Confirm new password') }}</flux:label><flux:input wire:model="passwordChange_confirmation" type="password" autocomplete="new-password" /></flux:field>
            <div class="flex gap-2"><flux:spacer /><flux:modal.close><flux:button variant="ghost">{{ __('Cancel') }}</flux:button></flux:modal.close><flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="updatePassword">{{ __('Update password') }}</flux:button></div>
        </form>
    </flux:modal>
</div>
