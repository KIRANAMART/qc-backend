// Hand-written entry point. `schema.ts` next to it is generated from openapi/customer-v1.json (pnpm generate).
import createClient, { type ClientOptions } from 'openapi-fetch';

import type { components, paths } from './schema.js';

export type { components, paths };

/** Typed client for /customer/v1. `baseUrl` is the full group URL, e.g. http://localhost:8001/customer/v1 */
export function createCustomerApiClient(options: ClientOptions = {}) {
  return createClient<paths>(options);
}

export type CustomerApiClient = ReturnType<typeof createCustomerApiClient>;
