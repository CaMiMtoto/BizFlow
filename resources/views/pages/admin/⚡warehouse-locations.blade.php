<?php

use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    #[Url]
    public string $sortBy = 'created_at';

    #[Url]
    public string $sortDirection = 'desc';

    public bool $editing = false;

    public ?int $editingId = null;

    public ?int $deletingId = null;

    public string $deletingLocationName = '';

    public string $successMessage = '';

    public int $perPage = 10;

    public string $search = '';

    public ?int $warehouseId = null;

    public ?int $parentId = null;

    public string $code = '';

    public string $name = '';

    public string $locationType = 'section';

    public string $status = 'active';

    protected function rules(): array
    {
        return [
            'warehouseId' => [
                'required',
                'integer',
                'exists:warehouses,id',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($this->editingId === null || ! is_numeric($value)) {
                        return;
                    }

                    $isChangingWarehouse = WarehouseLocation::query()
                        ->whereKey($this->editingId)
                        ->where('warehouse_id', '!=', (int) $value)
                        ->exists();

                    if ($isChangingWarehouse && WarehouseLocation::query()->where('parent_id', $this->editingId)->exists()) {
                        $fail('Locations with child locations cannot be moved to another warehouse.');
                    }
                },
            ],
            'parentId' => [
                'nullable',
                'integer',
                Rule::exists('warehouse_locations', 'id')->where('warehouse_id', $this->warehouseId),
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value === null || $this->editingId === null || ! is_numeric($value)) {
                        return;
                    }

                    $locationId = (int) $value;
                    $visitedLocationIds = [];

                    while ($locationId !== 0 && ! in_array($locationId, $visitedLocationIds, true)) {
                        if ($locationId === $this->editingId) {
                            $fail('A location cannot be nested under itself or one of its descendants.');

                            return;
                        }

                        $visitedLocationIds[] = $locationId;
                        $locationId = WarehouseLocation::query()
                            ->where('warehouse_id', $this->warehouseId)
                            ->whereKey($locationId)
                            ->value('parent_id');

                        if ($locationId === null) {
                            return;
                        }

                        $locationId = (int) $locationId;
                    }
                },
            ],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('warehouse_locations', 'code')->where('warehouse_id', $this->warehouseId)->ignore($this->editingId),
            ],
            'name' => ['required', 'string', 'max:191'],
            'locationType' => ['required', 'string', Rule::in(['section', 'rack', 'shelf', 'bin'])],
            'status' => ['required', 'string', Rule::in(['active', 'inactive'])],
        ];
    }

    public function updatedWarehouseId(): void
    {
        $this->parentId = null;
        $this->resetValidation('parentId');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    public function sort(string $column): void
    {
        if (! in_array($column, ['created_at', 'warehouse_id', 'parent_id', 'code', 'name', 'location_type', 'status'], true)) {
            return;
        }

        $this->sortDirection = $this->sortBy === $column && $this->sortDirection === 'asc' ? 'desc' : 'asc';
        $this->sortBy = $column;
        $this->resetPage();
    }

    #[Computed]
    public function locations(): LengthAwarePaginator
    {
        $sortBy = in_array($this->sortBy, ['created_at', 'warehouse_id', 'parent_id', 'code', 'name', 'location_type', 'status'], true)
            ? $this->sortBy
            : 'created_at';
        $sortDirection = in_array($this->sortDirection, ['asc', 'desc'], true) ? $this->sortDirection : 'desc';
        $perPage = in_array($this->perPage, [10, 25, 50, 100], true) ? $this->perPage : 10;

        return WarehouseLocation::query()
            ->with(['warehouse.branch.company', 'parent'])
            ->when($this->search !== '', function (Builder $query): void {
                $query->where(function (Builder $query): void {
                    $query->where('code', 'like', "%{$this->search}%")
                        ->orWhere('name', 'like', "%{$this->search}%")
                        ->orWhereHas('warehouse', function (Builder $query): void {
                            $query->where('name', 'like', "%{$this->search}%");
                        });
                });
            })
            ->orderBy($sortBy, $sortDirection)
            ->paginate($perPage);
    }

    #[Computed]
    public function warehouseOptions(): Collection
    {
        return Warehouse::query()
            ->with('branch.company')
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function parentOptions(): Collection
    {
        if ($this->warehouseId === null) {
            return new Collection();
        }

        return WarehouseLocation::query()
            ->where('warehouse_id', $this->warehouseId)
            ->when($this->editingId !== null, fn (Builder $query) => $query->where('id', '!=', $this->editingId))
            ->orderBy('code')
            ->get();
    }

    public function create(): void
    {
        $this->resetForm();
        $this->editing = false;
        $this->openModal();
    }

    public function openModal(): void
    {
        $this->modal('warehouse-location-modal')->show();
    }

    public function closeModal(): void
    {
        $this->resetForm();
        $this->editing = false;
        $this->modal('warehouse-location-modal')->close();
    }

    public function editLocation(int $id): void
    {
        $location = WarehouseLocation::query()->findOrFail($id);
        $this->resetValidation();
        $this->editing = true;
        $this->editingId = $location->id;
        $this->warehouseId = $location->warehouse_id;
        $this->parentId = $location->parent_id;
        $this->code = $location->code;
        $this->name = $location->name;
        $this->locationType = $location->location_type;
        $this->status = $location->status;
        $this->openModal();
    }

    public function saveLocation(): void
    {
        $validated = $this->validate();

        $attributes = [
            'warehouse_id' => $validated['warehouseId'],
            'parent_id' => $validated['parentId'],
            'code' => $validated['code'],
            'name' => $validated['name'],
            'location_type' => $validated['locationType'],
            'status' => $validated['status'],
        ];

        if ($this->editingId !== null) {
            WarehouseLocation::query()->findOrFail($this->editingId)->update($attributes);
            $this->successMessage = 'Warehouse location updated successfully.';
        } else {
            WarehouseLocation::query()->create($attributes);
            $this->successMessage = 'Warehouse location created successfully.';
        }

        session()->flash('message', $this->successMessage);
        $this->closeModal();
        $this->resetPage();
    }

    public function confirmDelete(int $id): void
    {
        $location = WarehouseLocation::query()->findOrFail($id);
        $this->deletingId = $location->id;
        $this->deletingLocationName = $location->name;
        $this->resetValidation();
        $this->modal('delete-warehouse-location')->show();
    }

    public function deleteLocation(): void
    {
        if ($this->deletingId === null) {
            return;
        }

        $location = WarehouseLocation::query()->findOrFail($this->deletingId);

        try {
            $location->delete();
        } catch (QueryException) {
            $this->addError('delete', 'Locations with dependent child locations cannot be deleted.');

            return;
        }

        $this->deletingId = null;
        $this->deletingLocationName = '';
        $this->successMessage = 'Warehouse location deleted successfully.';
        session()->flash('message', $this->successMessage);
        $this->modal('delete-warehouse-location')->close();
        $this->resetPage();
    }

    public function resetForm(): void
    {
        $this->warehouseId = null;
        $this->parentId = null;
        $this->code = '';
        $this->name = '';
        $this->locationType = 'section';
        $this->status = 'active';
        $this->editingId = null;
        $this->resetValidation();
    }
};
?>

<div class="space-y-6">
    <flux:breadcrumbs>
        <flux:breadcrumbs.item href="{{ route('admin.dashboard') }}" icon="home" wire:navigate>{{ __('Admin') }}</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>{{ __('Warehouse Locations') }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>

    <div class="flex items-center justify-between gap-4">
        <div>
            <flux:heading size="xl" level="2">{{ __('Warehouse Locations') }}</flux:heading>
            <flux:text size="lg" variant="subtle">{{ __('Organize warehouses into sections, racks, shelves, and bins.') }}</flux:text>
        </div>
        <flux:button icon="plus" wire:click="create" variant="primary" size="sm">
            {{ __('Add Location') }}
        </flux:button>
    </div>

    @if (! empty($successMessage) || session()->has('message'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-800 dark:bg-green-950 dark:text-green-200">
            {{ $successMessage ?: session('message') }}
        </div>
    @endif

    <flux:card>
        <div class="flex items-center justify-between gap-4 border-b pb-4">
            <div class="w-24 shrink-0">
                <flux:select wire:model.live="perPage" placeholder="Per page">
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </flux:select>
            </div>
            <div class="w-1/2">
                <flux:input placeholder="Search locations..." icon="magnifying-glass" wire:model.live.debounce.300ms="search" />
            </div>
        </div>

        <flux:table :paginate="$this->locations">
            <flux:table.columns>
                <flux:table.column sortable :sorted="$sortBy === 'created_at'" :direction="$sortDirection" wire:click="sort('created_at')">
                    {{ __('Created') }}
                </flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'warehouse_id'" :direction="$sortDirection" wire:click="sort('warehouse_id')">
                    {{ __('Warehouse') }}
                </flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'parent_id'" :direction="$sortDirection" wire:click="sort('parent_id')">
                    {{ __('Parent Location') }}
                </flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'code'" :direction="$sortDirection" wire:click="sort('code')">
                    {{ __('Code') }}
                </flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'name'" :direction="$sortDirection" wire:click="sort('name')">
                    {{ __('Location') }}
                </flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'location_type'" :direction="$sortDirection" wire:click="sort('location_type')">
                    {{ __('Type') }}
                </flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'status'" :direction="$sortDirection" wire:click="sort('status')">
                    {{ __('Status') }}
                </flux:table.column>
                <flux:table.column>{{ __('Actions') }}</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->locations as $location)
                    <flux:table.row :key="$location->id">
                        <flux:table.cell class="whitespace-nowrap">{{ $location->created_at?->format('M j, Y') }}</flux:table.cell>
                        <flux:table.cell>{{ $location->warehouse->name }}</flux:table.cell>
                        <flux:table.cell>{{ $location->parent?->name ?: '—' }}</flux:table.cell>
                        <flux:table.cell class="whitespace-nowrap">{{ $location->code }}</flux:table.cell>
                        <flux:table.cell>{{ $location->name }}</flux:table.cell>
                        <flux:table.cell>{{ ucfirst($location->location_type) }}</flux:table.cell>
                        <flux:table.cell>
                            <flux:badge :color="$location->status === 'active' ? 'green' : 'zinc'">{{ ucfirst($location->status) }}</flux:badge>
                        </flux:table.cell>
                        <flux:table.cell class="whitespace-nowrap">
                            <flux:button variant="ghost" size="xs" icon="pencil" wire:click="editLocation({{ $location->id }})" aria-label="Edit {{ $location->name }}" />
                            <flux:button variant="ghost" size="xs" icon="trash" wire:click="confirmDelete({{ $location->id }})" aria-label="Delete {{ $location->name }}" />
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="8" class="py-8 text-center">
                            <flux:icon name="inbox" class="mx-auto mb-2 h-8 w-8 text-zinc-400" />
                            <p class="text-zinc-500">{{ __('No warehouse locations found.') }}</p>
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </flux:card>

    <flux:modal name="warehouse-location-modal" class="w-full md:w-[42rem]" @close="closeModal">
        <form wire:submit="saveLocation" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ $editing ? __('Edit Warehouse Location') : __('Create Warehouse Location') }}</flux:heading>
                <flux:text class="mt-1" variant="subtle">
                    {{ $editing ? __('Update the location details.') : __('Enter the details for the new warehouse location.') }}
                </flux:text>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <flux:field class="sm:col-span-2">
                    <flux:label>{{ __('Warehouse') }} <span class="text-red-500">*</span></flux:label>
                    <flux:select wire:model.live="warehouseId" placeholder="Select a warehouse">
                        <option value="">{{ __('Select a warehouse') }}</option>
                        @foreach ($this->warehouseOptions as $warehouse)
                            <option wire:key="warehouse-option-{{ $warehouse->id }}" value="{{ $warehouse->id }}">
                                {{ $warehouse->branch->company->name }} — {{ $warehouse->branch->name }} — {{ $warehouse->name }}
                            </option>
                        @endforeach
                    </flux:select>
                    <flux:error name="warehouseId" />
                </flux:field>
                <flux:field class="sm:col-span-2">
                    <flux:label>{{ __('Parent Location') }}</flux:label>
                    <flux:select wire:model="parentId" placeholder="Select a parent location">
                        <option value="">{{ __('None (top-level location)') }}</option>
                        @foreach ($this->parentOptions as $parentLocation)
                            <option wire:key="parent-option-{{ $parentLocation->id }}" value="{{ $parentLocation->id }}">
                                {{ $parentLocation->code }} — {{ $parentLocation->name }}
                            </option>
                        @endforeach
                    </flux:select>
                    <flux:error name="parentId" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('Code') }} <span class="text-red-500">*</span></flux:label>
                    <flux:input wire:model="code" type="text" maxlength="50" />
                    <flux:error name="code" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('Name') }} <span class="text-red-500">*</span></flux:label>
                    <flux:input wire:model="name" type="text" maxlength="191" />
                    <flux:error name="name" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('Type') }} <span class="text-red-500">*</span></flux:label>
                    <flux:select wire:model="locationType">
                        <option value="section">{{ __('Section') }}</option>
                        <option value="rack">{{ __('Rack') }}</option>
                        <option value="shelf">{{ __('Shelf') }}</option>
                        <option value="bin">{{ __('Bin') }}</option>
                    </flux:select>
                    <flux:error name="locationType" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('Status') }} <span class="text-red-500">*</span></flux:label>
                    <flux:select wire:model="status">
                        <option value="active">{{ __('Active') }}</option>
                        <option value="inactive">{{ __('Inactive') }}</option>
                    </flux:select>
                    <flux:error name="status" />
                </flux:field>
            </div>

            <div class="flex gap-2 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                <flux:spacer />
                <flux:modal.close>
                    <flux:button variant="ghost">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary" icon="check">
                    {{ $editing ? __('Save changes') : __('Create location') }}
                </flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="delete-warehouse-location" class="md:min-w-[28rem]">
        <form wire:submit="deleteLocation" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Delete Warehouse Location') }}</flux:heading>
                <flux:text class="mt-2">
                    {{ __('Are you sure you want to delete the location') }}
                    <strong>"{{ $deletingLocationName }}"</strong>?
                    {{ __('This action cannot be undone.') }}
                </flux:text>
                <flux:error name="delete" />
            </div>
            <div class="flex gap-2">
                <flux:spacer />
                <flux:modal.close>
                    <flux:button size="sm" variant="ghost">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button size="sm" type="submit" variant="danger">{{ __('Delete Location') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>