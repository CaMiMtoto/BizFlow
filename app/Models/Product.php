<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int|null $category_id
 * @property int|null $brand_id
 * @property int $base_unit_id
 * @property string $sku
 * @property string $name
 * @property string|null $description
 * @property string|null $manufacturer_code
 * @property bool $track_inventory
 * @property bool $allow_negative_stock
 * @property numeric $reorder_level
 * @property numeric $minimum_stock
 * @property numeric|null $maximum_stock
 * @property bool $is_active
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, ProductBarcode> $barcodes
 * @property-read int|null $barcodes_count
 * @property-read UnitOfMeasure $baseUnit
 * @property-read Brand|null $brand
 * @property-read ProductCategory|null $category
 * @property-read Collection<int, ProductPrice> $prices
 * @property-read int|null $prices_count
 * @property-read Collection<int, ProductSupplierPrice> $supplierPrices
 * @property-read int|null $supplier_prices_count
 * @property-read Collection<int, ProductUnitConversion> $unitConversions
 * @property-read int|null $unit_conversions_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereAllowNegativeStock($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereBaseUnitId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereBrandId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereCategoryId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereManufacturerCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereMaximumStock($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereMinimumStock($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereReorderLevel($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereSku($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereTrackInventory($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class Product extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'category_id',
        'brand_id',
        'base_unit_id',
        'sku',
        'name',
        'description',
        'manufacturer_code',
        'track_inventory',
        'allow_negative_stock',
        'reorder_level',
        'minimum_stock',
        'maximum_stock',
        'is_active',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'track_inventory' => 'boolean',
        'allow_negative_stock' => 'boolean',
        'reorder_level' => 'decimal:6',
        'minimum_stock' => 'decimal:6',
        'maximum_stock' => 'decimal:6',
        'is_active' => 'boolean',
    ];

    /**
     * Get the category the product belongs to.
     *
     * @return BelongsTo<ProductCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class);
    }

    /**
     * Get the brand of the product.
     *
     * @return BelongsTo<Brand, $this>
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * Get the base unit of measure for the product.
     *
     * @return BelongsTo<UnitOfMeasure, $this>
     */
    public function baseUnit(): BelongsTo
    {
        return $this->belongsTo(UnitOfMeasure::class, 'base_unit_id');
    }

    /**
     * Get the barcodes for the product.
     *
     * @return HasMany<ProductBarcode, $this>
     */
    public function barcodes(): HasMany
    {
        return $this->hasMany(ProductBarcode::class);
    }

    /**
     * Get the unit conversions for the product.
     *
     * @return HasMany<ProductUnitConversion, $this>
     */
    public function unitConversions(): HasMany
    {
        return $this->hasMany(ProductUnitConversion::class);
    }

    /**
     * Get the prices for the product.
     *
     * @return HasMany<ProductPrice, $this>
     */
    public function prices(): HasMany
    {
        return $this->hasMany(ProductPrice::class);
    }

    /**
     * Get the supplier prices for the product.
     *
     * @return HasMany<ProductSupplierPrice, $this>
     */
    public function supplierPrices(): HasMany
    {
        return $this->hasMany(ProductSupplierPrice::class);
    }
}
