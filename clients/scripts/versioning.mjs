// Decides the next client version from the API change (KAN-46, AC 2):
//   breaking change (oasdiff "breaking", level error) -> major
//   any other API change (oasdiff "changelog")       -> minor
//   only docs/descriptions changed                   -> patch
//   identical spec                                   -> no release
import { execFile } from 'node:child_process';
import { mkdtemp, readFile } from 'node:fs/promises';
import os from 'node:os';
import path from 'node:path';
import { promisify } from 'node:util';

const run = promisify(execFile);
const oasdiff = process.env.OASDIFF ?? 'oasdiff';
const ERROR_LEVEL = 3;

/** @returns {'none'|'patch'|'minor'|'major'} */
export function classify({ identical, breaking, changelog }) {
  if (identical) return 'none';
  if (breaking.some((change) => change.level === ERROR_LEVEL)) return 'major';
  if (changelog.length > 0) return 'minor';
  return 'patch';
}

/** First release is 1.0.0, so a major bump always means "breaking". */
export function nextVersion(current, bump) {
  if (bump === 'none') return null;
  if (current === null) return '1.0.0';

  const [major, minor, patch] = current.split('.').map(Number);
  if (bump === 'major') return `${major + 1}.0.0`;
  if (bump === 'minor') return `${major}.${minor + 1}.0`;
  return `${major}.${minor}.${patch + 1}`;
}

async function oasdiffJson(command, basePath, revisionPath) {
  const { stdout } = await run(oasdiff, [command, basePath, revisionPath, '--format', 'json'], { maxBuffer: 20e6 });
  const parsed = stdout.trim() === '' ? [] : JSON.parse(stdout);
  return Array.isArray(parsed) ? parsed : [];
}

/** Compares two spec files. basePath null = nothing published yet. */
export async function compareSpecs(basePath, revisionPath) {
  if (basePath === null) return { bump: 'major', breaking: [], changelog: [], first: true };

  const [base, revision] = await Promise.all([readFile(basePath, 'utf8'), readFile(revisionPath, 'utf8')]);
  const identical = JSON.stringify(JSON.parse(base)) === JSON.stringify(JSON.parse(revision));
  const breaking = identical ? [] : await oasdiffJson('breaking', basePath, revisionPath);
  const changelog = identical ? [] : await oasdiffJson('changelog', basePath, revisionPath);

  return { bump: classify({ identical, breaking, changelog }), breaking, changelog, first: false };
}

/** Latest published version of a package, or null if it was never published. */
export async function publishedVersion(packageName) {
  try {
    const { stdout } = await run('npm', ['view', packageName, 'version']);
    return stdout.trim() || null;
  } catch (error) {
    if (/E404|404 Not Found/.test(String(error.stderr ?? error.message))) return null;
    throw error;
  }
}

/** Downloads the openapi.json shipped inside a published version. */
export async function publishedSpec(packageName, version) {
  const dir = await mkdtemp(path.join(os.tmpdir(), 'api-client-'));
  const { stdout } = await run('npm', ['pack', `${packageName}@${version}`, '--pack-destination', dir, '--silent']);
  await run('tar', ['-xzf', path.join(dir, stdout.trim().split('\n').pop()), '-C', dir]);
  return path.join(dir, 'package/openapi.json');
}
