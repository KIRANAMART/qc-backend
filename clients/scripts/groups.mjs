// The API groups that get a client package. Keep in sync with App\Http\Api\ApiGroup (a test checks it).
import { fileURLToPath } from 'node:url';
import path from 'node:path';

export const clientsDir = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
export const repoDir = path.resolve(clientsDir, '..');

export const groups = ['admin', 'customer', 'vendor'].map((name) => ({
  name,
  packageName: `@kiranamart/api-${name}`,
  packageDir: path.join(clientsDir, `api-${name}`),
  specFile: `openapi/${name}-v1.json`,
  specPath: path.join(repoDir, `openapi/${name}-v1.json`),
}));
