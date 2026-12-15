# Trade Backend

A Laravel REST API for a trading platform: user authentication, withdrawal requests and an admin API for managing users.

## Features

- Register / login / logout with **Laravel Sanctum** token auth
- `GET /api/me` for the current user
- Withdrawals: create, list and view withdrawal requests
- Admin-only routes (custom `admin` middleware):
  - List users and filter them by role
  - Activate / deactivate accounts
  - Adjust user balances and credit scores
- Transaction and User models with migrations

## API overview

All routes are prefixed with `/api`.

| Method | Endpoint | Auth |
|---|---|---|
| POST | `/register`, `/login` | none |
| GET / POST | `/me`, `/logout` | user |
| GET / POST | `/withdrawals`, `/withdrawals/{id}` | user |
| GET | `/admin/users`, `/admin/users/by-role/{role}` | admin |
| PATCH | `/admin/users/{id}/toggle-active`, `/balance`, `/credit-score` | admin |

## Tech stack

PHP · Laravel · Laravel Sanctum · SQLite (configurable)

## Getting started

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```
