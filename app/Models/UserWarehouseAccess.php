<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property int $warehouse_id
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property-read \App\Models\User $user
 * @property-read \App\Models\Warehouse $warehouse
 * @method static \Illuminate\Database\Eloquent\Builder<static>|UserWarehouseAccess newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|UserWarehouseAccess newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|UserWarehouseAccess query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|UserWarehouseAccess whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|UserWarehouseAccess whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|UserWarehouseAccess whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|UserWarehouseAccess whereUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|UserWarehouseAccess whereWarehouseId($value)
 * @mixin \Eloquent
 */
class UserWarehouseAccess extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'warehouse_id',
    ];

    /**
     * Get the user that has this warehouse access.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the warehouse that can be accessed.
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }
}
