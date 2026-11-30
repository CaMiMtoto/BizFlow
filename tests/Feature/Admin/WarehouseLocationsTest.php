<?php

use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use Livewire\Livewire;

it('redirects guests to login', function () {
    $this->get(route('admin.warehouse-locations'))
        ->assertRedirect(route('login'));
});

it('renders locations with their warehouse and parent', function () {
    $warehouse = Warehouse::factory()->create(['name' => 'Central Depot']);
    $parent = WarehouseLocation::query()->create([
        'warehouse_id' => $warehouse->id,
        'code' => 'SEC-01',
        'name' => 'Section A',
        'location_type' => 'section',
    ]);
    WarehouseLocation::query()->create([
        'warehouse_id' => $warehouse->id,
        'parent_id' => $parent->id,
        'code' => 'RACK-01',
        'name' => 'Rack A1',
        'location_type' => 'rack',
    ]);
    $this->actingAs(User::factory()->create());

    $this->get(route('admin.warehouse-locations'))
        ->assertOk()
        ->assertSeeText('Central Depot')
        ->assertSeeText('RACK-01')
        ->assertSeeText('Section A')
        ->assertSeeText('Rack A1');
});

it('creates a top-level warehouse location', function () {
    $warehouse = Warehouse::factory()->create();
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.warehouse-locations')
        ->call('create')
        ->set('warehouseId', $warehouse->id)
        ->set('code', 'SEC-01')
        ->set('name', 'Section A')
        ->set('locationType', 'section')
        ->call('saveLocation')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('warehouse_locations', [
        'warehouse_id' => $warehouse->id,
        'parent_id' => null,
        'code' => 'SEC-01',
        'name' => 'Section A',
        'location_type' => 'section',
        'status' => 'active',
    ]);
});

it('creates a child location under a location in the same warehouse', function () {
    $warehouse = Warehouse::factory()->create();
    $parent = WarehouseLocation::factory()->for($warehouse)->create([
        'code' => 'SEC-01',
        'location_type' => 'section',
    ]);
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.warehouse-locations')
        ->call('create')
        ->set('warehouseId', $warehouse->id)
        ->set('parentId', $parent->id)
        ->set('code', 'RACK-01')
        ->set('name', 'Rack A1')
        ->set('locationType', 'rack')
        ->call('saveLocation')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('warehouse_locations', [
        'warehouse_id' => $warehouse->id,
        'parent_id' => $parent->id,
        'code' => 'RACK-01',
        'location_type' => 'rack',
    ]);
});

it('clears the selected parent when the warehouse changes', function () {
    $warehouse = Warehouse::factory()->create();
    $otherWarehouse = Warehouse::factory()->create();
    $parent = WarehouseLocation::factory()->for($warehouse)->create();
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.warehouse-locations')
        ->call('create')
        ->set('warehouseId', $warehouse->id)
        ->set('parentId', $parent->id)
        ->set('warehouseId', $otherWarehouse->id)
        ->assertSet('parentId', null);
});

it('rejects a location with missing required fields', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.warehouse-locations')
        ->call('create')
        ->set('locationType', '')
        ->call('saveLocation')
        ->assertHasErrors(['warehouseId', 'code', 'name', 'locationType']);

    $this->assertDatabaseCount('warehouse_locations', 0);
});

it('rejects an unsupported location type', function () {
    $warehouse = Warehouse::factory()->create();
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.warehouse-locations')
        ->call('create')
        ->set('warehouseId', $warehouse->id)
        ->set('code', 'INVALID-01')
        ->set('name', 'Invalid Location')
        ->set('locationType', 'zone')
        ->call('saveLocation')
        ->assertHasErrors(['locationType' => 'in']);

    $this->assertDatabaseCount('warehouse_locations', 0);
});

it('rejects duplicate location codes within a warehouse', function () {
    $warehouse = Warehouse::factory()->create();
    WarehouseLocation::factory()->for($warehouse)->create(['code' => 'DUP-01']);
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.warehouse-locations')
        ->call('create')
        ->set('warehouseId', $warehouse->id)
        ->set('code', 'DUP-01')
        ->set('name', 'Duplicate Location')
        ->set('locationType', 'shelf')
        ->call('saveLocation')
        ->assertHasErrors(['code' => 'unique']);

    $this->assertDatabaseCount('warehouse_locations', 1);
});

it('allows the same location code in a different warehouse', function () {
    $firstWarehouse = Warehouse::factory()->create();
    $secondWarehouse = Warehouse::factory()->create();
    WarehouseLocation::factory()->for($firstWarehouse)->create(['code' => 'SHARED-01']);
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.warehouse-locations')
        ->call('create')
        ->set('warehouseId', $secondWarehouse->id)
        ->set('code', 'SHARED-01')
        ->set('name', 'Other Location')
        ->set('locationType', 'bin')
        ->call('saveLocation')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('warehouse_locations', [
        'warehouse_id' => $secondWarehouse->id,
        'code' => 'SHARED-01',
    ]);
});

it('rejects a parent location from a different warehouse', function () {
    $warehouse = Warehouse::factory()->create();
    $otherWarehouse = Warehouse::factory()->create();
    $otherParent = WarehouseLocation::factory()->for($otherWarehouse)->create();
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.warehouse-locations')
        ->call('create')
        ->set('warehouseId', $warehouse->id)
        ->set('parentId', $otherParent->id)
        ->set('code', 'LOC-01')
        ->set('name', 'Location')
        ->set('locationType', 'rack')
        ->call('saveLocation')
        ->assertHasErrors(['parentId' => 'exists']);

    $this->assertDatabaseCount('warehouse_locations', 1);
});

it('rejects setting a location as its own parent', function () {
    $location = WarehouseLocation::factory()->create(['code' => 'SELF-01']);
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.warehouse-locations')
        ->call('editLocation', $location->id)
        ->set('parentId', $location->id)
        ->call('saveLocation')
        ->assertHasErrors(['parentId']);

    $this->assertDatabaseHas('warehouse_locations', [
        'id' => $location->id,
        'parent_id' => null,
    ]);
});

it('rejects setting a descendant as a location parent', function () {
    $warehouse = Warehouse::factory()->create();
    $root = WarehouseLocation::factory()->for($warehouse)->create(['code' => 'ROOT-01']);
    $child = WarehouseLocation::factory()->for($warehouse)->create([
        'parent_id' => $root->id,
        'code' => 'CHILD-01',
    ]);
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.warehouse-locations')
        ->call('editLocation', $root->id)
        ->set('parentId', $child->id)
        ->call('saveLocation')
        ->assertHasErrors(['parentId']);

    $this->assertDatabaseHas('warehouse_locations', [
        'id' => $root->id,
        'parent_id' => null,
    ]);
});

it('prevents moving a location with children to another warehouse', function () {
    $warehouse = Warehouse::factory()->create();
    $otherWarehouse = Warehouse::factory()->create();
    $parent = WarehouseLocation::factory()->for($warehouse)->create(['code' => 'PARENT-01']);
    WarehouseLocation::factory()->create([
        'warehouse_id' => $warehouse->id,
        'parent_id' => $parent->id,
        'code' => 'CHILD-01',
    ]);
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.warehouse-locations')
        ->call('editLocation', $parent->id)
        ->set('warehouseId', $otherWarehouse->id)
        ->call('saveLocation')
        ->assertHasErrors(['warehouseId']);

    $this->assertDatabaseHas('warehouse_locations', [
        'id' => $parent->id,
        'warehouse_id' => $warehouse->id,
    ]);
});

it('updates a location without treating its own code as a duplicate', function () {
    $location = WarehouseLocation::factory()->create(['code' => 'UPD-01']);
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.warehouse-locations')
        ->call('editLocation', $location->id)
        ->set('name', 'Updated Location')
        ->call('saveLocation')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('warehouse_locations', [
        'id' => $location->id,
        'code' => 'UPD-01',
        'name' => 'Updated Location',
    ]);
});

it('deletes a location without dependent records', function () {
    $location = WarehouseLocation::factory()->create();
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.warehouse-locations')
        ->call('confirmDelete', $location->id)
        ->call('deleteLocation')
        ->assertHasNoErrors();

    $this->assertDatabaseMissing('warehouse_locations', ['id' => $location->id]);
});

it('prevents deleting a location that has children', function () {
    $parent = WarehouseLocation::factory()->create();
    WarehouseLocation::factory()->create([
        'warehouse_id' => $parent->warehouse_id,
        'parent_id' => $parent->id,
    ]);
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.warehouse-locations')
        ->call('confirmDelete', $parent->id)
        ->call('deleteLocation')
        ->assertHasErrors('delete')
        ->assertSeeText('Locations with dependent child locations cannot be deleted.');

    $this->assertModelExists($parent);
});

it('filters locations by code, name, and warehouse name', function () {
    $warehouse = Warehouse::factory()->create(['name' => 'Kigali Depot']);
    WarehouseLocation::factory()->for($warehouse)->create([
        'code' => 'KGL-01',
        'name' => 'Central Section',
    ]);
    $otherWarehouse = Warehouse::factory()->create(['name' => 'Musanze Depot']);
    WarehouseLocation::factory()->for($otherWarehouse)->create([
        'code' => 'MUS-01',
        'name' => 'Northern Shelf',
    ]);
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.warehouse-locations')
        ->set('search', 'KGL-01')
        ->assertSeeText('KGL-01')
        ->assertDontSeeText('MUS-01')
        ->set('search', 'Northern Shelf')
        ->assertSeeText('MUS-01')
        ->assertDontSeeText('KGL-01')
        ->set('search', 'Kigali Depot')
        ->assertSeeText('KGL-01')
        ->assertDontSeeText('MUS-01');
});

it('falls back to a safe sort column when the requested column is invalid', function () {
    $location = WarehouseLocation::factory()->create(['name' => 'Northwind Section']);
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::admin.warehouse-locations')
        ->set('sortBy', 'name desc; DROP TABLE warehouse_locations')
        ->assertSeeText($location->name);
});
