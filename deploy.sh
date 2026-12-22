#!/bin/bash
set -e

echo "Building and deploying ZENIX SMS Pumping Platform..."
# The layout loads Vite assets; build them into public/build so both the
# app image (manifest) and nginx (static files) get them.
docker run --rm -v "$PWD":/app -w /app node:22-alpine sh -c "npm ci && npm run build"
docker compose -f docker-compose.prod.yml up -d --build
docker compose -f docker-compose.prod.yml exec -T app php artisan migrate --force
docker compose -f docker-compose.prod.yml exec -T app php artisan sms:create-partitions --ahead=45

echo "Deployment complete."
