<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Append-only record of every balance movement. Amounts are in cents and
 * signed: positive credits the user, negative pays them out.
 */
class LedgerEntry extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'type',
        'amount_cents',
        'ref_type',
        'ref_id',
        'memo',
    ];

    protected function casts(): array
    {
        return ['amount_cents' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
