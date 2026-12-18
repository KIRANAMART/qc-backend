#!/usr/bin/env bash
# KAN-24: after Claude edits a file, format it (and lint TS/JS).
# Pint for PHP, oxfmt + oxlint for TS/JS (these repos use oxc, not ESLint/Prettier).
# Lint errors go back to Claude (exit 2) so it fixes them; everything else never blocks.
file=$(jq -r '.tool_input.file_path // empty')
[ -n "$file" ] && [ -f "$file" ] || exit 0
cd "${CLAUDE_PROJECT_DIR:-.}" || exit 0
bin=node_modules/.bin

case "$file" in
  *.php)
    [ -x vendor/bin/pint ] && vendor/bin/pint -q "$file"
    ;;
  *.ts | *.tsx | *.js | *.jsx | *.mjs | *.cjs)
    [ -x "$bin/oxfmt" ] && "$bin/oxfmt" --write "$file" >/dev/null 2>&1
    if [ -x "$bin/oxlint" ] && ! out=$("$bin/oxlint" "$file" 2>&1); then
      echo "oxlint found problems in $file:" >&2
      echo "$out" >&2
      exit 2
    fi
    ;;
  *.json | *.css)
    [ -x "$bin/oxfmt" ] && "$bin/oxfmt" --write "$file" >/dev/null 2>&1
    ;;
esac
exit 0
