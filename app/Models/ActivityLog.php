<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Append-only audit trail. Phase 4 adds the observer trait and the prune
 * command; this is the minimum the login flow needs.
 */
class ActivityLog extends Model
{
    protected $table = 'activity_log';

    public const UPDATED_AT = null;

    protected $fillable = [
        'actor_id',
        'action',
        'detail',
        'ip',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * Record an action. Auditing must never be the reason a request fails,
     * so a write error is swallowed rather than propagated.
     */
    public static function record(
        ?int $actorId,
        string $action,
        ?string $detail = null,
        ?string $ip = null
    ): void {
        try {
            static::create([
                'actor_id' => $actorId,
                'action' => $action,
                'detail' => $detail !== null ? mb_substr($detail, 0, 255) : null,
                'ip' => $ip,
            ]);
        } catch (\Throwable) {
            // intentionally ignored
        }
    }
}
