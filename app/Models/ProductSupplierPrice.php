<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $product_id
 * @property int $supplier_id
 * @property int $unit_id
 * @property string|null $supplier_product_code
 * @property numeric|null $last_purchase_price
 * @property numeric|null $expected_purchase_price
 * @property string $currency_code
 * @property int|null $lead_time_days
 * @property bool $is_preferred
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property-read \App\Models\Product $product
 * @property-read \App\Models\Supplier $supplier
 * @property-read \App\Models\UnitOfMeasure $unit
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductSupplierPrice newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductSupplierPrice newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductSupplierPrice query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductSupplierPrice whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductSupplierPrice whereCurrencyCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductSupplierPrice whereExpectedPurchasePrice($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductSupplierPrice whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductSupplierPrice whereIsPreferred($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductSupplierPrice whereLastPurchasePrice($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductSupplierPrice whereLeadTimeDays($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductSupplierPrice whereProductId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductSupplierPrice whereSupplierId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductSupplierPrice whereSupplierProductCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductSupplierPrice whereUnitId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductSupplierPrice whereUpdatedAt($value)
 * @mixin \Eloquent
 */
class ProductSupplierPrice extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'product_id',
        'supplier_id',
        'unit_id',
        'supplier_product_code',
        'last_purchase_price',
        'expected_purchase_price',
        'currency_code',
        'lead_time_days',
        'is_preferred',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'last_purchase_price' => 'decimal:4',
        'expected_purchase_price' => 'decimal:4',
        'lead_time_days' => 'integer',
        'is_preferred' => 'boolean',
    ];

    /**
     * Get the product that owns the supplier price.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the supplier for this price.
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * Get the unit of measure for this price.
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(UnitOfMeasure::class);
    }
}
