<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
alter table number_ranges
  add column test_number     varchar(20),
  add column default_term    varchar(8) not null default '7/7',
  add column connection_id   bigint references connections(id) on delete set null,
  add column allow_self_alloc boolean not null default true,
  add column max_per_agent   integer not null default 0,
  add column disabled_terms  jsonb not null default '[]',
  add column mgr_rate_1_1    numeric(10,4) not null default 0,
  add column mgr_rate_7_1    numeric(10,4) not null default 0,
  add column mgr_rate_7_7    numeric(10,4) not null default 0,
  add column mgr_rate_15_15  numeric(10,4) not null default 0,
  add column mgr_rate_15_30  numeric(10,4) not null default 0,
  add column mgr_rate_30_15  numeric(10,4) not null default 0,
  add column mgr_rate_30_30  numeric(10,4) not null default 0,
  add column mgr_rate_30_45  numeric(10,4) not null default 0,
  add column mgr_rate_30_60  numeric(10,4) not null default 0;
alter table number_allocations
  add column msisdns jsonb;
SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
alter table number_ranges
  drop column if exists test_number,
  drop column if exists default_term,
  drop column if exists connection_id,
  drop column if exists allow_self_alloc,
  drop column if exists max_per_agent,
  drop column if exists disabled_terms,
  drop column if exists mgr_rate_1_1,
  drop column if exists mgr_rate_7_1,
  drop column if exists mgr_rate_7_7,
  drop column if exists mgr_rate_15_15,
  drop column if exists mgr_rate_15_30,
  drop column if exists mgr_rate_30_15,
  drop column if exists mgr_rate_30_30,
  drop column if exists mgr_rate_30_45,
  drop column if exists mgr_rate_30_60;
alter table number_allocations drop column if exists msisdns;
SQL);
    }
};
