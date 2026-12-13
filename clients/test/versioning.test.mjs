// KAN-46 AC 2: a breaking API change bumps the major version.
// Uses the real oasdiff binary (CI installs it; locally set OASDIFF=/path/to/oasdiff).
import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import path from 'node:path';
import { describe, it } from 'node:test';
import { fileURLToPath } from 'node:url';

import { classify, compareSpecs, nextVersion } from '../scripts/versioning.mjs';

const fixture = (name) => path.join(path.dirname(fileURLToPath(import.meta.url)), 'fixtures', `${name}.json`);

const hasOasdiff = (() => {
  try {
    execFileSync(process.env.OASDIFF ?? 'oasdiff', ['--version']);
    return true;
  } catch {
    return false;
  }
})();

describe('nextVersion', () => {
  it('starts at 1.0.0', () => assert.equal(nextVersion(null, 'major'), '1.0.0'));
  it('bumps major, minor and patch', () => {
    assert.equal(nextVersion('1.4.2', 'major'), '2.0.0');
    assert.equal(nextVersion('1.4.2', 'minor'), '1.5.0');
    assert.equal(nextVersion('1.4.2', 'patch'), '1.4.3');
  });
  it('does not release an unchanged API', () => assert.equal(nextVersion('1.4.2', 'none'), null));
});

describe('classify', () => {
  it('treats error-level breaking changes as major', () => {
    assert.equal(classify({ identical: false, breaking: [{ level: 3 }], changelog: [{}] }), 'major');
  });
  it('treats warnings and other changes as minor', () => {
    assert.equal(classify({ identical: false, breaking: [{ level: 2 }], changelog: [{}] }), 'minor');
  });
  it('treats doc-only changes as patch', () => {
    assert.equal(classify({ identical: false, breaking: [], changelog: [] }), 'patch');
  });
});

describe('compareSpecs with oasdiff', { skip: !hasOasdiff && !process.env.CI && 'oasdiff not installed (set OASDIFF)' }, () => {
  it('removing an endpoint is a major version', async () => {
    const result = await compareSpecs(fixture('base'), fixture('endpoint-removed'));
    assert.equal(result.bump, 'major');
    assert.equal(nextVersion('1.2.3', result.bump), '2.0.0');
  });
  it('adding an endpoint is a minor version', async () => {
    assert.equal((await compareSpecs(fixture('base'), fixture('endpoint-added'))).bump, 'minor');
  });
  it('changing only a description is a patch', async () => {
    assert.equal((await compareSpecs(fixture('base'), fixture('description-changed'))).bump, 'patch');
  });
  it('an identical spec is not released', async () => {
    assert.equal((await compareSpecs(fixture('base'), fixture('base'))).bump, 'none');
  });
  it('the first release is 1.0.0', async () => {
    const result = await compareSpecs(null, fixture('base'));
    assert.equal(nextVersion(null, result.bump), '1.0.0');
  });
});
