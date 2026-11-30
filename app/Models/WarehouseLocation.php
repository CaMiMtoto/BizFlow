<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $warehouse_id
 * @property int|null $parent_id
 * @property string $code
 * @property string $name
 * @property string $location_type
 * @property string $status
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, WarehouseLocation> $children
 * @property-read int|null $children_count
 * @property-read WarehouseLocation|null $parent
 * @property-read Warehouse $warehouse
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|WarehouseLocation newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|WarehouseLocation newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|WarehouseLocation query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|WarehouseLocation whereCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|WarehouseLocation whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|WarehouseLocation whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|WarehouseLocation whereLocationType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|WarehouseLocation whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|WarehouseLocation whereParentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|WarehouseLocation whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|WarehouseLocation whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|WarehouseLocation whereWarehouseId($value)
 *
 * @mixin \Eloquent
 */
class WarehouseLocation extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'warehouse_id',
        'parent_id',
        'code',
        'name',
        'location_type',
        'status',
    ];

    /**
     * Get the warehouse that owns the location.
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    /**
     * Get the parent location.
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(WarehouseLocation::class, 'parent_id');
    }

    /**
     * Get the child locations.
     */
    public function children(): HasMany
    {
        return $this->hasMany(WarehouseLocation::class, 'parent_id');
    }
}
