<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $product_id
 * @property int $unit_id
 * @property numeric $conversion_factor
 * @property bool $is_purchase_unit
 * @property bool $is_sales_unit
 * @property bool $is_default_purchase_unit
 * @property bool $is_default_sales_unit
 * @property bool $is_active
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property-read \App\Models\Product $product
 * @property-read \App\Models\UnitOfMeasure $unit
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductUnitConversion newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductUnitConversion newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductUnitConversion query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductUnitConversion whereConversionFactor($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductUnitConversion whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductUnitConversion whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductUnitConversion whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductUnitConversion whereIsDefaultPurchaseUnit($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductUnitConversion whereIsDefaultSalesUnit($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductUnitConversion whereIsPurchaseUnit($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductUnitConversion whereIsSalesUnit($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductUnitConversion whereProductId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductUnitConversion whereUnitId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductUnitConversion whereUpdatedAt($value)
 * @mixin \Eloquent
 */
class ProductUnitConversion extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'product_id',
        'unit_id',
        'conversion_factor',
        'is_purchase_unit',
        'is_sales_unit',
        'is_default_purchase_unit',
        'is_default_sales_unit',
        'is_active',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'conversion_factor' => 'decimal:10',
        'is_purchase_unit' => 'boolean',
        'is_sales_unit' => 'boolean',
        'is_default_purchase_unit' => 'boolean',
        'is_default_sales_unit' => 'boolean',
        'is_active' => 'boolean',
    ];

    /**
     * Get the product that owns the conversion.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the alternative unit of measure.
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(UnitOfMeasure::class);
    }
}
