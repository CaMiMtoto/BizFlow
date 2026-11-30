<?php

use App\Models\Branch;
use App\Models\Company;
use App\Models\User;
use Livewire\Livewire;

it('redirects guests to login', function () {
    $this->get(route('admin.companies'))
        ->assertRedirect(route('login'));
});

it('renders companies for authenticated users', function () {
    $company = Company::factory()->create(['name' => 'Northwind Holdings']);
    $this->actingAs(User::factory()->create());

    $this->get(route('admin.companies'))
        ->assertOk()
        ->assertSeeText('Northwind Holdings');
});

it('creates a company', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.companies')
        ->call('create')
        ->set('name', 'Northwind')
        ->set('legalName', 'Northwind Holdings Ltd')
        ->set('tin', 'TIN-10001')
        ->set('registrationNumber', '')
        ->set('email', '')
        ->set('phone', '')
        ->set('address', '')
        ->set('countryCode', 'RW')
        ->set('baseCurrency', 'RWF')
        ->set('status', 'active')
        ->call('saveCompany')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('companies', [
        'name' => 'Northwind',
        'legal_name' => 'Northwind Holdings Ltd',
        'tin' => 'TIN-10001',
        'registration_number' => null,
        'email' => null,
        'phone' => null,
        'address' => null,
    ]);
});

it('rejects a company with missing required fields', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.companies')
        ->call('create')
        ->call('saveCompany')
        ->assertHasErrors(['name', 'legalName', 'tin'])
        ->assertSeeText('The name field is required.');

    $this->assertDatabaseCount('companies', 0);
});

it('rejects a duplicate company TIN', function () {
    $company = Company::factory()->create(['tin' => 'TIN-20001']);
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.companies')
        ->call('create')
        ->set('name', 'Contoso')
        ->set('legalName', 'Contoso Ltd')
        ->set('tin', $company->tin)
        ->set('countryCode', 'RW')
        ->set('baseCurrency', 'RWF')
        ->set('status', 'active')
        ->call('saveCompany')
        ->assertHasErrors(['tin' => 'unique'])
        ->assertSeeText('The tin has already been taken.');

    $this->assertDatabaseCount('companies', 1);
});

it('updates a company without treating its TIN as a duplicate', function () {
    $company = Company::factory()->create(['tin' => 'TIN-30001']);
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.companies')
        ->call('editCompany', $company->id)
        ->set('name', 'Updated Northwind')
        ->call('saveCompany')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('companies', [
        'id' => $company->id,
        'name' => 'Updated Northwind',
        'tin' => 'TIN-30001',
    ]);
});

it('deletes a company that has no branches', function () {
    $company = Company::factory()->create();
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.companies')
        ->call('confirmDelete', $company->id)
        ->call('deleteCompany')
        ->assertHasNoErrors();

    $this->assertDatabaseMissing('companies', ['id' => $company->id]);
});

it('prevents deleting a company that has branches', function () {
    $company = Company::factory()->create();
    Branch::query()->create([
        'company_id' => $company->id,
        'code' => 'MAIN',
        'name' => 'Main Branch',
    ]);
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.companies')
        ->call('confirmDelete', $company->id)
        ->call('deleteCompany')
        ->assertHasErrors('delete')
        ->assertSeeText('Companies with branches cannot be deleted.');

    $this->assertModelExists($company);
});

it('filters companies by search text', function () {
    Company::factory()->create(['name' => 'Acme Rwanda']);
    Company::factory()->create(['name' => 'Blue Sky Ltd']);
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.companies')
        ->set('search', 'Acme')
        ->assertSeeText('Acme Rwanda')
        ->assertDontSeeText('Blue Sky Ltd');
});

it('falls back to a safe sort column when the requested column is invalid', function () {
    $company = Company::factory()->create(['name' => 'Northwind']);
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.companies')
        ->set('sortBy', 'name desc; DROP TABLE companies')
        ->assertSeeText($company->name);
});

it('escapes dangerous company names in the table', function () {
    Company::factory()->create(['name' => '<script>alert(1)</script>']);
    $this->actingAs(User::factory()->create());

    $this->get(route('admin.companies'))
        ->assertOk()
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertDontSee('<script>alert(1)</script>', false);
});
