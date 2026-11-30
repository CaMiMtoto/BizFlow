<?php

use App\Models\Company;
use Illuminate\Database\Eloquent\Builder;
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

    public string $deletingCompanyName = '';

    public string $successMessage = '';

    public int $perPage = 10;

    public string $search = '';

    public string $name = '';

    public string $legalName = '';

    public string $tin = '';

    public ?string $registrationNumber = null;

    public ?string $email = null;

    public ?string $phone = null;

    public ?string $address = null;

    public string $countryCode = 'RW';

    public string $baseCurrency = 'RWF';

    public string $status = 'active';

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:191'],
            'legalName' => ['required', 'string', 'max:191'],
            'tin' => ['required', 'string', 'max:30', Rule::unique('companies', 'tin')->ignore($this->editingId)],
            'registrationNumber' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'string', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'countryCode' => ['required', 'string', 'size:2'],
            'baseCurrency' => ['required', 'string', 'size:3'],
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
        if (! in_array($column, ['created_at', 'name', 'legal_name', 'tin', 'country_code', 'base_currency', 'status'], true)) {
            return;
        }

        $this->sortDirection = $this->sortBy === $column && $this->sortDirection === 'asc' ? 'desc' : 'asc';
        $this->sortBy = $column;
        $this->resetPage();
    }

    #[Computed]
    public function companies(): LengthAwarePaginator
    {
        $sortBy = in_array($this->sortBy, ['created_at', 'name', 'legal_name', 'tin', 'country_code', 'base_currency', 'status'], true)
            ? $this->sortBy
            : 'created_at';
        $sortDirection = in_array($this->sortDirection, ['asc', 'desc'], true) ? $this->sortDirection : 'desc';
        $perPage = in_array($this->perPage, [10, 25, 50, 100], true) ? $this->perPage : 10;

        return Company::query()
            ->when($this->search !== '', function (Builder $query): void {
                $query->where(function (Builder $query): void {
                    $query->where('name', 'like', "%{$this->search}%")
                        ->orWhere('legal_name', 'like', "%{$this->search}%")
                        ->orWhere('tin', 'like', "%{$this->search}%")
                        ->orWhere('registration_number', 'like', "%{$this->search}%")
                        ->orWhere('email', 'like', "%{$this->search}%");
                });
            })
            ->orderBy($sortBy, $sortDirection)
            ->paginate($perPage);
    }

    public function create(): void
    {
        $this->resetForm();
        $this->editing = false;
        $this->openModal();
    }

    public function openModal(): void
    {
        $this->modal('company-modal')->show();
    }

    public function closeModal(): void
    {
        $this->resetForm();
        $this->editing = false;
        $this->modal('company-modal')->close();
    }

    public function editCompany(int $id): void
    {
        $company = Company::query()->findOrFail($id);
        $this->resetValidation();
        $this->editing = true;
        $this->editingId = $company->id;
        $this->name = $company->name;
        $this->legalName = $company->legal_name;
        $this->tin = $company->tin;
        $this->registrationNumber = $company->registration_number;
        $this->email = $company->email;
        $this->phone = $company->phone;
        $this->address = $company->address;
        $this->countryCode = $company->country_code;
        $this->baseCurrency = $company->base_currency;
        $this->status = $company->status;
        $this->openModal();
    }

    public function saveCompany(): void
    {
        $this->normalizeOptionalFields();
        $validated = $this->validate();

        $attributes = [
            'name' => $validated['name'],
            'legal_name' => $validated['legalName'],
            'tin' => $validated['tin'],
            'registration_number' => $validated['registrationNumber'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'address' => $validated['address'],
            'country_code' => $validated['countryCode'],
            'base_currency' => $validated['baseCurrency'],
            'status' => $validated['status'],
        ];

        if ($this->editingId !== null) {
            Company::query()->findOrFail($this->editingId)->update($attributes);
            $this->successMessage = 'Company updated successfully.';
        } else {
            Company::query()->create($attributes);
            $this->successMessage = 'Company created successfully.';
        }

        session()->flash('message', $this->successMessage);
        $this->closeModal();
        $this->resetPage();
    }

    public function confirmDelete(int $id): void
    {
        $company = Company::query()->findOrFail($id);
        $this->deletingId = $company->id;
        $this->deletingCompanyName = $company->name;
        $this->resetValidation();
        $this->modal('delete-company')->show();
    }

    public function deleteCompany(): void
    {
        if ($this->deletingId === null) {
            return;
        }

        $company = Company::query()->findOrFail($this->deletingId);

        if ($company->branches()->exists()) {
            $this->addError('delete', 'Companies with branches cannot be deleted.');

            return;
        }

        $company->delete();
        $this->deletingId = null;
        $this->deletingCompanyName = '';
        $this->successMessage = 'Company deleted successfully.';
        session()->flash('message', $this->successMessage);
        $this->modal('delete-company')->close();
        $this->resetPage();
    }

    public function resetForm(): void
    {
        $this->name = '';
        $this->legalName = '';
        $this->tin = '';
        $this->registrationNumber = null;
        $this->email = null;
        $this->phone = null;
        $this->address = null;
        $this->countryCode = 'RW';
        $this->baseCurrency = 'RWF';
        $this->status = 'active';
        $this->editingId = null;
        $this->resetValidation();
    }

    protected function normalizeOptionalFields(): void
    {
        foreach (['registrationNumber', 'email', 'phone', 'address'] as $field) {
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
        <flux:breadcrumbs.item>{{ __('Companies') }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>

    <div class="flex items-center justify-between gap-4">
        <div>
            <flux:heading size="xl" level="2">{{ __('Companies') }}</flux:heading>
            <flux:text size="lg" variant="subtle">{{ __('Manage company details and status.') }}</flux:text>
        </div>
        <flux:button icon="plus" wire:click="create" variant="primary" size="sm">
            {{ __('Add Company') }}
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
                <flux:input placeholder="Search companies..." icon="magnifying-glass" wire:model.live.debounce.300ms="search" />
            </div>
        </div>

        <flux:table :paginate="$this->companies">
            <flux:table.columns>
                <flux:table.column sortable :sorted="$sortBy === 'created_at'" :direction="$sortDirection" wire:click="sort('created_at')">
                    {{ __('Created') }}
                </flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'name'" :direction="$sortDirection" wire:click="sort('name')">
                    {{ __('Company') }}
                </flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'tin'" :direction="$sortDirection" wire:click="sort('tin')">
                    {{ __('TIN') }}
                </flux:table.column>
                <flux:table.column>{{ __('Contact') }}</flux:table.column>
                <flux:table.column>{{ __('Location') }}</flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'status'" :direction="$sortDirection" wire:click="sort('status')">
                    {{ __('Status') }}
                </flux:table.column>
                <flux:table.column>{{ __('Actions') }}</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->companies as $company)
                    <flux:table.row :key="$company->id">
                        <flux:table.cell class="whitespace-nowrap">{{ $company->created_at?->format('M j, Y') }}</flux:table.cell>
                        <flux:table.cell>
                            <div class="font-medium">{{ $company->name }}</div>
                            <div class="text-sm text-zinc-500">{{ $company->legal_name }}</div>
                        </flux:table.cell>
                        <flux:table.cell class="whitespace-nowrap">{{ $company->tin }}</flux:table.cell>
                        <flux:table.cell>
                            <div>{{ $company->email ?: '—' }}</div>
                            <div class="text-sm text-zinc-500">{{ $company->phone ?: '—' }}</div>
                        </flux:table.cell>
                        <flux:table.cell class="whitespace-nowrap">
                            {{ $company->country_code }} · {{ $company->base_currency }}
                        </flux:table.cell>
                        <flux:table.cell>
                            <flux:badge :color="$company->status === 'active' ? 'green' : 'zinc'">{{ ucfirst($company->status) }}</flux:badge>
                        </flux:table.cell>
                        <flux:table.cell class="whitespace-nowrap">
                            <flux:button variant="ghost" size="xs" icon="pencil" wire:click="editCompany({{ $company->id }})" aria-label="Edit {{ $company->name }}" />
                            <flux:button variant="ghost" size="xs" icon="trash" wire:click="confirmDelete({{ $company->id }})" aria-label="Delete {{ $company->name }}" />
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="7" class="py-8 text-center">
                            <flux:icon name="inbox" class="mx-auto mb-2 h-8 w-8 text-zinc-400" />
                            <p class="text-zinc-500">{{ __('No companies found.') }}</p>
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </flux:card>

    <flux:modal name="company-modal" class="w-full md:w-[42rem]" @close="closeModal">
        <form wire:submit="saveCompany" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ $editing ? __('Edit Company') : __('Create Company') }}</flux:heading>
                <flux:text class="mt-1" variant="subtle">
                    {{ $editing ? __('Update the company details.') : __('Enter the details for the new company.') }}
                </flux:text>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <flux:field>
                    <flux:label>{{ __('Name') }} <span class="text-red-500">*</span></flux:label>
                    <flux:input wire:model="name" type="text" />
                    <flux:error name="name" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('Legal name') }} <span class="text-red-500">*</span></flux:label>
                    <flux:input wire:model="legalName" type="text" />
                    <flux:error name="legalName" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('TIN') }} <span class="text-red-500">*</span></flux:label>
                    <flux:input wire:model="tin" type="text" />
                    <flux:error name="tin" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('Registration number') }}</flux:label>
                    <flux:input wire:model="registrationNumber" type="text" />
                    <flux:error name="registrationNumber" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('Email') }}</flux:label>
                    <flux:input wire:model="email" type="email" />
                    <flux:error name="email" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('Phone') }}</flux:label>
                    <flux:input wire:model="phone" type="text" />
                    <flux:error name="phone" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('Country code') }} <span class="text-red-500">*</span></flux:label>
                    <flux:input wire:model="countryCode" type="text" maxlength="2" />
                    <flux:error name="countryCode" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('Base currency') }} <span class="text-red-500">*</span></flux:label>
                    <flux:input wire:model="baseCurrency" type="text" maxlength="3" />
                    <flux:error name="baseCurrency" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('Status') }} <span class="text-red-500">*</span></flux:label>
                    <flux:select wire:model="status">
                        <option value="active">{{ __('Active') }}</option>
                        <option value="inactive">{{ __('Inactive') }}</option>
                    </flux:select>
                    <flux:error name="status" />
                </flux:field>
                <flux:field class="sm:col-span-2">
                    <flux:label>{{ __('Address') }}</flux:label>
                    <flux:textarea wire:model="address" rows="3" />
                    <flux:error name="address" />
                </flux:field>
            </div>

            <div class="flex gap-2 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                <flux:spacer />
                <flux:modal.close>
                    <flux:button variant="ghost">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary" icon="check">
                    {{ $editing ? __('Save changes') : __('Create company') }}
                </flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="delete-company" class="md:min-w-[28rem]">
        <form wire:submit="deleteCompany" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Delete Company') }}</flux:heading>
                <flux:text class="mt-2">
                    {{ __('Are you sure you want to delete the company') }}
                    <strong>"{{ $deletingCompanyName }}"</strong>?
                    {{ __('This action cannot be undone.') }}
                </flux:text>
                <flux:error name="delete" />
            </div>
            <div class="flex gap-2">
                <flux:spacer />
                <flux:modal.close>
                    <flux:button size="sm" variant="ghost">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button size="sm" type="submit" variant="danger">{{ __('Delete Company') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
