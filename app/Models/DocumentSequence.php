<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property int|null $branch_id
 * @property string $document_type
 * @property string $prefix
 * @property int $year
 * @property int $next_number
 * @property int $padding
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property-read \App\Models\Branch|null $branch
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentSequence newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentSequence newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentSequence query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentSequence whereBranchId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentSequence whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentSequence whereDocumentType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentSequence whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentSequence whereNextNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentSequence wherePadding($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentSequence wherePrefix($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentSequence whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentSequence whereYear($value)
 * @mixin \Eloquent
 */
class DocumentSequence extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'branch_id',
        'document_type',
        'prefix',
        'year',
        'next_number',
        'padding',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'year' => 'integer',
        'next_number' => 'integer',
        'padding' => 'integer',
    ];

    /**
     * Get the branch that owns the sequence.
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Generate the next document number for the given type and branch.
     *
     * Uses row-level locking to prevent duplicate numbers.
     *
     * @param  string  $documentType  The document type (e.g. 'sales_invoice')
     * @param  int|null  $branchId  The branch ID or null for company-wide sequences
     * @param  int|null  $year  The document year; defaults to the current year
     * @return string The formatted document number (e.g. 'INV-000001')
     */
    public static function next(string $documentType, ?int $branchId = null, ?int $year = null): string
    {
        $year ??= (int) date('Y');

        return DB::transaction(function () use ($documentType, $branchId, $year) {
            $sequence = static::where('document_type', $documentType)
                ->where('branch_id', $branchId)
                ->where('year', $year)
                ->lockForUpdate()
                ->first();

            if ($sequence === null) {
                $sequence = static::create([
                    'branch_id' => $branchId,
                    'document_type' => $documentType,
                    'prefix' => strtoupper($documentType)
                        ->before('_')
                        ->whenEmpty(fn () => 'DOC'),
                    'year' => $year,
                    'next_number' => 1,
                    'padding' => 6,
                ]);
            }

            $number = $sequence->next_number;
            $sequence->increment('next_number');

            return sprintf('%s-%0'.$sequence->padding.'d', $sequence->prefix, $number);
        });
    }
}
