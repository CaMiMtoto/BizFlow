<?php

use Livewire\Attributes\Layout;
use Livewire\Component;
use Spatie\Permission\Models\Permission;

new #[Layout('layouts::app', ['title' => 'Permissions'])]
class extends Component
{
    public string $sortBy = 'name';

    public string $sortDirection = 'asc';

    public string $search = '';

    /**
     * Get paginated permissions for display.
     */
    #[\Livewire\Attributes\Computed]
    public function permissions()
    {
        return Permission::when($this->search, function ($query) {
            $query->where('name', 'like', '%'.$this->search.'%');
        })
            ->orderBy($this->sortBy, $this->sortDirection)
            ->paginate(15);
    }

    /**
     * Sort permissions by the given column.
     */
    public function sort(string $column): void
    {
        if (in_array($column, ['name', 'guard_name', 'created_at'])) {
            $this->sortDirection = $this->sortBy === $column && $this->sortDirection === 'asc' ? 'desc' : 'asc';
            $this->sortBy = $column;
        }
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->sortBy = 'name';
        $this->sortDirection = 'asc';
    }
};
?>

<div class="space-y-6">
    <flux:breadcrumbs>
        <flux:breadcrumbs.item href="{{ route('admin.dashboard') }}"
                               icon="home">{{ __('Admin') }}</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>{{ __('Permissions') }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>

    <flux:heading size="xl" level="2">{{ __('Permissions') }}</flux:heading>
    <flux:text size="lg" variant="subtle">{{ __('Manage application permissions and access controls.') }}</flux:text>

    {{-- Active Filters Indicator --}}
    @if($search || $sortBy !== 'name')
        <div class="flex items-center gap-2 p-3 bg-indigo-50 border border-indigo-200 rounded-lg">
            <flux:icon name="funnel" class="h-4 w-4 text-indigo-500" />
            <flux:text size="sm" class="text-indigo-700">
                @if($search)
                    Searching: <strong>"{{ $search }}"</strong>
                    @if($sortBy !== 'name') · @endif
                @endif
                @if($sortBy !== 'name')
                    Sorted by: <strong>{{ ucfirst(str_replace('_', ' ', $sortBy)) }}</strong> ({{ $sortDirection === 'asc' ? 'Ascending' : 'Descending' }})
                @endif
            </flux:text>
            <flux:button variant="ghost" size="sm" wire:click="clearFilters" class="ml-auto">
                Clear
            </flux:button>
        </div>
    @endif

    <flux:card>
        <div class="p-4 border-b">
            <flux:input placeholder="Search permissions..." icon="magnifying-glass" wire:model.live.debounce.300ms="search" />
        </div>
        <flux:table>
            <flux:table.columns>
                <flux:table.column
                    sortable
                    :sorted="$sortBy === 'name'"
                    :direction="$sortDirection"
                    wire:click="sort('name')"
                >{{ __('Permission') }}</flux:table.column>
                <flux:table.column
                    sortable
                    :sorted="$sortBy === 'guard_name'"
                    :direction="$sortDirection"
                    wire:click="sort('guard_name')"
                >{{ __('Guard') }}</flux:table.column>
                <flux:table.column>{{ __('Roles') }}</flux:table.column>
                <flux:table.column>{{ __('Description') }}</flux:table.column>
                <flux:table.column
                    sortable
                    :sorted="$sortBy === 'created_at'"
                    :direction="$sortDirection"
                    wire:click="sort('created_at')"
                >{{ __('Created') }}</flux:table.column>
            </flux:table.columns>

            @forelse($this->permissions as $permission)
                <flux:table.row>
                    <flux:table.cell>
                        <div class="flex items-center gap-2">
                            <flux:icon name="key" class="h-4 w-4 text-gray-400"/>
                            <span class="font-medium">{{ $permission->name }}</span>
                        </div>
                    </flux:table.cell>
                    <flux:table.cell>
                        <flux:badge variant="outline">{{ $permission->guard_name }}</flux:badge>
                    </flux:table.cell>
                    <flux:table.cell>
                        <flux:badge color="blue">{{ $permission->roles()->count() }}</flux:badge>
                    </flux:table.cell>
                    <flux:table.cell>{{ $permission->description ?? '—' }}</flux:table.cell>
                    <flux:table.cell>
                        {{ $permission->created_at->format('M d, Y H:i') }}
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="5" class="text-center py-8">
                        <flux:icon name="inbox" class="h-8 w-8 mx-auto text-gray-400 mb-2"/>
                        <p class="text-gray-500">{{ __('No permissions found.') }}</p>
                    </flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table>

        {{ $this->permissions->links() }}
    </flux:card>
</div>
