<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
create table users (
  id            bigserial primary key,
  parent_id     bigint references users(id) on delete set null,
  role          varchar(8) not null check (role in ('admin','manager','agent','client','test')),
  username      varchar(64) not null unique,
  password      varchar(255) not null,
  name          varchar(120),
  company       varchar(120),
  email         varchar(190),
  phone         varchar(32),
  skype         varchar(64),
  address       varchar(255),
  country       char(2),
  currency      char(3) not null default 'USD',
  api_token     varchar(64) unique,
  balance_cents bigint not null default 0,
  status        varchar(8) not null default 'active' check (status in ('active','disabled')),
  last_login_at timestamptz,
  last_ip       inet,
  remember_token varchar(100),
  created_at    timestamptz not null default now(),
  updated_at    timestamptz not null default now()
);
create index users_role_status_idx on users (role, status);
create index users_parent_idx on users (parent_id);

create table password_reset_tokens (
  email      varchar(190) primary key,
  token      varchar(255) not null,
  created_at timestamptz
);

create table sessions (
  id            varchar(255) primary key,
  user_id       bigint references users(id) on delete cascade,
  ip_address    varchar(45),
  user_agent    text,
  payload       text not null,
  last_activity integer not null
);
create index sessions_user_id_idx on sessions (user_id);
create index sessions_last_activity_idx on sessions (last_activity);
SQL);
    }

    public function down(): void
    {
        DB::unprepared('drop table if exists sessions, password_reset_tokens, users cascade');
    }
};
