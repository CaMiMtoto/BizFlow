<?php

use App\Models\Branch;
use App\Models\Warehouse;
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

    public string $deletingWarehouseName = '';

    public string $successMessage = '';

    public int $perPage = 10;

    public string $search = '';

    public ?int $branchId = null;

    public string $code = '';

    public string $name = '';

    public ?string $description = null;

    public string $status = 'active';

    protected function rules(): array
    {
        return [
            'branchId' => ['required', 'integer', 'exists:branches,id'],
            'code' => ['required', 'string', 'max:30', Rule::unique('warehouses', 'code')->where('branch_id', $this->branchId)->ignore($this->editingId)],
            'name' => ['required', 'string', 'max:191'],
            'description' => ['nullable', 'string'],
            'status' => ['required', 'string', Rule::in(['active', 'inactive'])],
        ];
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
        if (! in_array($column, ['created_at', 'branch_id', 'code', 'name', 'status'], true)) {
            return;
        }

        $this->sortDirection = $this->sortBy === $column && $this->sortDirection === 'asc' ? 'desc' : 'asc';
        $this->sortBy = $column;
        $this->resetPage();
    }

    #[Computed]
    public function warehouses(): LengthAwarePaginator
    {
        $sortBy = in_array($this->sortBy, ['created_at', 'branch_id', 'code', 'name', 'status'], true)
            ? $this->sortBy
            : 'created_at';
        $sortDirection = in_array($this->sortDirection, ['asc', 'desc'], true) ? $this->sortDirection : 'desc';
        $perPage = in_array($this->perPage, [10, 25, 50, 100], true) ? $this->perPage : 10;

        return Warehouse::query()
            ->with('branch.company')
            ->when($this->search !== '', function (Builder $query): void {
                $query->where(function (Builder $query): void {
                    $query->where('code', 'like', "%{$this->search}%")
                        ->orWhere('name', 'like', "%{$this->search}%")
                        ->orWhereHas('branch', function (Builder $query): void {
                            $query->where('name', 'like', "%{$this->search}%");
                        });
                });
            })
            ->orderBy($sortBy, $sortDirection)
            ->paginate($perPage);
    }

    #[Computed]
    public function branchOptions(): Collection
    {
        return Branch::query()
            ->with('company')
            ->orderBy('company_id')
            ->orderBy('name')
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
        $this->modal('warehouse-modal')->show();
    }

    public function closeModal(): void
    {
        $this->resetForm();
        $this->editing = false;
        $this->modal('warehouse-modal')->close();
    }

    public function editWarehouse(int $id): void
    {
        $warehouse = Warehouse::query()->findOrFail($id);
        $this->resetValidation();
        $this->editing = true;
        $this->editingId = $warehouse->id;
        $this->branchId = $warehouse->branch_id;
        $this->code = $warehouse->code;
        $this->name = $warehouse->name;
        $this->description = $warehouse->description;
        $this->status = $warehouse->status;
        $this->openModal();
    }

    public function saveWarehouse(): void
    {
        $this->normalizeOptionalFields();
        $validated = $this->validate();

        $attributes = [
            'branch_id' => $validated['branchId'],
            'code' => $validated['code'],
            'name' => $validated['name'],
            'description' => $validated['description'],
            'status' => $validated['status'],
        ];

        if ($this->editingId !== null) {
            Warehouse::query()->findOrFail($this->editingId)->update($attributes);
            $this->successMessage = 'Warehouse updated successfully.';
        } else {
            Warehouse::query()->create($attributes);
            $this->successMessage = 'Warehouse created successfully.';
        }

        session()->flash('message', $this->successMessage);
        $this->closeModal();
        $this->resetPage();
    }

    public function confirmDelete(int $id): void
    {
        $warehouse = Warehouse::query()->findOrFail($id);
        $this->deletingId = $warehouse->id;
        $this->deletingWarehouseName = $warehouse->name;
        $this->resetValidation();
        $this->modal('delete-warehouse')->show();
    }

    public function deleteWarehouse(): void
    {
        if ($this->deletingId === null) {
            return;
        }

        $warehouse = Warehouse::query()->findOrFail($this->deletingId);

        try {
            $warehouse->delete();
        } catch (QueryException) {
            $this->addError('delete', 'Warehouses with dependent locations cannot be deleted.');

            return;
        }

        $this->deletingId = null;
        $this->deletingWarehouseName = '';
        $this->successMessage = 'Warehouse deleted successfully.';
        session()->flash('message', $this->successMessage);
        $this->modal('delete-warehouse')->close();
        $this->resetPage();
    }

    public function resetForm(): void
    {
        $this->branchId = null;
        $this->code = '';
        $this->name = '';
        $this->description = null;
        $this->status = 'active';
        $this->editingId = null;
        $this->resetValidation();
    }

    protected function normalizeOptionalFields(): void
    {
        if ($this->description !== null) {
            $this->description = trim($this->description);

            if ($this->description === '') {
                $this->description = null;
            }
        }
    }
};
?>

<div class="space-y-6">
    <flux:breadcrumbs>
        <flux:breadcrumbs.item href="{{ route('admin.dashboard') }}" icon="home" wire:navigate>{{ __('Admin') }}</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>{{ __('Warehouses') }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>

    <div class="flex items-center justify-between gap-4">
        <div>
            <flux:heading size="xl" level="2">{{ __('Warehouses') }}</flux:heading>
            <flux:text size="lg" variant="subtle">{{ __('Manage warehouses across company branches.') }}</flux:text>
        </div>
        <flux:button icon="plus" wire:click="create" variant="primary" size="sm">
            {{ __('Add Warehouse') }}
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
                <flux:input placeholder="Search warehouses..." icon="magnifying-glass" wire:model.live.debounce.300ms="search" />
            </div>
        </div>

        <flux:table :paginate="$this->warehouses">
            <flux:table.columns>
                <flux:table.column sortable :sorted="$sortBy === 'created_at'" :direction="$sortDirection" wire:click="sort('created_at')">
                    {{ __('Created') }}
                </flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'branch_id'" :direction="$sortDirection" wire:click="sort('branch_id')">
                    {{ __('Branch') }}
                </flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'code'" :direction="$sortDirection" wire:click="sort('code')">
                    {{ __('Code') }}
                </flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'name'" :direction="$sortDirection" wire:click="sort('name')">
                    {{ __('Warehouse') }}
                </flux:table.column>
                <flux:table.column>{{ __('Description') }}</flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'status'" :direction="$sortDirection" wire:click="sort('status')">
                    {{ __('Status') }}
                </flux:table.column>
                <flux:table.column>{{ __('Actions') }}</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->warehouses as $warehouse)
                    <flux:table.row :key="$warehouse->id">
                        <flux:table.cell class="whitespace-nowrap">{{ $warehouse->created_at?->format('M j, Y') }}</flux:table.cell>
                        <flux:table.cell>{{ $warehouse->branch->company->name }} — {{ $warehouse->branch->name }}</flux:table.cell>
                        <flux:table.cell class="whitespace-nowrap">{{ $warehouse->code }}</flux:table.cell>
                        <flux:table.cell>{{ $warehouse->name }}</flux:table.cell>
                        <flux:table.cell>{{ $warehouse->description ?: '—' }}</flux:table.cell>
                        <flux:table.cell>
                            <flux:badge :color="$warehouse->status === 'active' ? 'green' : 'zinc'">{{ ucfirst($warehouse->status) }}</flux:badge>
                        </flux:table.cell>
                        <flux:table.cell class="whitespace-nowrap">
                            <flux:button variant="ghost" size="xs" icon="pencil" wire:click="editWarehouse({{ $warehouse->id }})" aria-label="Edit {{ $warehouse->name }}" />
                            <flux:button variant="ghost" size="xs" icon="trash" wire:click="confirmDelete({{ $warehouse->id }})" aria-label="Delete {{ $warehouse->name }}" />
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="7" class="py-8 text-center">
                            <flux:icon name="inbox" class="mx-auto mb-2 h-8 w-8 text-zinc-400" />
                            <p class="text-zinc-500">{{ __('No warehouses found.') }}</p>
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </flux:card>

    <flux:modal name="warehouse-modal" class="w-full md:w-[42rem]" @close="closeModal">
        <form wire:submit="saveWarehouse" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ $editing ? __('Edit Warehouse') : __('Create Warehouse') }}</flux:heading>
                <flux:text class="mt-1" variant="subtle">
                    {{ $editing ? __('Update the warehouse details.') : __('Enter the details for the new warehouse.') }}
                </flux:text>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <flux:field class="sm:col-span-2">
                    <flux:label>{{ __('Branch') }} <span class="text-red-500">*</span></flux:label>
                    <flux:select wire:model="branchId" placeholder="Select a branch">
                        <option value="">{{ __('Select a branch') }}</option>
                        @foreach ($this->branchOptions as $branch)
                            <option wire:key="branch-option-{{ $branch->id }}" value="{{ $branch->id }}">{{ $branch->company->name }} — {{ $branch->name }}</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="branchId" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('Code') }} <span class="text-red-500">*</span></flux:label>
                    <flux:input wire:model="code" type="text" maxlength="30" />
                    <flux:error name="code" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('Name') }} <span class="text-red-500">*</span></flux:label>
                    <flux:input wire:model="name" type="text" maxlength="191" />
                    <flux:error name="name" />
                </flux:field>
                <flux:field class="sm:col-span-2">
                    <flux:label>{{ __('Description') }}</flux:label>
                    <flux:textarea wire:model="description" rows="3" />
                    <flux:error name="description" />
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
                    {{ $editing ? __('Save changes') : __('Create warehouse') }}
                </flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="delete-warehouse" class="md:min-w-[28rem]">
        <form wire:submit="deleteWarehouse" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Delete Warehouse') }}</flux:heading>
                <flux:text class="mt-2">
                    {{ __('Are you sure you want to delete the warehouse') }}
                    <strong>"{{ $deletingWarehouseName }}"</strong>?
                    {{ __('This action cannot be undone.') }}
                </flux:text>
                <flux:error name="delete" />
            </div>
            <div class="flex gap-2">
                <flux:spacer />
                <flux:modal.close>
                    <flux:button size="sm" variant="ghost">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button size="sm" type="submit" variant="danger">{{ __('Delete Warehouse') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>