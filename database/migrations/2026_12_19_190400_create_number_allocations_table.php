<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
create table number_allocations (
  id            bigserial primary key,
  agent_id      bigint not null references users(id) on delete cascade,
  range_id      bigint not null references number_ranges(id) on delete cascade,
  requested     integer not null,
  given         integer not null,
  payment_term  varchar(8) not null,
  agent_payout  numeric(10,4) not null,
  auto_unassign_days smallint,
  filename      varchar(190),
  allocated_by  bigint references users(id) on delete set null,
  allocated_at  timestamptz not null default now(),
  released_at   timestamptz
);
create index alloc_agent_time_idx on number_allocations (agent_id, allocated_at desc);
SQL);
    }

    public function down(): void
    {
        DB::unprepared('drop table if exists number_allocations cascade');
    }
};
