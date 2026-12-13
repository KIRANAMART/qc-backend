#!/usr/bin/env bash
# Installs a pinned oasdiff (Apache-2.0, https://github.com/oasdiff/oasdiff) into ~/.local/bin
# after checking its SHA-256 against the release's checksums.txt. Linux x86_64 (CI and Ubuntu).
set -euo pipefail

VERSION="${OASDIFF_VERSION:-1.43.0}"
FILE="oasdiff_${VERSION}_linux_amd64.tar.gz"
BASE="https://github.com/oasdiff/oasdiff/releases/download/v${VERSION}"
DIR="$(mktemp -d)"

curl -fsSL -o "${DIR}/${FILE}" "${BASE}/${FILE}"
curl -fsSL -o "${DIR}/checksums.txt" "${BASE}/checksums.txt"
(cd "${DIR}" && grep " ${FILE}\$" checksums.txt | sha256sum --check --strict)

mkdir -p "${HOME}/.local/bin"
tar -xzf "${DIR}/${FILE}" -C "${DIR}" oasdiff
install -m 0755 "${DIR}/oasdiff" "${HOME}/.local/bin/oasdiff"
rm -rf "${DIR}"

if [ -n "${GITHUB_PATH:-}" ]; then echo "${HOME}/.local/bin" >> "${GITHUB_PATH}"; fi
"${HOME}/.local/bin/oasdiff" --version
