<?php

use App\Models\Branch;
use App\Models\Company;
use App\Models\User;
use App\Models\Warehouse;
use Livewire\Livewire;

it('redirects guests to login', function () {
    $this->get(route('admin.branches'))
        ->assertRedirect(route('login'));
});

it('renders branches with their company for authenticated users', function () {
    $company = Company::factory()->create(['name' => 'Northwind Holdings']);
    Branch::factory()->for($company)->create([
        'code' => 'NTH-01',
        'name' => 'Kigali Office',
    ]);
    $this->actingAs(User::factory()->create());

    $this->get(route('admin.branches'))
        ->assertOk()
        ->assertSeeText('Northwind Holdings')
        ->assertSeeText('NTH-01')
        ->assertSeeText('Kigali Office');
});

it('creates a branch and normalizes blank optional fields', function () {
    $company = Company::factory()->create();
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.branches')
        ->call('create')
        ->set('companyId', $company->id)
        ->set('code', 'KGL-01')
        ->set('name', 'Kigali Office')
        ->set('phone', '')
        ->set('email', '')
        ->set('address', '')
        ->set('isMain', false)
        ->set('status', 'active')
        ->call('saveBranch')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('branches', [
        'company_id' => $company->id,
        'code' => 'KGL-01',
        'name' => 'Kigali Office',
        'phone' => null,
        'email' => null,
        'address' => null,
        'is_main' => false,
        'status' => 'active',
    ]);
});

it('rejects a branch with missing required fields', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.branches')
        ->call('create')
        ->call('saveBranch')
        ->assertHasErrors(['companyId', 'code', 'name']);

    $this->assertDatabaseCount('branches', 0);
});

it('rejects a duplicate branch code within the same company', function () {
    $company = Company::factory()->create();
    Branch::factory()->for($company)->create(['code' => 'DUP-01']);
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.branches')
        ->call('create')
        ->set('companyId', $company->id)
        ->set('code', 'DUP-01')
        ->set('name', 'Duplicate Branch')
        ->call('saveBranch')
        ->assertHasErrors(['code' => 'unique']);

    $this->assertDatabaseCount('branches', 1);
});

it('allows the same branch code for a different company', function () {
    $firstCompany = Company::factory()->create();
    $secondCompany = Company::factory()->create();
    Branch::factory()->for($firstCompany)->create(['code' => 'SHARED-01']);
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.branches')
        ->call('create')
        ->set('companyId', $secondCompany->id)
        ->set('code', 'SHARED-01')
        ->set('name', 'Other Office')
        ->call('saveBranch')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('branches', [
        'company_id' => $secondCompany->id,
        'code' => 'SHARED-01',
    ]);
});

it('updates a branch without treating its code as a duplicate', function () {
    $branch = Branch::factory()->create(['code' => 'UPD-01']);
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.branches')
        ->call('editBranch', $branch->id)
        ->set('name', 'Updated Office')
        ->call('saveBranch')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('branches', [
        'id' => $branch->id,
        'code' => 'UPD-01',
        'name' => 'Updated Office',
    ]);
});

it('moves the main branch flag to the newly selected branch', function () {
    $company = Company::factory()->create();
    $mainBranch = Branch::factory()->for($company)->main()->create();
    $otherBranch = Branch::factory()->for($company)->create();
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.branches')
        ->call('editBranch', $otherBranch->id)
        ->set('isMain', true)
        ->call('saveBranch')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('branches', ['id' => $mainBranch->id, 'is_main' => false]);
    $this->assertDatabaseHas('branches', ['id' => $otherBranch->id, 'is_main' => true]);
});

it('deletes a branch without dependent records', function () {
    $branch = Branch::factory()->create();
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.branches')
        ->call('confirmDelete', $branch->id)
        ->call('deleteBranch')
        ->assertHasNoErrors();

    $this->assertDatabaseMissing('branches', ['id' => $branch->id]);
});

it('prevents deleting a branch that has warehouses', function () {
    $branch = Branch::factory()->create();
    Warehouse::query()->create([
        'branch_id' => $branch->id,
        'code' => 'WH-01',
        'name' => 'Main Warehouse',
    ]);
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.branches')
        ->call('confirmDelete', $branch->id)
        ->call('deleteBranch')
        ->assertHasErrors('delete')
        ->assertSeeText('Branches with dependent records cannot be deleted.');

    $this->assertModelExists($branch);
});

it('filters branches by branch details and company name', function () {
    $company = Company::factory()->create(['name' => 'Acme Rwanda']);
    Branch::factory()->for($company)->create(['code' => 'ACM-01', 'name' => 'Kigali Office']);
    $otherCompany = Company::factory()->create(['name' => 'Blue Sky Ltd']);
    Branch::factory()->for($otherCompany)->create(['code' => 'BLUE-01', 'name' => 'Musanze Office']);
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.branches')
        ->set('search', 'Acme Rwanda')
        ->assertSeeText('ACM-01')
        ->assertDontSeeText('BLUE-01');

    Livewire::test('pages::admin.branches')
        ->set('search', 'Musanze')
        ->assertSeeText('BLUE-01')
        ->assertDontSeeText('ACM-01');
});

it('falls back to a safe sort column when the requested column is invalid', function () {
    $branch = Branch::factory()->create(['name' => 'Northwind Branch']);
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.branches')
        ->set('sortBy', 'name desc; DROP TABLE branches')
        ->assertSeeText($branch->name);
});
