.PHONY: up down logs services dev-backend dev-queue dev-frontend setup fresh lint format test

## Full dockerized stack (what an evaluator runs)
up:
	docker compose up -d --build

down:
	docker compose down

logs:
	docker compose logs -f

## Hybrid development: infra in Docker, PHP and Node on the host
services:
	docker compose up -d mysql mailpit

setup:
	cd backend && [ -f .env ] || cp .env.example .env
	cd backend && composer install && php artisan key:generate --no-interaction && php artisan migrate --seed
	cd frontend && pnpm install

## Rebuild the dev database from scratch with demo data
fresh:
	cd backend && php artisan migrate:fresh --seed

dev-backend:
	cd backend && php artisan serve --port=8000

dev-queue:
	cd backend && php artisan queue:work --tries=3 --backoff=10

dev-frontend:
	cd frontend && pnpm dev

test:
	cd backend && php artisan test
	cd frontend && pnpm test:unit --run

## Code style: check (CI-friendly) and auto-fix
lint:
	cd backend && vendor/bin/pint --test
	cd frontend && pnpm lint

format:
	cd backend && vendor/bin/pint
	cd frontend && pnpm format
