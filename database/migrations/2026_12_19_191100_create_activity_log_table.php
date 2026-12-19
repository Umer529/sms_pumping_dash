<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
create table activity_log (
  id         bigserial primary key,
  actor_id   bigint references users(id) on delete set null,
  action     varchar(32) not null,
  detail     varchar(255),
  ip         inet,
  created_at timestamptz not null default now()
);
create index activity_actor_time_idx on activity_log (actor_id, created_at desc);
SQL);
    }

    public function down(): void
    {
        DB::unprepared('drop table if exists activity_log cascade');
    }
};
