# Laravel API Starter (PostgreSQL + JWT + Filament)

## Overview
- API-only Laravel starter optimized for PostgreSQL with UUID primary keys, soft deletes, and JSON-only responses.
- Clear separation between JWT-authenticated API users and session-based Filament admins.
- Simple structure using Laravel's native features (JsonResource, Form Requests).

## Tech Stack
- PHP 8.4+ (latest stable)
- Laravel 12.x (stable)
- PostgreSQL
- JWT auth (`php-open-source-saver/jwt-auth`)
- Filament Admin (v4)
- spatie/laravel-permission

## Architecture
- `/api` is stateless and JSON-only. Controllers live in `app/Http/Controllers/Api`.
- Admin panel at `/admin` uses sessions (`web` guard) and `FilamentUser` authorization.
- Shared `users` table with roles/permissions and `is_active` gate.
- Request validation via `app/Http/Requests/Api`, transformers via `app/Http/Resources`.

## Environment Setup

1) Install dependencies
```bash
composer install
```

2) Configure environment
```bash
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
```

3) Configure PostgreSQL in `.env`
```
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=
DB_USERNAME=
DB_PASSWORD=
```

4) Run migrations
```bash
php artisan migrate
php artisan db:seed --class=Database\\Seeders\\AdminSeeder
```

## Authentication (API)
- Endpoints:
  - `POST /api/auth/register`
  - `POST /api/auth/login`
  - `GET /api/auth/me`
  - `POST /api/auth/logout`
  - `POST /api/auth/refresh`
- Access tokens are JWTs. Use `Authorization: Bearer <token>`.
- Refresh strategy: access token TTL and refresh window configured in `config/jwt.php`.
- Auth endpoints are rate-limited via `config/api.php`.

## Admin Panel (Filament)
- URL: `/admin`
- Guard: `web` (session-based)
- Access control: `User::canAccessPanel()` requires `is_active` and `admin` role
- Manage users, roles, and permissions via Filament resources

## Admin Seeder
- Seeder: `Database\Seeders\AdminSeeder`
- Run:
```
php artisan db:seed --class=Database\\Seeders\\AdminSeeder
```
- Adds or reuses the hardcoded admin user and assigns the `admin` role

## CORS (React / Next.js)
- Handled by `app/Http/Middleware/Cors.php`, prepended globally in `bootstrap/app.php`
- Defaults: `Access-Control-Allow-Origin: *`, methods `GET, POST, PUT, PATCH, DELETE, OPTIONS`
- Allowed headers: `Content-Type, Authorization, Accept, X-Requested-With`
- Update the middleware to restrict origins/headers for production

## Deployment Notes
- Set `APP_ENV=production` and `APP_DEBUG=false`
- Ensure `JWT_SECRET` is set and rotate carefully
- Enable HTTPS in production
- Consider Redis for cache/queue in production

## Testing

### Run all tests
```bash
php artisan test
```

### Run specific test suite
```bash
# Feature tests only
php artisan test --testsuite=Feature

# Auth tests only
php artisan test --filter AuthTest
```

### With coverage
```bash
php artisan test --coverage
```

## Reusability Guidelines
- Add new modules under `app/Http/Controllers/Api`, `Requests`, and `Resources`
- Use Laravel's native `JsonResource` for API responses
- Keep domain logic in dedicated services to avoid controller bloat
