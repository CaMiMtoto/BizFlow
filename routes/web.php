<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'active', 'verified'])
    ->prefix('admin')
    ->as('admin.')
    ->group(function () {
        Route::livewire('/dashboard', 'pages::admin.dashboard')->name('dashboard');
        Route::livewire('/companies', 'pages::admin.companies')->name('companies');
        Route::livewire('/branches', 'pages::admin.branches')->name('branches');
        Route::livewire('/warehouses', 'pages::admin.warehouses')->name('warehouses');
        Route::livewire('/warehouse-locations', 'pages::admin.warehouse-locations')->name('warehouse-locations');
        Route::livewire('/catalog/products', 'pages::admin.catalog.products')->name('catalog.products');
        Route::livewire('/catalog/categories', 'pages::admin.catalog.categories')->name('catalog.categories');
        Route::livewire('/catalog/brands', 'pages::admin.catalog.brands')->name('catalog.brands');
        Route::livewire('/catalog/units', 'pages::admin.catalog.units')->name('catalog.units');
        Route::livewire('/catalog/price-lists', 'pages::admin.catalog.price-lists')->name('catalog.price-lists');
        Route::livewire('/catalog/products/create', 'pages::admin.product-create')->name('products.create');
        Route::livewire('/catalog/products/{product}/edit', 'pages::admin.product-create')->whereNumber('product')->name('products.edit');
        Route::livewire('/users', 'pages::admin.settings.users')->name('users');
        Route::livewire('/users/{user}', 'pages::admin.settings.user-details')->name('users.show');
        Route::livewire('/roles', 'pages::admin.settings.roles')->name('roles');
        Route::livewire('/permissions', 'pages::admin.settings.permissions')->name('permissions');
    });

require __DIR__.'/settings.php';
