// Shows which version each client would get.
//   node scripts/version-plan.mjs --against=git:origin/main   (PR check: compare with main's openapi/*.json)
//   node scripts/version-plan.mjs --against=registry          (compare with the published packages)
// Writes a Markdown table to stdout and, in GitHub Actions, to the job summary.
import { execFile } from 'node:child_process';
import { appendFile, mkdtemp, writeFile } from 'node:fs/promises';
import os from 'node:os';
import path from 'node:path';
import { promisify } from 'node:util';

import { groups, repoDir } from './groups.mjs';
import { compareSpecs, nextVersion, publishedSpec, publishedVersion } from './versioning.mjs';

const run = promisify(execFile);
const against = process.argv.find((arg) => arg.startsWith('--against='))?.slice('--against='.length) ?? 'registry';

async function specFromGit(ref, file) {
  try {
    const { stdout } = await run('git', ['show', `${ref}:${file}`], { cwd: repoDir, maxBuffer: 20e6 });
    const target = path.join(await mkdtemp(path.join(os.tmpdir(), 'api-base-')), path.basename(file));
    await writeFile(target, stdout);
    return target;
  } catch {
    return null; // file does not exist on that ref yet
  }
}

export async function plan() {
  const rows = [];

  for (const group of groups) {
    let current = null;
    let basePath;

    if (against.startsWith('git:')) {
      basePath = await specFromGit(against.slice(4), group.specFile);
    } else {
      current = await publishedVersion(group.packageName);
      basePath = current === null ? null : await publishedSpec(group.packageName, current);
    }

    const result = await compareSpecs(basePath, group.specPath);
    const next = against.startsWith('git:') ? null : nextVersion(current, result.bump);
    rows.push({ group, current, next, ...result });
  }

  return rows;
}

export function markdown(rows) {
  const lines = [
    `### API client versions (compared with ${against})`,
    '',
    '| Package | Change | Published | Next |',
    '|---|---|---|---|',
  ];

  for (const row of rows) {
    const change = row.first ? 'first release' : row.bump;
    lines.push(`| ${row.group.packageName} | ${change} | ${row.current ?? '-'} | ${row.next ?? '-'} |`);

    for (const item of row.breaking.filter((c) => c.level === 3)) {
      lines.push(`| | breaking: ${item.text ?? item.id} (${item.operation ?? ''} ${item.path ?? ''}) | | |`);
    }
  }

  return lines.join('\n');
}

if (import.meta.url === `file://${process.argv[1]}`) {
  const table = markdown(await plan());
  console.log(table);

  if (process.env.GITHUB_STEP_SUMMARY) {
    await appendFile(process.env.GITHUB_STEP_SUMMARY, `${table}\n`);
  }
}
