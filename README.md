# CloudDesk

A multi-tenant customer support SaaS platform — Laravel API backend, Vue 3 (Options API) frontend.

## Stack

- **Backend:** Laravel 12, PHP 8.4, MySQL 8.4 LTS (via Docker locally — see note below),
  Sanctum, Spatie Laravel Permission, Redis.
- **Frontend:** Vue 3 (Options API, no `<script setup>`), Vite, Tailwind CSS v4, `@lucide/vue`,
  Vue Router, Pinia, Axios, Chart.js.

## Project layout

```
backend/                          Laravel API application
backend/database/documentation/   Schema and data-model documentation
frontend/                         Vue 3 SPA
docker-compose.yml                Local MySQL 8.4 dev database (Docker)
docs/                             Architecture, design system, and process docs
```

## Database note

The project brief calls for MySQL 8.4 LTS. This machine's only native database server is MariaDB
11.7 (already running on port 3306, used by every other project in `~/Sites`), and this machine's
Homebrew can't build `mysql@8.4` from source (its Xcode is too outdated for the required compiler).
Rather than silently substituting MariaDB or fighting the Homebrew/Xcode issue, CloudDesk runs real
MySQL 8.4 locally via Docker (`docker-compose.yml`), bound to `127.0.0.1:3307` so it never conflicts
with the MariaDB instance other projects depend on. Copy `.env.docker.example` to `.env.docker`
(gitignored) and fill in real credentials, then `docker compose --env-file .env.docker up -d`. See
`docs/PROGRESS.md` (Phase 4) for the full decision record.

## Getting started

### Backend

```bash
# 1. Start the local MySQL 8.4 database (Docker)
cp .env.docker.example .env.docker   # fill in real credentials first
docker compose --env-file .env.docker up -d

# 2. Set up Laravel
cd backend
composer install
cp .env.example .env   # if starting fresh; a configured .env already exists in this repo's history
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Backend runs at `http://localhost:8000`.

### Frontend

```bash
cd frontend
nvm use               # reads .nvmrc — Node 22
npm install
npm run dev
```

Frontend runs at `http://localhost:5173` (or the next free port).

## Documentation

- [`docs/design-system.md`](docs/design-system.md) — visual identity, design tokens, component specs.
- [`docs/PROGRESS.md`](docs/PROGRESS.md) — phase-by-phase build log, decisions, and next steps.
- [`docs/architecture.md`](docs/architecture.md) — added in a later phase.
- [`backend/database/documentation/schema.md`](backend/database/documentation/schema.md) — full
  database schema and the reasoning behind each table's shape.
