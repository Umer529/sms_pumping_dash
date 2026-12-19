<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
create table payment_requests (
  id          bigserial primary key,
  user_id     bigint not null references users(id) on delete cascade,
  amount      numeric(14,2) not null,
  currency    char(3) not null,
  mode        varchar(32) not null,
  details     varchar(190),
  remarks     varchar(255),
  status      varchar(10) not null default 'pending'
              check (status in ('pending','approved','paid','rejected')),
  paid_amount numeric(14,2) not null default 0,
  updated_by  bigint references users(id) on delete set null,
  paid_at     timestamptz,
  created_at  timestamptz not null default now(),
  updated_at  timestamptz not null default now()
);
create index payment_requests_user_idx on payment_requests (user_id, created_at desc);
SQL);
    }

    public function down(): void
    {
        DB::unprepared('drop table if exists payment_requests cascade');
    }
};
