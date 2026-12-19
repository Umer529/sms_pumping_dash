#!/bin/bash
set -e

echo "Building and deploying ZENIX SMS Pumping Platform..."
docker compose -f docker-compose.prod.yml up -d
docker compose -f docker-compose.prod.yml exec -T app php artisan migrate --force
docker compose -f docker-compose.prod.yml exec -T app php artisan sms:create-partitions --ahead=45

echo "Deployment complete."
