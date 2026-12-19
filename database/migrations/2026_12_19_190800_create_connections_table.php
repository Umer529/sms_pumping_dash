<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
create table connections (
  id           bigserial primary key,
  kind         varchar(14) not null
               check (kind in ('smpp_receive','smpp_send','http_receive','http_send','cr_api')),
  name         varchar(120) not null,
  mode         varchar(6) check (mode in ('server','client')),
  host         varchar(190),
  port         integer,
  system_id    varchar(64),
  password     text,
  bind_type    varchar(16),
  ip_whitelist jsonb,
  url          varchar(255),
  headers      jsonb,
  field_map    jsonb,
  poll_seconds smallint not null default 1,
  owner_id     bigint references users(id) on delete set null,
  state        varchar(10) not null default 'stopped'
               check (state in ('stopped','listening','bound','error')),
  enabled      boolean not null default true,
  in_count     bigint not null default 0,
  out_count    bigint not null default 0,
  fail_count   bigint not null default 0,
  last_hit_at  timestamptz,
  created_at   timestamptz not null default now(),
  updated_at   timestamptz not null default now()
);
create index connections_kind_idx on connections (kind, enabled);
SQL);
    }

    public function down(): void
    {
        DB::unprepared('drop table if exists connections cascade');
    }
};
