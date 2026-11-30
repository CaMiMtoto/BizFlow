<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $product_id
 * @property int $price_list_id
 * @property int $unit_id
 * @property numeric $selling_price
 * @property numeric|null $minimum_selling_price
 * @property \Carbon\CarbonImmutable|null $valid_from
 * @property \Carbon\CarbonImmutable|null $valid_until
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property-read \App\Models\PriceList $priceList
 * @property-read \App\Models\Product $product
 * @property-read \App\Models\UnitOfMeasure $unit
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductPrice newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductPrice newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductPrice query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductPrice whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductPrice whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductPrice whereMinimumSellingPrice($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductPrice wherePriceListId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductPrice whereProductId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductPrice whereSellingPrice($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductPrice whereUnitId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductPrice whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductPrice whereValidFrom($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductPrice whereValidUntil($value)
 * @mixin \Eloquent
 */
class ProductPrice extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'product_id',
        'price_list_id',
        'unit_id',
        'selling_price',
        'minimum_selling_price',
        'valid_from',
        'valid_until',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'selling_price' => 'decimal:4',
        'minimum_selling_price' => 'decimal:4',
        'valid_from' => 'datetime',
        'valid_until' => 'datetime',
    ];

    /**
     * Get the product that owns the price.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the price list for this price.
     */
    public function priceList(): BelongsTo
    {
        return $this->belongsTo(PriceList::class);
    }

    /**
     * Get the unit of measure for this price.
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(UnitOfMeasure::class);
    }
}
