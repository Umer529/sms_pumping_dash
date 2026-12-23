<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** What each SMS pays the client it landed on; that share comes out of the agent's payout. */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('alter table sms_messages add column client_payout numeric(10,4) not null default 0');
    }

    public function down(): void
    {
        DB::unprepared('alter table sms_messages drop column if exists client_payout');
    }
};
