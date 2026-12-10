# qc-backend

Laravel modular monolith: one codebase, three images (api, realtime, worker). API groups /customer/v1, /vendor/v1, /admin/v1.

Part of the **KiranaMart** quick commerce platform. Work is tracked in Jira project **KAN**.

## Stack
Laravel 13 on PHP 8.4, PostgreSQL, Redis. Octane (FrankenPHP) for the API, Horizon for queues. Quality: Pest, Pint, Larastan.

## Run locally
Needs PHP 8.4, Composer 2, PostgreSQL 17 and Redis. (Docker Compose setup comes in KAN-44.)

```bash
composer install
cp .env.example .env && php artisan key:generate
# create database qc_backend (user qc) in PostgreSQL, then:
php artisan migrate
php artisan serve
```

| Command | What it does |
|---|---|
| `php artisan test` | Pest tests (CI uses PostgreSQL database `qc_test`) |
| `vendor/bin/pint` | Fix code style (`--test` only checks) |
| `vendor/bin/phpstan analyse` | Larastan static analysis (level 6) |
| `php artisan horizon` | Queue workers dashboard at `/horizon` |

## How we work
- Branch from a Jira ticket: `KAN-123-short-name`
- PR title: `KAN-123: Short title`
- Every PR must pass the automatic checks: Jira link, Jira acceptance criteria ticked, Definition of Done ticked, secret scan.

Read [CONTRIBUTING.md](CONTRIBUTING.md) before your first PR, and the [working agreement](https://github.com/KIRANAMART/qc-ci-templates/blob/main/WORKING_AGREEMENT.md).

> This repository is **public**. Never commit secrets, keys, passwords or customer data.
