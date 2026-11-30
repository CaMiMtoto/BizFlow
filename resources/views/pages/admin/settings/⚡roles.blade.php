<?php

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

new class extends Component
{
    #[\Livewire\Attributes\Url]
    public string $sortBy = 'created_at';

    #[\Livewire\Attributes\Url]
    public string $sortDirection = 'desc';

    public bool $editing = false;

    public $permissions;

    public string $name = '';

    public array $selectedPermissions = [];

    public $editingId = null;

    public ?int $deletingId = null;

    public string $successMessage = '';

    public int $perPage = 10;

    public string $search = '';

    protected $listeners = ['delete' => 'delete'];

    public function mount(): void
    {
        $this->permissions = Permission::latest()->get();
        $this->successMessage = session('message', '');
    }

    public function sort($column): void
    {
        $this->sortBy = $column;
        $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
    }

    #[Computed]
    public function roles(): LengthAwarePaginator
    {
        return Role::query()
            ->withCount(['permissions', 'users'])
            ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
            ->orderBy($this->sortBy, $this->sortDirection)
            ->paginate($this->perPage);
    }

    protected function rules(): array
    {
        $uniqueRule = Rule::unique('roles', 'name');
        if ($this->editingId) {
            $uniqueRule = $uniqueRule->ignore($this->editingId);
        }

        return [
            'name' => ['required', 'string', 'max:255', $uniqueRule],
            'selectedPermissions' => ['required', 'array', 'min:1'],
            'selectedPermissions.*' => ['integer', 'exists:permissions,id'],
        ];
    }

    protected function messages(): array
    {
        return [
            'selectedPermissions.required' => 'Select at least one permission.',
            'selectedPermissions.min' => 'Select at least one permission.',
        ];
    }

    public function create(): void
    {
        $this->resetForm();
        $this->openModal();
        $this->editing = false;
    }

    public function openModal(): void
    {
        $this->modal('role-modal')->show();
    }

    public function closeModal(): void
    {
        $this->resetForm();
        $this->modal('role-modal')->close();
        $this->editing = false;
        $this->editingId = null;
    }

    public function editRole(int $id): void
    {
        $role = Role::query()->findOrFail($id);
        $this->resetValidation();
        $this->editing = true;
        $this->editingId = $role->id;
        $this->name = $role->name;
        $this->selectedPermissions = $role->permissions->pluck('id')->toArray();
        $this->openModal();
    }

    public function saveRole(): void
    {
        $this->validate();
        DB::beginTransaction();
        if ($this->editingId) {
            $role = Role::findOrFail($this->editingId);
            $role->name = $this->name;
            $role->save();
        } else {
            $role = Role::create(['name' => $this->name]);
        }
        $role->permissions()->sync($this->selectedPermissions);
        DB::commit();

        $this->successMessage = 'Role saved successfully.';
        session()->flash('message', $this->successMessage);
        $this->closeModal();
    }

    public function confirmDelete(int $id): void
    {
        $this->deletingId = $id;
        $this->modal('delete-role')->show();
    }

    public function delete(): void
    {
        if (! $this->deletingId) {
            return;
        }

        $role = Role::findOrFail($this->deletingId);
        $role->delete();

        $this->deletingId = null;
        $this->successMessage = 'Role deleted.';
        session()->flash('message', $this->successMessage);
        $this->modal('delete-role')->close();
    }

    public function resetForm(): void
    {
        $this->name = '';
        $this->selectedPermissions = [];
        $this->editingId = null;
        $this->showForm = false;
        $this->resetValidation();
    }
};
?>

<div class="space-y-6">
    <flux:breadcrumbs>
        <flux:breadcrumbs.item href="{{ route('admin.dashboard') }}" icon="home">{{ __('Admin') }}</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>{{ __('Roles') }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>

    <div class="flex items-center justify-between">
        <div>
            <flux:heading size="xl" level="2">{{ __('Roles') }}</flux:heading>
            <flux:text size="lg" variant="subtle">{{ __('Manage application roles and their permissions.') }}</flux:text>
        </div>
        <flux:button icon="plus" wire:click="create" variant="primary" size="sm">
            {{ __('Add Role') }}
        </flux:button>
    </div>

    @if (! empty($successMessage) || session()->has('message'))
        <div class="px-4 py-3 bg-green-50 border border-green-200 text-green-800 rounded-lg text-sm">
            {{ $successMessage ?: session('message') }}
        </div>
    @endif

    <flux:card>
        <div class="flex items-center justify-between gap-4 pb-4 border-b">
            <div class="w-24 shrink-0">
                <flux:select wire:model.live="perPage" placeholder="Per page">
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </flux:select>
            </div>
            <div class="w-1/2">
                <flux:input placeholder="Search roles..." icon="magnifying-glass" wire:model.live.debounce.300ms="search" />
            </div>
        </div>
        <flux:table :paginate="$this->roles">
            <flux:table.columns>
                <flux:table.column sortable :sorted="$sortBy === 'created_at'" :direction="$sortDirection"
                                   wire:click="sort('created_at')">Date
                </flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'name'" :direction="$sortDirection"
                                   wire:click="sort('name')">Name
                </flux:table.column>
                <flux:table.column>Permissions</flux:table.column>
                <flux:table.column>Users</flux:table.column>
                <flux:table.column>Actions</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->roles as $item)
                    <flux:table.row :key="$item->id">
                        <flux:table.cell>{{$item->created_at}}</flux:table.cell>
                        <flux:table.cell class="whitespace-nowrap">{{ $item->name }}</flux:table.cell>
                        <flux:table.cell class="whitespace-nowrap">{{ $item->permissions_count }}</flux:table.cell>
                        <flux:table.cell class="whitespace-nowrap">{{ $item->users_count }}</flux:table.cell>
                        <flux:table.cell class="whitespace-nowrap">
                            <flux:button variant="ghost" size="xs" icon="pencil"
                                         wire:click="editRole({{ $item->id }})"></flux:button>
                            <flux:button variant="ghost" size="xs" icon="trash"
                                         wire:click="confirmDelete({{ $item->id }})"></flux:button>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="5" class="text-center py-8">
                            <flux:icon name="inbox" class="h-8 w-8 mx-auto text-gray-400 mb-2"/>
                            <p class="text-gray-500">{{ __('No roles found.') }}</p>
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </flux:card>

    {{-- Modal for create/edit using Tailwind/Flux-style UI --}}

    <flux:modal name="role-modal" class="w-full md:w-[42rem]" @close="closeModal">
        <form wire:submit="saveRole" class="space-y-6">
            <div>
                <flux:heading size="lg">
                    {{$this->editing ? 'Edit Role' : 'Create Role'}}
                </flux:heading>
                <flux:text class="mt-1" variant="subtle">
                    {{$this->editing ? 'Update your role details.' : 'Fill in the details to create a new role.'}}
                </flux:text>
            </div>

            <flux:field>
                <flux:label>Name <span class="text-red-500">*</span></flux:label>
                <flux:input wire:model="name" type="text" placeholder="e.g. Manager"/>
                <flux:error name="name"/>
            </flux:field>

            <div class="space-y-2">
                <div>
                    <flux:heading>Permissions <span class="text-red-500">*</span></flux:heading>
                    <flux:text size="sm" variant="subtle">Select at least one permission for this role.</flux:text>
                </div>

                <div class="max-h-80 overflow-y-auto rounded-lg border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800/50">
                    <div class="grid grid-cols-1 gap-x-6 gap-y-3 sm:grid-cols-2">
                        @forelse($permissions as $permission)
                            <flux:checkbox wire:key="permission-{{ $permission->id }}" wire:model="selectedPermissions"
                                           value="{{ $permission->id }}"
                                           :label="$permission->description ?: $permission->name"/>
                        @empty
                            <flux:text variant="subtle" class="sm:col-span-2">No permissions available.</flux:text>
                        @endforelse
                    </div>
                </div>

                <flux:error name="selectedPermissions"/>
            </div>

            <div class="flex gap-2 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                <flux:spacer/>
                <flux:modal.close>
                    <flux:button variant="ghost">Close</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary" icon="check">
                    {{ $this->editing ? 'Save changes' : 'Create role' }}
                </flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="delete-role" class="md:min-w-[28rem]">
        <form wire:submit="delete" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Delete Role') }}</flux:heading>
                <flux:text class="mt-2">
                    {{ __('Are you sure you want to delete the role') }}
                    <strong>"{{ Role::find($deletingId)?->name }}"</strong>?
                    {{ __('This action cannot be undone.') }}
                </flux:text>
            </div>
            <div class="flex gap-2">
                <flux:spacer/>
                <flux:modal.close>
                    <flux:button size="sm" variant="ghost">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button size="sm" type="submit" variant="danger">{{ __('Delete Role') }}</flux:button>
            </div>
        </form>
    </flux:modal>

</div>
