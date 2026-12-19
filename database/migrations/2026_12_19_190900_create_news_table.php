<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
create table news (
  id         bigserial primary key,
  headline   varchar(190) not null,
  body       text not null,
  audience   varchar(8) not null check (audience in ('clients','agents','everyone')),
  created_by bigint references users(id) on delete set null,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);
create index news_audience_time_idx on news (audience, created_at desc);
SQL);
    }

    public function down(): void
    {
        DB::unprepared('drop table if exists news cascade');
    }
};
