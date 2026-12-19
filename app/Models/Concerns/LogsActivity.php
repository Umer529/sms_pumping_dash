<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;

/**
 * Writes an activity_log row on create/update/delete for the model.
 * Action is "<table>.<event>", e.g. "number_ranges.updated".
 */
trait LogsActivity
{
    public static function bootLogsActivity(): void
    {
        foreach (['created', 'updated', 'deleted'] as $event) {
            static::$event(function ($model) use ($event) {
                ActivityLog::record(
                    auth()->id(),
                    $model->getTable().'.'.$event,
                    $model->getKey() ? '#'.$model->getKey() : null,
                    request()?->ip()
                );
            });
        }
    }
}
