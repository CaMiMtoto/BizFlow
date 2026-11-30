<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property int $branch_id
 * @property bool $is_default
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property-read \App\Models\Branch $branch
 * @property-read \App\Models\User $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|UserBranchAccess newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|UserBranchAccess newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|UserBranchAccess query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|UserBranchAccess whereBranchId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|UserBranchAccess whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|UserBranchAccess whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|UserBranchAccess whereIsDefault($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|UserBranchAccess whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|UserBranchAccess whereUserId($value)
 * @mixin \Eloquent
 */
class UserBranchAccess extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'branch_id',
        'is_default',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_default' => 'boolean',
    ];

    /**
     * Get the user that has this branch access.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the branch that can be accessed.
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
