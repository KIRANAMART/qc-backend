---
name: new-api-endpoint
description: Use when adding or changing an HTTP endpoint in qc-backend (admin, customer or vendor API). Follows docs/api-conventions.md, writes a feature test and updates the OpenAPI contract.
---

# New API endpoint

Read `docs/api-conventions.md` first. Short version:

1. URL `/{app}/v1/{module-prefix}/{resource}/{param}/{action}`: plural kebab-case resource, `{snake_case}` params, extra verbs only as `POST .../{action}`. The prefix must belong to the module in `config/api.php`.
2. Route goes in `app/Modules/<Module>/Http/routes/{app}_v1.php` (prefix `/{app}/v1` and name prefix `{app}.v1.` are added for you). Route names: `<prefix>.<resource>.index|store|show|update|destroy`.
3. Files, one job per file:
   - `Http/Requests/<App>/<Verb><Thing>Request.php`: validation (Form Request).
   - `Http/Controllers/<App>/<Thing>Controller.php` (or an invokable `<Verb><Thing>Controller.php` for an action): thin, calls the action.
   - `Application/<Verb><Thing>.php`: the business logic.
   - `Http/Resources/<Thing>Resource.php`: the JSON shape.
4. Errors are problem+json (`ProblemRenderer`); throw normal Laravel exceptions or a module business exception with a `code`. Money is integer paise.
5. Test first (Pest): `tests/Feature/<Module>/<Verb><Thing>Test.php`: happy path, validation 400, 404, and 401/403 once auth exists.
6. Contract and clients:
   ```bash
   php artisan api:openapi        # commit openapi/*.json
   ```
   A breaking change needs a major bump of the client package (see `clients/README.md`).
7. Check before you say done:
   ```bash
   vendor/bin/pint --test && vendor/bin/phpstan analyse && php artisan test
   ```
