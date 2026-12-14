<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## ValveTDS Core Setup

The application uses a central database for Super Admin and tenant-user identities,
with `stancl/tenancy` for database-per-tenant workspaces. Local development can use
the default SQLite configuration; deployments should configure the central MySQL
database as `valvedesk_central`.

```sh
composer install
npm install
npm run build
php artisan migrate
php artisan admin:create
```

`admin:create` securely prompts for an administrator name, email, and password.
No initial credentials are stored in the repository. Tenant users sign in at
`/login`; Super Admins sign in at `/admin/login`.

For production, follow the detailed
[production deployment and operations runbook](docs/plan/07-production-deployment.md),
which includes first-time setup, every-deployment commands, MySQL tenant
provisioning, Redis/database queues, Supervisor, Chrome/PDF rendering,
backups, monitoring, and rollback.

Central tenants use an auto-increment numeric `tenants.id` primary key. A separate
unique `tenants.tenant_uid` is generated from the company name, for example
`tenant_northplant`, using lowercase alphanumeric characters and a numeric suffix
for duplicates. The tenancy database prefix is `valvedesk_`, producing names such as
`valvedesk_tenant_northplant`. `users.tenant_id` stores `tenant_uid`, not the numeric
tenant ID. A null subscription end date means no automatic expiry; suspended or
expired tenants remain blocked.

The tenant application includes:

- Company settings and tenant-isolated Materials, Valve Models, Dimensions, BOMs,
  and generated datasheets.
- Public feature overviews for Sales Orders, Purchase Orders, Datasheets, and
  Reports; report areas have their own informational pages and never expose
  tenant records to guests.
- A shared **Contacts** registry for both customers and suppliers.
- **Sales Orders** with active-catalog line selection, draft/approval controls,
  historical snapshots, server-calculated totals, and inline PDF output.
- **Purchase Orders** for purchasing and outsourcing, with supplier and
  Material/Valve master selection, draft/approval controls, snapshots, and inline
  PDF output.
- **Order Reports & Metrics** — five sidebar pages (Overview & Schedule, Sales
  Analytics, Procurement Analytics, Cross-Order & Links, Delivery & Receiving)
  with an Advanced filters modal, per-page/per-tab KPIs, simple-English metric
  help tooltips, and per-section CSV/PDF exports.

See the [phase-plan index](docs/plan/README.md), the
[trading workflow documentation](docs/plan/08-trading-contacts-and-orders.md), and
the [order reports and metrics specification](docs/order-reports-and-metrics-spec.md).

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
