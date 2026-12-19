<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
create table settings (
  key        varchar(64) primary key,
  value      text,
  updated_by bigint references users(id) on delete set null,
  updated_at timestamptz not null default now()
);
SQL);
    }

    public function down(): void
    {
        DB::unprepared('drop table if exists settings cascade');
    }
};
