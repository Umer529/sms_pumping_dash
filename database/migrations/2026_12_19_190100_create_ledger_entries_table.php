<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
create table ledger_entries (
  id           bigserial primary key,
  user_id      bigint not null references users(id) on delete cascade,
  type         varchar(16) not null check (type in ('credit_note','payout','adjustment')),
  amount_cents bigint not null,
  ref_type     varchar(32),
  ref_id       bigint,
  memo         varchar(255),
  created_at   timestamptz not null default now()
);
create index ledger_user_time_idx on ledger_entries (user_id, created_at desc);
SQL);
    }

    public function down(): void
    {
        DB::unprepared('drop table if exists ledger_entries cascade');
    }
};
