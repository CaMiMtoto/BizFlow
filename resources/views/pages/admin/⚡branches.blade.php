<?php

use App\Models\Branch;
use App\Models\Company;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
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

    public string $deletingBranchName = '';

    public string $successMessage = '';

    public int $perPage = 10;

    public string $search = '';

    public ?int $companyId = null;

    public string $code = '';

    public string $name = '';

    public ?string $phone = null;

    public ?string $email = null;

    public ?string $address = null;

    public bool $isMain = false;

    public string $status = 'active';

    protected function rules(): array
    {
        return [
            'companyId' => ['required', 'integer', 'exists:companies,id'],
            'code' => ['required', 'string', 'max:30', Rule::unique('branches', 'code')->where('company_id', $this->companyId)->ignore($this->editingId)],
            'name' => ['required', 'string', 'max:191'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'string', 'email', 'max:191'],
            'address' => ['nullable', 'string'],
            'isMain' => ['required', 'boolean'],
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
        if (! in_array($column, ['created_at', 'company_id', 'code', 'name', 'is_main', 'status'], true)) {
            return;
        }

        $this->sortDirection = $this->sortBy === $column && $this->sortDirection === 'asc' ? 'desc' : 'asc';
        $this->sortBy = $column;
        $this->resetPage();
    }

    #[Computed]
    public function branches(): LengthAwarePaginator
    {
        $sortBy = in_array($this->sortBy, ['created_at', 'company_id', 'code', 'name', 'is_main', 'status'], true)
            ? $this->sortBy
            : 'created_at';
        $sortDirection = in_array($this->sortDirection, ['asc', 'desc'], true) ? $this->sortDirection : 'desc';
        $perPage = in_array($this->perPage, [10, 25, 50, 100], true) ? $this->perPage : 10;

        return Branch::query()
            ->with('company')
            ->when($this->search !== '', function (Builder $query): void {
                $query->where(function (Builder $query): void {
                    $query->where('code', 'like', "%{$this->search}%")
                        ->orWhere('name', 'like', "%{$this->search}%")
                        ->orWhere('email', 'like', "%{$this->search}%")
                        ->orWhereHas('company', function (Builder $query): void {
                            $query->where('name', 'like', "%{$this->search}%");
                        });
                });
            })
            ->orderBy($sortBy, $sortDirection)
            ->paginate($perPage);
    }

    #[Computed]
    public function companyOptions(): Collection
    {
        return Company::query()->orderBy('name')->get(['id', 'name']);
    }

    public function create(): void
    {
        $this->resetForm();
        $this->editing = false;
        $this->openModal();
    }

    public function openModal(): void
    {
        $this->modal('branch-modal')->show();
    }

    public function closeModal(): void
    {
        $this->resetForm();
        $this->editing = false;
        $this->modal('branch-modal')->close();
    }

    public function editBranch(int $id): void
    {
        $branch = Branch::query()->findOrFail($id);
        $this->resetValidation();
        $this->editing = true;
        $this->editingId = $branch->id;
        $this->companyId = $branch->company_id;
        $this->code = $branch->code;
        $this->name = $branch->name;
        $this->phone = $branch->phone;
        $this->email = $branch->email;
        $this->address = $branch->address;
        $this->isMain = $branch->is_main;
        $this->status = $branch->status;
        $this->openModal();
    }

    public function saveBranch(): void
    {
        $this->normalizeOptionalFields();
        $validated = $this->validate();

        $attributes = [
            'company_id' => $validated['companyId'],
            'code' => $validated['code'],
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'],
            'address' => $validated['address'],
            'is_main' => $validated['isMain'],
            'status' => $validated['status'],
        ];

        DB::transaction(function () use ($attributes): void {
            if ($attributes['is_main']) {
                Branch::query()
                    ->where('company_id', $attributes['company_id'])
                    ->where('id', '!=', $this->editingId ?? 0)
                    ->update(['is_main' => false]);
            }

            if ($this->editingId !== null) {
                Branch::query()->findOrFail($this->editingId)->update($attributes);
                $this->successMessage = 'Branch updated successfully.';
            } else {
                Branch::query()->create($attributes);
                $this->successMessage = 'Branch created successfully.';
            }
        });

        session()->flash('message', $this->successMessage);
        $this->closeModal();
        $this->resetPage();
    }

    public function confirmDelete(int $id): void
    {
        $branch = Branch::query()->findOrFail($id);
        $this->deletingId = $branch->id;
        $this->deletingBranchName = $branch->name;
        $this->resetValidation();
        $this->modal('delete-branch')->show();
    }

    public function deleteBranch(): void
    {
        if ($this->deletingId === null) {
            return;
        }

        $branch = Branch::query()->findOrFail($this->deletingId);

        try {
            $branch->delete();
        } catch (QueryException) {
            $this->addError('delete', 'Branches with dependent records cannot be deleted.');

            return;
        }

        $this->deletingId = null;
        $this->deletingBranchName = '';
        $this->successMessage = 'Branch deleted successfully.';
        session()->flash('message', $this->successMessage);
        $this->modal('delete-branch')->close();
        $this->resetPage();
    }

    public function resetForm(): void
    {
        $this->companyId = null;
        $this->code = '';
        $this->name = '';
        $this->phone = null;
        $this->email = null;
        $this->address = null;
        $this->isMain = false;
        $this->status = 'active';
        $this->editingId = null;
        $this->resetValidation();
    }

    protected function normalizeOptionalFields(): void
    {
        foreach (['phone', 'email', 'address'] as $field) {
            if ($this->{$field} !== null) {
                $this->{$field} = trim($this->{$field});

                if ($this->{$field} === '') {
                    $this->{$field} = null;
                }
            }
        }
    }
};
?>

<div class="space-y-6">
    <flux:breadcrumbs>
        <flux:breadcrumbs.item href="{{ route('admin.dashboard') }}" icon="home" wire:navigate>{{ __('Admin') }}</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>{{ __('Branches') }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>

    <div class="flex items-center justify-between gap-4">
        <div>
            <flux:heading size="xl" level="2">{{ __('Branches') }}</flux:heading>
            <flux:text size="lg" variant="subtle">{{ __('Manage company branches and contact details.') }}</flux:text>
        </div>
        <flux:button icon="plus" wire:click="create" variant="primary" size="sm">
            {{ __('Add Branch') }}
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
                <flux:input placeholder="Search branches..." icon="magnifying-glass" wire:model.live.debounce.300ms="search" />
            </div>
        </div>

        <flux:table :paginate="$this->branches">
            <flux:table.columns>
                <flux:table.column sortable :sorted="$sortBy === 'created_at'" :direction="$sortDirection" wire:click="sort('created_at')">
                    {{ __('Created') }}
                </flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'company_id'" :direction="$sortDirection" wire:click="sort('company_id')">
                    {{ __('Company') }}
                </flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'code'" :direction="$sortDirection" wire:click="sort('code')">
                    {{ __('Code') }}
                </flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'name'" :direction="$sortDirection" wire:click="sort('name')">
                    {{ __('Branch') }}
                </flux:table.column>
                <flux:table.column>{{ __('Contact') }}</flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'is_main'" :direction="$sortDirection" wire:click="sort('is_main')">
                    {{ __('Main') }}
                </flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'status'" :direction="$sortDirection" wire:click="sort('status')">
                    {{ __('Status') }}
                </flux:table.column>
                <flux:table.column>{{ __('Actions') }}</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->branches as $branch)
                    <flux:table.row :key="$branch->id">
                        <flux:table.cell class="whitespace-nowrap">{{ $branch->created_at?->format('M j, Y') }}</flux:table.cell>
                        <flux:table.cell>{{ $branch->company->name }}</flux:table.cell>
                        <flux:table.cell class="whitespace-nowrap">{{ $branch->code }}</flux:table.cell>
                        <flux:table.cell>{{ $branch->name }}</flux:table.cell>
                        <flux:table.cell>
                            <div>{{ $branch->email ?: '—' }}</div>
                            <div class="text-sm text-zinc-500">{{ $branch->phone ?: '—' }}</div>
                        </flux:table.cell>
                        <flux:table.cell>
                            @if ($branch->is_main)
                                <flux:badge color="blue">{{ __('Main') }}</flux:badge>
                            @else
                                <span class="text-zinc-500">—</span>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell>
                            <flux:badge :color="$branch->status === 'active' ? 'green' : 'zinc'">{{ ucfirst($branch->status) }}</flux:badge>
                        </flux:table.cell>
                        <flux:table.cell class="whitespace-nowrap">
                            <flux:button variant="ghost" size="xs" icon="pencil" wire:click="editBranch({{ $branch->id }})" aria-label="Edit {{ $branch->name }}" />
                            <flux:button variant="ghost" size="xs" icon="trash" wire:click="confirmDelete({{ $branch->id }})" aria-label="Delete {{ $branch->name }}" />
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="8" class="py-8 text-center">
                            <flux:icon name="inbox" class="mx-auto mb-2 h-8 w-8 text-zinc-400" />
                            <p class="text-zinc-500">{{ __('No branches found.') }}</p>
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </flux:card>

    <flux:modal name="branch-modal" class="w-full md:w-[42rem]" @close="closeModal">
        <form wire:submit="saveBranch" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ $editing ? __('Edit Branch') : __('Create Branch') }}</flux:heading>
                <flux:text class="mt-1" variant="subtle">
                    {{ $editing ? __('Update the branch details.') : __('Enter the details for the new branch.') }}
                </flux:text>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <flux:field class="sm:col-span-2">
                    <flux:label>{{ __('Company') }} <span class="text-red-500">*</span></flux:label>
                    <flux:select wire:model="companyId" placeholder="Select a company">
                        <option value="">{{ __('Select a company') }}</option>
                        @foreach ($this->companyOptions as $company)
                            <option wire:key="company-option-{{ $company->id }}" value="{{ $company->id }}">{{ $company->name }}</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="companyId" />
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
                <flux:field>
                    <flux:label>{{ __('Email') }}</flux:label>
                    <flux:input wire:model="email" type="email" />
                    <flux:error name="email" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('Phone') }}</flux:label>
                    <flux:input wire:model="phone" type="text" maxlength="30" />
                    <flux:error name="phone" />
                </flux:field>
                <flux:field class="sm:col-span-2">
                    <flux:label>{{ __('Address') }}</flux:label>
                    <flux:textarea wire:model="address" rows="3" />
                    <flux:error name="address" />
                </flux:field>
                <flux:field>
                    <flux:checkbox wire:model="isMain" :label="__('Main branch')" />
                    <flux:error name="isMain" />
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
                    {{ $editing ? __('Save changes') : __('Create branch') }}
                </flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="delete-branch" class="md:min-w-[28rem]">
        <form wire:submit="deleteBranch" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Delete Branch') }}</flux:heading>
                <flux:text class="mt-2">
                    {{ __('Are you sure you want to delete the branch') }}
                    <strong>"{{ $deletingBranchName }}"</strong>?
                    {{ __('This action cannot be undone.') }}
                </flux:text>
                <flux:error name="delete" />
            </div>
            <div class="flex gap-2">
                <flux:spacer />
                <flux:modal.close>
                    <flux:button size="sm" variant="ghost">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button size="sm" type="submit" variant="danger">{{ __('Delete Branch') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>