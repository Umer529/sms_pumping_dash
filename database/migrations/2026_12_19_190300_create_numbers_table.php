<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
-- Trigram indexes below need pg_trgm; a fresh database will not have it.
create extension if not exists pg_trgm;

create table numbers (
  id                 bigserial primary key,
  range_id           bigint not null references number_ranges(id) on delete cascade,
  msisdn             varchar(20) not null,
  status             varchar(10) not null default 'free'
                     check (status in ('free','assigned','test','in_use')),
  assigned_agent_id  bigint references users(id) on delete set null,
  assigned_client_id bigint references users(id) on delete set null,
  payment_term       varchar(8),
  agent_payout       numeric(10,4) not null default 0,
  allocated_at       timestamptz,
  auto_unassign_at   timestamptz,
  daily_count        integer not null default 0,
  weekly_count       integer not null default 0,
  count_reset_on     date,
  last_sms_at        timestamptz,
  created_at         timestamptz not null default now(),
  updated_at         timestamptz not null default now()
);
create unique index numbers_range_msisdn_idx on numbers (range_id, msisdn);
create index numbers_free_idx on numbers (range_id, id) where status = 'free';
create index numbers_agent_idx on numbers (assigned_agent_id, status);
create index numbers_client_idx on numbers (assigned_client_id, status);
create index numbers_msisdn_trgm_idx on numbers using gin (msisdn gin_trgm_ops);
SQL);
    }

    public function down(): void
    {
        DB::unprepared('drop table if exists numbers cascade');
    }
};
