<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
create table credit_notes (
  id            bigserial primary key,
  user_id       bigint not null references users(id) on delete cascade,
  role          varchar(8) not null,
  payment_term  varchar(8) not null,
  period_start  date not null,
  period_end    date not null,
  sms_count     integer not null,
  amount        numeric(14,2) not null,
  currency      char(3) not null,
  due_date      date not null,
  status        varchar(10) not null default 'pending'
                check (status in ('pending','requested','paid','complete')),
  filename      varchar(190),
  generated_at  timestamptz not null default now(),
  completed_at  timestamptz,
  completed_by  bigint references users(id) on delete set null,
  created_at    timestamptz not null default now(),
  updated_at    timestamptz not null default now()
);
create unique index credit_idem_idx
  on credit_notes (user_id, payment_term, period_start, period_end);
SQL);
    }

    public function down(): void
    {
        DB::unprepared('drop table if exists credit_notes cascade');
    }
};
