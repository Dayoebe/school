# Elites School Web Application

Elites is a Laravel and Livewire school-management application for academic administration, student and guardian records, staff workflows, timetables, syllabi, assessments, results, communication, and school operations.

## Requirements

- PHP 8.4 with the extensions checked by Composer
- Composer 2
- MySQL or MariaDB
- Node.js and npm

## Local setup

```bash
cp .env.example .env
/usr/bin/php8.4 /usr/local/bin/composer install
npm ci
npm run build
/usr/bin/php8.4 artisan key:generate
/usr/bin/php8.4 artisan migrate
/usr/bin/php8.4 artisan storage:link
/usr/bin/php8.4 artisan serve
```

Configure the database and mail settings in `.env` before running migrations. ClassPilot and other external integrations remain disabled until their server-side credentials are configured.

## Quality checks

```bash
/usr/bin/php8.4 /usr/local/bin/composer validate --strict
/usr/bin/php8.4 /usr/local/bin/composer audit --no-dev
npm audit --omit=dev
npm run build
/usr/bin/php8.4 artisan ops:health
```

The repository currently has no automated application test suite; add focused tests before relying on CI as a release gate.

## Production

Follow [DEPLOYMENT.md](DEPLOYMENT.md). It covers environment hardening, dependency audits, installation, queues, the scheduler, encrypted backups, health checks, and rollback preparation.

Do not commit `.env`, credentials, generated caches, logs, dependencies, or uploaded files.
