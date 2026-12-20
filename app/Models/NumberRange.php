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
        'mgr_rate_1_1',
        'mgr_rate_7_1',
        'mgr_rate_7_7',
        'mgr_rate_15_15',
        'mgr_rate_15_30',
        'mgr_rate_30_15',
        'mgr_rate_30_30',
        'mgr_rate_30_45',
        'mgr_rate_30_60',
        'daily_limit',
        'weekly_limit',
        'test_number_count',
        'test_number',
        'default_term',
        'connection_id',
        'cli_list_id',
        'allow_self_alloc',
        'max_per_agent',
        'disabled_terms',
        'memo',
        'active',
        'created_by',
    ];

    /** Term label => agent rate column. */
    public const TERMS = [
        '1/1' => 'rate_1_1', '7/1' => 'rate_7_1', '7/7' => 'rate_7_7',
        '15/15' => 'rate_15_15', '15/30' => 'rate_15_30', '30/15' => 'rate_30_15',
        '30/30' => 'rate_30_30', '30/45' => 'rate_30_45', '30/60' => 'rate_30_60',
    ];

    /** Agent rate for a term like "7/7"; 0 for an unknown term. */
    public function rateForTerm(string $term): string
    {
        $col = self::TERMS[$term] ?? null;

        return $col ? (string) $this->$col : '0.0000';
    }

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
            'allow_self_alloc' => 'boolean',
            'disabled_terms' => 'array',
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

    public function cliList(): BelongsTo
    {
        return $this->belongsTo(CliList::class);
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
