<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An agent's request to be paid out, which the admin approves and confirms. */
class PaymentRequest extends Model
{
    protected $fillable = [
        'user_id',
        'amount',
        'currency',
        'mode',
        'details',
        'remarks',
        'status',
        'paid_amount',
        'updated_by',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
