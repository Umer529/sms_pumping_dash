<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * Who the current request is allowed to see.
 *
 * This is the single source of truth for row visibility. Controllers never
 * decide scope themselves; they call constrain() (directly or via the
 * BelongsToAccount global scope) and get back a query that can only reach
 * rows the actor owns.
 *
 * The deliberate default is paranoid: an unset or unrecognised context
 * yields `1 = 0`, i.e. zero rows. A bug must never degrade into "show the
 * whole table".
 */
class AccountContext
{
    public const ROLE_ADMIN = 'admin';

    public const ROLE_MANAGER = 'manager';

    public const ROLE_AGENT = 'agent';

    public const ROLE_CLIENT = 'client';

    public const ROLE_TEST = 'test';

    public const ROLES = [
        self::ROLE_ADMIN,
        self::ROLE_MANAGER,
        self::ROLE_AGENT,
        self::ROLE_CLIENT,
        self::ROLE_TEST,
    ];

    /**
     * Cache of the visible-id set, computed lazily because a manager's
     * subtree costs a query and most requests only need it once.
     *
     * @var list<int>|null
     */
    private ?array $visibleIds = null;

    public function __construct(
        public readonly ?int $userId = null,
        public readonly ?string $role = null,
    ) {}

    public static function forUser(?User $user): self
    {
        if (! $user) {
            return new self;
        }

        return new self($user->getKey(), $user->role);
    }

    /** No user resolved yet — the "see nothing" context. */
    public static function none(): self
    {
        return new self;
    }

    public function isSet(): bool
    {
        return $this->userId !== null
            && $this->role !== null
            && in_array($this->role, self::ROLES, true);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function is(string ...$roles): bool
    {
        return $this->role !== null && in_array($this->role, $roles, true);
    }

    /**
     * Admin sees every row, so scoping is skipped entirely rather than
     * being expressed as a giant id list.
     */
    public function seesEverything(): bool
    {
        return $this->isAdmin();
    }

    /**
     * Every user id this context may see rows for.
     *
     * - admin   : not used, seesEverything() short-circuits first
     * - manager : self + own agents + those agents' clients
     * - agent   : self + own clients
     * - client  : self
     * - test    : self
     *
     * @return list<int>
     */
    public function visibleUserIds(): array
    {
        if ($this->visibleIds !== null) {
            return $this->visibleIds;
        }

        if (! $this->isSet()) {
            return $this->visibleIds = [];
        }

        $ids = match ($this->role) {
            self::ROLE_ADMIN => [],
            self::ROLE_MANAGER => $this->descendants(2),
            self::ROLE_AGENT => $this->descendants(1),
            self::ROLE_CLIENT, self::ROLE_TEST => [$this->userId],
            default => [],
        };

        return $this->visibleIds = $ids;
    }

    /**
     * Walk the parent_id chain downwards a fixed number of generations.
     * Bounded depth keeps this to at most two cheap indexed queries and
     * makes an accidental parent cycle impossible to turn into a hang.
     *
     * @return list<int>
     */
    private function descendants(int $generations): array
    {
        $all = [$this->userId];
        $frontier = [$this->userId];

        for ($i = 0; $i < $generations && $frontier !== []; $i++) {
            $frontier = User::query()
                ->withoutGlobalScopes()
                ->whereIn('parent_id', $frontier)
                ->pluck('id')
                ->map(static fn ($id) => (int) $id)
                ->reject(static fn (int $id) => in_array($id, $all, true))
                ->values()
                ->all();

            $all = array_merge($all, $frontier);
        }

        return array_values(array_unique($all));
    }

    /**
     * Constrain a query to this context.
     *
     * @param  EloquentBuilder<covariant \Illuminate\Database\Eloquent\Model>|QueryBuilder  $query
     * @param  list<string>  $columns  Owner columns on the table, ORed together.
     *                                 A row is visible if any one of them points
     *                                 at a visible user.
     */
    public function constrain(EloquentBuilder|QueryBuilder $query, array $columns): EloquentBuilder|QueryBuilder
    {
        if ($this->seesEverything()) {
            return $query;
        }

        // Unset context, unknown role, or a table with no owner column:
        // return nothing rather than everything.
        if (! $this->isSet() || $columns === []) {
            return $query->whereRaw('1 = 0');
        }

        $ids = $this->visibleUserIds();

        if ($ids === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function ($q) use ($columns, $ids) {
            foreach ($columns as $column) {
                $q->orWhereIn($column, $ids);
            }
        });
    }
}
