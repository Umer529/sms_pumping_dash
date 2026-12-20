<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
create table connection_logs (
  id            bigserial primary key,
  connection_id bigint not null references connections(id) on delete cascade,
  level         varchar(5) not null default 'info'
                check (level in ('info','warn','error','debug')),
  event         varchar(32) not null,
  message       text not null,
  remote_ip     varchar(45),
  created_at    timestamptz not null default now()
);
create index connection_logs_conn_idx on connection_logs (connection_id, created_at desc);

alter table connections add column last_error text;
SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
drop table if exists connection_logs cascade;
alter table connections drop column if exists last_error;
SQL);
    }
};
