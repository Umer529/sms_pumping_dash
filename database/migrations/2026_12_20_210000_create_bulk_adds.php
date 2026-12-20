<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
alter table numbers
  add column client_payout numeric(10,4),
  add column client_term   varchar(8);

create table bulk_adds (
  id           bigserial primary key,
  agent_id     bigint not null references users(id) on delete cascade,
  client_id    bigint references users(id) on delete set null,
  range_names  text not null,
  client_rate  numeric(10,4),
  payment_term varchar(8) not null,
  requested    integer not null,
  given        integer not null,
  msisdns      jsonb not null default '[]',
  created_at   timestamptz not null default now()
);
create index bulk_adds_agent_time_idx on bulk_adds (agent_id, created_at desc);
SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
drop table if exists bulk_adds;
alter table numbers drop column if exists client_payout, drop column if exists client_term;
SQL);
    }
};
