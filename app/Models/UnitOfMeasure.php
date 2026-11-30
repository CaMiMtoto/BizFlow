<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $abbreviation
 * @property string $unit_type
 * @property int $decimal_places
 * @property bool $is_active
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ProductBarcode> $productBarcodes
 * @property-read int|null $product_barcodes_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ProductPrice> $productPrices
 * @property-read int|null $product_prices_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ProductSupplierPrice> $productSupplierPrices
 * @property-read int|null $product_supplier_prices_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ProductUnitConversion> $productUnitConversions
 * @property-read int|null $product_unit_conversions_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Product> $products
 * @property-read int|null $products_count
 * @method static \Illuminate\Database\Eloquent\Builder<static>|UnitOfMeasure newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|UnitOfMeasure newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|UnitOfMeasure query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|UnitOfMeasure whereAbbreviation($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|UnitOfMeasure whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|UnitOfMeasure whereDecimalPlaces($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|UnitOfMeasure whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|UnitOfMeasure whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|UnitOfMeasure whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|UnitOfMeasure whereUnitType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|UnitOfMeasure whereUpdatedAt($value)
 * @mixin \Eloquent
 */
class UnitOfMeasure extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'abbreviation',
        'unit_type',
        'decimal_places',
        'is_active',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'decimal_places' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * Get the products using this as their base unit.
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'base_unit_id');
    }

    /**
     * Get the product unit conversions using this unit.
     */
    public function productUnitConversions(): HasMany
    {
        return $this->hasMany(ProductUnitConversion::class, 'unit_id');
    }

    /**
     * Get the product barcodes using this unit.
     */
    public function productBarcodes(): HasMany
    {
        return $this->hasMany(ProductBarcode::class, 'unit_id');
    }

    /**
     * Get the product prices using this unit.
     */
    public function productPrices(): HasMany
    {
        return $this->hasMany(ProductPrice::class, 'unit_id');
    }

    /**
     * Get the product supplier prices using this unit.
     */
    public function productSupplierPrices(): HasMany
    {
        return $this->hasMany(ProductSupplierPrice::class, 'unit_id');
    }
}
