<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $product_id
 * @property int $unit_id
 * @property string $barcode
 * @property bool $is_primary
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property-read \App\Models\Product $product
 * @property-read \App\Models\UnitOfMeasure $unit
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductBarcode newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductBarcode newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductBarcode query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductBarcode whereBarcode($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductBarcode whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductBarcode whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductBarcode whereIsPrimary($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductBarcode whereProductId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductBarcode whereUnitId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductBarcode whereUpdatedAt($value)
 * @mixin \Eloquent
 */
class ProductBarcode extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'product_id',
        'unit_id',
        'barcode',
        'is_primary',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_primary' => 'boolean',
    ];

    /**
     * Get the product that owns the barcode.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the unit of measure for the barcode.
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(UnitOfMeasure::class);
    }
}
