# SMPP Daemon

SMPP (Short Message Peer-to-Peer) protocol server for receiving SMS from providers.

## Running

```bash
npm install
npm start
```

Environment variables:
- `SMPP_PORT` - listen port (default: 2775)
- `REDIS_URL` - Redis connection string (default: redis://redis:6379)
- `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` - Postgres credentials

## Protocol

- **Bind**: Authenticates provider by `system_id` against `connections` table
- **deliver_sm**: Receives SMS, pushes to Redis stream `sms:inbound`
- **deliver_sm_resp**: Acknowledges receipt (command_status 0 = success)

## Signals

- **SIGTERM**: Graceful shutdown, drains all connections before exit
