<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
create table cli_lists (
  id         bigserial primary key,
  name       varchar(120) not null unique,
  clis       jsonb not null default '[]',
  created_by bigint references users(id) on delete set null,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);
alter table number_ranges
  add column cli_list_id bigint references cli_lists(id) on delete set null;
alter table sms_messages drop constraint sms_messages_reject_reason_check;
alter table sms_messages add constraint sms_messages_reject_reason_check
  check (reject_reason in ('no_range','daily_cap','range_full','provider_error','cli_blocked'));
SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
alter table sms_messages drop constraint sms_messages_reject_reason_check;
alter table sms_messages add constraint sms_messages_reject_reason_check
  check (reject_reason in ('no_range','daily_cap','range_full','provider_error'));
alter table number_ranges drop column if exists cli_list_id;
drop table if exists cli_lists cascade;
SQL);
    }
};
