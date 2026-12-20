<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A named list of CLIs (sender ids) whose traffic earns no payout.
 * A range pointing at a list still delivers the SMS; only the payout
 * is zeroed and the message marked, so the block is auditable.
 */
class CliList extends Model
{
    protected $fillable = ['name', 'clis', 'created_by'];

    protected function casts(): array
    {
        return ['clis' => 'array'];
    }

    public function ranges(): HasMany
    {
        return $this->hasMany(NumberRange::class, 'cli_list_id');
    }

    /** Case-insensitive match against the list. */
    public function blocks(?string $cli): bool
    {
        if ($cli === null || $cli === '') {
            return false;
        }

        return in_array(mb_strtolower($cli), array_map('mb_strtolower', $this->clis ?? []), true);
    }
}
