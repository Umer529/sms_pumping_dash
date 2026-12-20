<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One billing document for a user's delivered traffic over a closed cycle
 * window. Generating it credits the user's balance; completing it pays out
 * and debits the balance again.
 */
class CreditNote extends Model
{
    protected $fillable = [
        'user_id',
        'role',
        'payment_term',
        'period_start',
        'period_end',
        'sms_count',
        'amount',
        'currency',
        'due_date',
        'status',
        'filename',
        'generated_at',
        'completed_at',
        'completed_by',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'due_date' => 'date',
            'generated_at' => 'datetime',
            'completed_at' => 'datetime',
            'amount' => 'decimal:2',
            'sms_count' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** "CN-00001", the reference number shown in the For column. */
    public function reference(): string
    {
        return 'CN-' . str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    public function amountCents(): int
    {
        return (int) round((float) $this->amount * 100);
    }
}
