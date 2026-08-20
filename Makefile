.PHONY: setup up down restart logs test test-backend test-frontend lint analyse build e2e migrate fresh

setup:
	cp -n backend/.env.example backend/.env || true
	docker compose build
	docker compose up -d postgres redis
	docker compose run --rm app composer install
	docker compose run --rm app php artisan key:generate
	docker compose run --rm app php artisan migrate --seed
	docker compose up -d

up:
	docker compose up -d

down:
	docker compose down

restart:
	docker compose down && docker compose up -d

logs:
	docker compose logs -f

migrate:
	docker compose exec app php artisan migrate

fresh:
	docker compose exec app php artisan migrate:fresh --seed

test-backend:
	docker compose exec app composer test

test-frontend:
	docker compose exec frontend npm run test

test: test-backend test-frontend

lint:
	docker compose exec app composer lint
	docker compose exec frontend npm run lint

analyse:
	docker compose exec app composer analyse
	docker compose exec frontend npm run typecheck

build:
	docker compose exec frontend npm run build

e2e:
	docker compose exec frontend npm run e2e
