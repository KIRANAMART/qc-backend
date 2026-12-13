// Hand-written entry point. `schema.ts` next to it is generated from openapi/admin-v1.json (pnpm generate).
import createClient, { type ClientOptions } from 'openapi-fetch';

import type { components, paths } from './schema.js';

export type { components, paths };

/** Typed client for /admin/v1. `baseUrl` is the full group URL, e.g. http://localhost:8001/admin/v1 */
export function createAdminApiClient(options: ClientOptions = {}) {
  return createClient<paths>(options);
}

export type AdminApiClient = ReturnType<typeof createAdminApiClient>;
