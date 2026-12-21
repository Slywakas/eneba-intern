# Marketplace (Eneba intern assignment)

Requirements: [ASSIGNMENT.md](ASSIGNMENT.md) · Plan: [PLAN.md](PLAN.md) ·
Design reference: [DESIGN.md](DESIGN.md) · AI history: [chat-logs](chat-logs/README.md)

- `backend/`: Laravel (PHP 8.3) JSON API with SQLite
- `frontend/`: React, TypeScript, Vite

## Run locally

Needs PHP 8.3+ with `pdo_sqlite`, Composer and Node.js.

```sh
cd backend
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

In a second terminal:

```sh
cd frontend
npm install
npm run dev
```

Open http://localhost:5173. Tests: `php artisan test` in `backend/`.
