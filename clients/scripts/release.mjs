// Publishes every client whose API changed since its last published version (runs on main).
// Version = previous version bumped by scripts/versioning.mjs (breaking -> major).
// Expects `pnpm generate && pnpm build` to have run and NODE_AUTH_TOKEN to allow packages: write.
import { execFile } from 'node:child_process';
import { appendFile, readFile, writeFile } from 'node:fs/promises';
import path from 'node:path';
import { promisify } from 'node:util';

import { markdown, plan } from './version-plan.mjs';

const run = promisify(execFile);
const dryRun = process.argv.includes('--dry-run');
const rows = await plan();

for (const row of rows) {
  if (row.next === null) {
    console.log(`${row.group.packageName}: no API change, not published`);
    continue;
  }

  const manifestPath = path.join(row.group.packageDir, 'package.json');
  const manifest = JSON.parse(await readFile(manifestPath, 'utf8'));
  manifest.version = row.next;
  await writeFile(manifestPath, `${JSON.stringify(manifest, null, 2)}\n`);

  const args = ['publish', '--no-git-checks', ...(dryRun ? ['--dry-run'] : [])];
  const { stdout, stderr } = await run('pnpm', args, { cwd: row.group.packageDir, maxBuffer: 20e6 });
  console.log(stdout, stderr);
  console.log(`${row.group.packageName}@${row.next} ${dryRun ? 'would be published' : 'published'} (${row.bump})`);
}

if (process.env.GITHUB_STEP_SUMMARY) {
  await appendFile(process.env.GITHUB_STEP_SUMMARY, `${markdown(rows)}\n`);
}
