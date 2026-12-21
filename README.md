# ZENIX SMS Pumping Platform

Complete SMS aggregation and distribution platform built on Laravel 11, PostgreSQL, Redis, and SMPP.

## Quick Start

```bash
docker compose -f docker-compose.prod.yml up -d
docker compose -f docker-compose.prod.yml exec -T app php artisan migrate --force
docker compose -f docker-compose.prod.yml exec -T app php artisan sms:create-partitions --ahead=45
```

## Architecture

- **Backend**: Laravel 11 + PostgreSQL 16 (partitioned SMS tables)
- **Queue**: Redis Streams + Laravel Queues
- **SMPP**: PHP gateway (`php artisan smpp:daemon`) on ports 2775-2799
- **WhatsApp bot**: Node.js + Baileys daemon (`wa-bot/`)
- **Cache**: Redis
- **Frontend**: Blade + Tailwind + Alpine

## Key Features

✓ Number pool management with 9-tier rate configuration
✓ Concurrent allocation with pessimistic locking (zero duplicates)  
✓ SMS ingest with longest-prefix matching and daily caps
✓ Partition-based SMS message archival
✓ HTTP and SMPP provider integration
✓ Activity logging and audit trail
✓ Agent/Manager/Admin role-based access

## Testing

```bash
php artisan test
```

## Deployment

```bash
./deploy.sh
```
