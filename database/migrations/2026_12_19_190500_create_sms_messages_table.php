<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
create table sms_messages (
  id              bigserial,
  msisdn          varchar(20) not null,
  cli             varchar(64),
  message         text,
  provider        varchar(64),
  source          varchar(8) not null check (source in ('smpp','http','cr_api')),
  status          varchar(10) not null check (status in ('delivered','rejected','failed')),
  reject_reason   varchar(16)
                  check (reject_reason in ('no_range','daily_cap','range_full','provider_error')),
  range_id        bigint references number_ranges(id) on delete set null,
  number_id       bigint references numbers(id) on delete set null,
  manager_id      bigint references users(id) on delete set null,
  agent_id        bigint references users(id) on delete set null,
  client_id       bigint references users(id) on delete set null,
  provider_rate   numeric(10,4) not null default 0,
  manager_payout  numeric(10,4) not null default 0,
  agent_payout    numeric(10,4) not null default 0,
  admin_payout    numeric(10,4) not null default 0,
  currency        char(3) not null default 'USD',
  received_at     timestamptz not null default now(),
  primary key (id, received_at)
) partition by range (received_at);
create index sms_time_idx on sms_messages (received_at desc);
create index sms_agent_time_idx on sms_messages (agent_id, received_at desc);
create index sms_range_time_idx on sms_messages (range_id, received_at desc);
create index sms_msisdn_time_idx on sms_messages (msisdn, received_at desc);
create index sms_status_idx on sms_messages (status);
create index sms_cli_trgm_idx on sms_messages using gin (cli gin_trgm_ops);
SQL);

        // Bootstrap partitions so the table is writable immediately. The
        // SmsPartitionManager (phase 11) takes over from here.
        $start = new DateTimeImmutable('first day of last month 00:00:00');

        for ($i = 0; $i < 4; $i++) {
            $from = $start->modify("+{$i} month");
            $to = $from->modify('+1 month');
            $name = 'sms_messages_'.$from->format('Y_m');

            DB::unprepared(sprintf(
                "create table if not exists %s partition of sms_messages for values from ('%s') to ('%s');",
                $name,
                $from->format('Y-m-d H:i:s'),
                $to->format('Y-m-d H:i:s')
            ));
        }
    }

    public function down(): void
    {
        DB::unprepared('drop table if exists sms_messages cascade');
    }
};
