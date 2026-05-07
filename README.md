<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Documentation

- **[Product specification (engineering)](docs/PRODUCT_SPEC.md)** — Single source of truth for requirements: RBAC, billing flows, modules, state machines, NFRs, and open decisions. Copy into Notion/Confluence/Google Docs as needed.
- **[Phased delivery](docs/PHASES.md)** — What ships in each phase (attendance, billing, messaging, …). Phases **0–7** are defined there (eight milestones including tooling).

### Development (API + React SPA)

1. `composer install` · `cp .env.example .env` · `php artisan key:generate`
2. **Database:** copy `.env.example` to `.env`, then set **PostgreSQL** (`DB_CONNECTION=pgsql`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, etc.). Create the database first (e.g. `createdb daycare_ecc`). Ensure PHP has the **pdo_pgsql** extension enabled. For SQLite instead, use `DB_CONNECTION=sqlite` and `touch database/database.sqlite`.
3. `php artisan migrate:fresh --seed`
4. `npm install` · `npm run build` (or `npm run dev` with `php artisan serve`; use `composer run dev` to run server, queue, logs, and Vite together). **Stuck on “Loading…”?** By default the app uses `public/build` (not the Vite dev server). Run `npm run build` once. For hot reload, set `VITE_USE_DEV_SERVER=true` in `.env` and run `npm run dev` in a second terminal.
5. Open `http://127.0.0.1:8000/login` (or `/` — redirects to `/login`) — React shell; classic Laravel welcome at `/welcome`
6. **API:** `GET /v1/health`, `POST /v1/auth/login` (JSON body: `email`, `password`). **Seeded accounts (password `password`):** `super@ecc-saas.test`, `admin@demo-preschool.test`, `teacher@demo-preschool.test`, `parent@demo-preschool.test`
7. `POST /v1/auth/register-school` creates a new organization and center-admin user (onboarding helper)
8. **Phase 2 — Attendance:** `GET|POST /v1/organizations/{id}/children/{childId}/attendance-events` · `GET .../rooms/{roomId}/enrolled-children` (roster).
9. **Phase 3 — School ↔ parent billing:** `GET|POST /v1/organizations/{id}/fee-plans` · `GET|POST /v1/organizations/{id}/invoices` (+ lines, issue, void) · `POST .../invoices/{invoiceId}/payments` · `GET .../my-invoices` (parent) · `POST /v1/webhooks/payments/stripe` (stub).
10. **Phase 4 — Platform ↔ school SaaS:** `GET /v1/saas-plans` (super admin) · `GET|PATCH /v1/organizations/{id}/saas-subscription` · `POST /v1/webhooks/saas/stripe` (stub). Seeded **Starter** / **Growth** plans; demo org on **Starter**.
11. **Phase 5 — Workflows & comms:** `.../incidents` (+ submit, notify-parent, acknowledge, close) · `.../concern-tickets` · `.../message-threads` (+ messages) · `POST|PATCH|DELETE .../announcements`. See [docs/PHASES.md](docs/PHASES.md).
12. **Phase 6 — Curriculum & media:** `.../children/{child}/diary-entries` (+ publish) · `.../rooms/{room}/curriculum-posts` (+ publish) · `.../children/{child}/appraisals` (+ publish, `.../pdf`) · `.../rooms/{room}/gallery-albums` (+ release, items) · `.../gallery-items/{id}/file` · `.../consent-types` · `.../children/{child}/consent-records`. Run `php artisan storage:link` so gallery files resolve on `public` disk.
13. **Phase 7 — Partner API & exports:** `GET|POST|DELETE .../organizations/{org}/partner-tokens` (center admin issues `dcc_pat_*` keys; abilities `children_read`, `attendance_export`). Partner calls (Bearer token, no user session): `GET .../partner/organizations/{org}/children`, `GET .../partner/organizations/{org}/exports/attendance?from=&to=`.

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
