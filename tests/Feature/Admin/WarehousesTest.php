<?php

use App\Models\Branch;
use App\Models\Company;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use Livewire\Livewire;

it('redirects guests to login', function () {
    $this->get(route('admin.warehouses'))
        ->assertRedirect(route('login'));
});

it('renders warehouses with their branch and company for authenticated users', function () {
    $company = Company::factory()->create(['name' => 'Northwind Holdings']);
    $branch = Branch::factory()->for($company)->create(['name' => 'Kigali Office']);
    Warehouse::factory()->for($branch)->create([
        'code' => 'NTH-WH-01',
        'name' => 'Main Warehouse',
    ]);
    $this->actingAs(User::factory()->create());

    $this->get(route('admin.warehouses'))
        ->assertOk()
        ->assertSeeText('Northwind Holdings — Kigali Office')
        ->assertSeeText('NTH-WH-01')
        ->assertSeeText('Main Warehouse');
});

it('creates a warehouse and normalizes a blank description', function () {
    $branch = Branch::factory()->create();
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.warehouses')
        ->call('create')
        ->set('branchId', $branch->id)
        ->set('code', 'KGL-WH-01')
        ->set('name', 'Kigali Main Warehouse')
        ->set('description', '')
        ->set('status', 'active')
        ->call('saveWarehouse')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('warehouses', [
        'branch_id' => $branch->id,
        'code' => 'KGL-WH-01',
        'name' => 'Kigali Main Warehouse',
        'description' => null,
        'status' => 'active',
    ]);
});

it('rejects a warehouse with missing required fields', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.warehouses')
        ->call('create')
        ->call('saveWarehouse')
        ->assertHasErrors(['branchId', 'code', 'name']);

    $this->assertDatabaseCount('warehouses', 0);
});

it('rejects a duplicate warehouse code within the same branch', function () {
    $branch = Branch::factory()->create();
    Warehouse::factory()->for($branch)->create(['code' => 'DUP-01']);
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.warehouses')
        ->call('create')
        ->set('branchId', $branch->id)
        ->set('code', 'DUP-01')
        ->set('name', 'Duplicate Warehouse')
        ->call('saveWarehouse')
        ->assertHasErrors(['code' => 'unique']);

    $this->assertDatabaseCount('warehouses', 1);
});

it('allows the same warehouse code for a different branch', function () {
    $firstBranch = Branch::factory()->create();
    $secondBranch = Branch::factory()->create();
    Warehouse::factory()->for($firstBranch)->create(['code' => 'SHARED-01']);
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.warehouses')
        ->call('create')
        ->set('branchId', $secondBranch->id)
        ->set('code', 'SHARED-01')
        ->set('name', 'Other Warehouse')
        ->call('saveWarehouse')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('warehouses', [
        'branch_id' => $secondBranch->id,
        'code' => 'SHARED-01',
    ]);
});

it('updates a warehouse without treating its code as a duplicate', function () {
    $warehouse = Warehouse::factory()->create(['code' => 'UPD-01']);
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.warehouses')
        ->call('editWarehouse', $warehouse->id)
        ->set('name', 'Updated Warehouse')
        ->call('saveWarehouse')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('warehouses', [
        'id' => $warehouse->id,
        'code' => 'UPD-01',
        'name' => 'Updated Warehouse',
    ]);
});

it('deletes a warehouse without dependent records', function () {
    $warehouse = Warehouse::factory()->create();
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.warehouses')
        ->call('confirmDelete', $warehouse->id)
        ->call('deleteWarehouse')
        ->assertHasNoErrors();

    $this->assertDatabaseMissing('warehouses', ['id' => $warehouse->id]);
});

it('prevents deleting a warehouse that has locations', function () {
    $warehouse = Warehouse::factory()->create();
    WarehouseLocation::query()->create([
        'warehouse_id' => $warehouse->id,
        'code' => 'LOC-01',
        'name' => 'Receiving Area',
        'location_type' => 'zone',
    ]);
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.warehouses')
        ->call('confirmDelete', $warehouse->id)
        ->call('deleteWarehouse')
        ->assertHasErrors('delete')
        ->assertSeeText('Warehouses with dependent locations cannot be deleted.');

    $this->assertModelExists($warehouse);
});

it('filters warehouses by code, name, and branch name', function () {
    $branch = Branch::factory()->create(['name' => 'Kigali Branch']);
    Warehouse::factory()->for($branch)->create(['code' => 'KGL-01', 'name' => 'Central Depot']);
    $otherBranch = Branch::factory()->create(['name' => 'Musanze Branch']);
    Warehouse::factory()->for($otherBranch)->create(['code' => 'MUS-01', 'name' => 'Northern Depot']);
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.warehouses')
        ->set('search', 'KGL-01')
        ->assertSeeText('KGL-01')
        ->assertDontSeeText('MUS-01')
        ->set('search', 'Northern Depot')
        ->assertSeeText('MUS-01')
        ->assertDontSeeText('KGL-01')
        ->set('search', 'Kigali Branch')
        ->assertSeeText('KGL-01')
        ->assertDontSeeText('MUS-01');
});

it('falls back to a safe sort column when the requested column is invalid', function () {
    $warehouse = Warehouse::factory()->create(['name' => 'Northwind Warehouse']);
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.warehouses')
        ->set('sortBy', 'name desc; DROP TABLE warehouses')
        ->assertSeeText($warehouse->name);
});
