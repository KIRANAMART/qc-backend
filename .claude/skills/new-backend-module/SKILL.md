---
name: new-backend-module
description: Use when adding a new business module to qc-backend (a new folder under app/Modules). Scaffolds it with make:module and wires config/api.php.
---

# New backend module

1. Run `php artisan make:module <Name>` (StudlyCase, e.g. `Coupons`). It creates `app/Modules/<Name>/` with `Contracts`, `Domain`, `Application`, `Infrastructure`, `Http`, `Database/Migrations`, a service provider and the module's own Postgres schema migration.
2. Add the module to `config/api.php` → `modules`: `'<Name>' => ['<kebab-prefix>']`. A test fails if `app/Modules` and this list differ.
3. Rules (CLAUDE.md, doc 04):
   - The module owns its tables (its own schema). No joins or Eloquent relations to another module's tables.
   - Other modules talk to it only through an interface in `Contracts/` or events through the outbox (`RecordOutboxEvent`, consumers extend `IdempotentConsumer`).
   - One action per file in `Application/` (`CreateX.php`, `UpdateX.php`, `DeleteX.php`).
   - `declare(strict_types=1);`, typed properties and return types.
4. Endpoints: use the `new-api-endpoint` skill.
5. Check before you say done:
   ```bash
   vendor/bin/pint --test && vendor/bin/phpstan analyse && php artisan test
   ```
