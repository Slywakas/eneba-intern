# Marketplace (Eneba intern assignment)

Requirements: [ASSIGNMENT.md](ASSIGNMENT.md) · Plan: [PLAN.md](PLAN.md) ·
Design reference: [DESIGN.md](DESIGN.md) · AI history: [chat-logs](chat-logs/README.md)

**Live site:** https://56-228-38-201.sslip.io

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

## Try a purchase

Create an account with any made-up email address (nothing is sent to it), add an offer to the
cart and choose one of the test cards. One is accepted and two are declined, to show how a
failed payment looks. No real card details are asked for, and the keys do not activate anything.

## Deployment

The site runs on one small AWS EC2 server (Ubuntu 24.04, free plan). Caddy serves the built
React app and passes `/api` to PHP, so both share one address and the session cookie needs no
CORS setup. SQLite, the settings and the logs are in `/srv/raktas/shared`, outside the
releases, so accounts and orders survive restarts and new versions.

```sh
bash deploy/deploy.sh 56-228-38-201.sslip.io
```

This publishes the last commit. `deploy/setup-server.sh` prepares a new server once.
