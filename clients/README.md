# API clients (KAN-46)

Typed TypeScript clients for the frontends, generated from the committed OpenAPI files:

| Package | Spec | Used by |
|---|---|---|
| `@kiranamart/api-admin` | `openapi/admin-v1.json` | qc-admin-web |
| `@kiranamart/api-customer` | `openapi/customer-v1.json` | qc-customer-web, qc-customer-mobile |
| `@kiranamart/api-vendor` | `openapi/vendor-v1.json` | qc-vendor-web |

Each package = generated types (`openapi-typescript`) + a tiny typed fetch client (`openapi-fetch`):

```ts
import { createAdminApiClient } from '@kiranamart/api-admin';

const api = createAdminApiClient({ baseUrl: 'http://localhost:8001/admin/v1' });
const { data, error } = await api.GET('/health'); // data: { status: 'ok' }, fully typed
```

## Flow
1. Change an endpoint in the backend, then `php artisan api:openapi` and commit `openapi/*.json` (a Pest test fails if you forget).
2. The PR job "API clients (generate, build, version check)" generates, builds and tests the clients and shows the planned versions in the job summary.
3. After merge, `release-api-clients` publishes every changed client to GitHub Packages:
   - breaking change (oasdiff) → major, other API change → minor, docs only → patch, unchanged → not published; first release 1.0.0.

Never edit `src/schema.ts`, `dist/` or `openapi.json` in a package: they are generated (and git-ignored).

## Local commands (Node 22, pnpm 10)
```bash
cd clients
pnpm install
pnpm generate && pnpm typecheck && pnpm build
./scripts/install-oasdiff.sh          # once: oasdiff into ~/.local/bin (checksum verified)
pnpm test                             # versioning rules, uses the real oasdiff
node scripts/version-plan.mjs --against=git:origin/main
```
