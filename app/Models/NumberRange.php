<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A pool of phone numbers from one carrier / route.
 * Nine rates with SD/SW (Send Daily / Send Weekly) limits per tier.
 */
class NumberRange extends Model
{
    /** @use HasFactory<\Database\Factories\NumberRangeFactory> */
    use HasFactory;

    protected $table = 'number_ranges';

    protected $fillable = [
        'name',
        'country_code',
        'country_name',
        'operator',
        'prefix',
        'currency',
        'billing_cycle',
        'provider_rate',
        'rate_1_1',
        'rate_7_1',
        'rate_7_7',
        'rate_15_15',
        'rate_15_30',
        'rate_30_15',
        'rate_30_30',
        'rate_30_45',
        'rate_30_60',
        'daily_limit',
        'weekly_limit',
        'test_number_count',
        'memo',
        'active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'rate_1_1' => 'decimal:4',
            'rate_7_1' => 'decimal:4',
            'rate_7_7' => 'decimal:4',
            'rate_15_15' => 'decimal:4',
            'rate_15_30' => 'decimal:4',
            'rate_30_15' => 'decimal:4',
            'rate_30_30' => 'decimal:4',
            'rate_30_45' => 'decimal:4',
            'rate_30_60' => 'decimal:4',
            'provider_rate' => 'decimal:4',
            'active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function numbers(): HasMany
    {
        return $this->hasMany(Number::class, 'range_id');
    }

    /** Label for lists: country + prefix */
    public function getDisplayNameAttribute(): string
    {
        return "{$this->country_code}-{$this->prefix}";
    }

    /** All nine rates in display order */
    public function rates(): array
    {
        return [
            'rate_1_1' => $this->rate_1_1,
            'rate_7_1' => $this->rate_7_1,
            'rate_7_7' => $this->rate_7_7,
            'rate_15_15' => $this->rate_15_15,
            'rate_15_30' => $this->rate_15_30,
            'rate_30_15' => $this->rate_30_15,
            'rate_30_30' => $this->rate_30_30,
            'rate_30_45' => $this->rate_30_45,
            'rate_30_60' => $this->rate_30_60,
        ];
    }
}
