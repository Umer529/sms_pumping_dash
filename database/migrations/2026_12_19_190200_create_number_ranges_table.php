<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
create table number_ranges (
  id            bigserial primary key,
  name          varchar(120) not null,
  country_code  char(2) not null,
  country_name  varchar(80) not null,
  operator      varchar(80),
  prefix        varchar(8) not null,
  currency      char(3) not null default 'USD',
  billing_cycle varchar(10) not null default 'weekly'
                check (billing_cycle in ('daily','weekly','biweekly','monthly')),
  provider_rate numeric(10,4) not null default 0,
  rate_1_1   numeric(10,4) not null default 0,
  rate_7_1   numeric(10,4) not null default 0,
  rate_7_7   numeric(10,4) not null default 0,
  rate_15_15 numeric(10,4) not null default 0,
  rate_15_30 numeric(10,4) not null default 0,
  rate_30_15 numeric(10,4) not null default 0,
  rate_30_30 numeric(10,4) not null default 0,
  rate_30_45 numeric(10,4) not null default 0,
  rate_30_60 numeric(10,4) not null default 0,
  daily_limit  smallint not null default 40,
  weekly_limit smallint not null default 0,
  test_number_count smallint not null default 3,
  memo         varchar(255),
  active       boolean not null default true,
  created_by   bigint references users(id) on delete set null,
  created_at   timestamptz not null default now(),
  updated_at   timestamptz not null default now()
);
create unique index ranges_prefix_idx on number_ranges (country_code, prefix);
SQL);
    }

    public function down(): void
    {
        DB::unprepared('drop table if exists number_ranges cascade');
    }
};
