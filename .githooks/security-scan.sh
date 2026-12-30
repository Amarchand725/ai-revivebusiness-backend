#!/usr/bin/env bash
# Blocks the editor-autorun + disguised-payload attack class.
#   .githooks/security-scan.sh            scan all tracked files
#   .githooks/security-scan.sh --staged   scan staged files (pre-commit hook)
set -uo pipefail

MODE="${1:-}"
fail=0
err()  { printf 'FAIL  %s\n' "$*"; fail=1; }
warn() { printf 'warn  %s\n' "$*"; }

if [ "$MODE" = "--staged" ]; then
  list=$(git diff --cached --name-only --diff-filter=ACMR | grep -vE '^(node_modules|vendor)/' || true)
else
  list=$(git ls-files | grep -vE '^(node_modules|vendor)/' || true)
fi

# 1. Editor tasks that run automatically when the folder opens.
while read -r f; do
  [ -n "$f" ] && [ -f "$f" ] || continue
  grep -Eq '"runOn"[[:space:]]*:[[:space:]]*"folderOpen"' "$f" \
    && err "$f declares a folderOpen autorun task"
done < <(echo "$list" | grep -E '(^|/)tasks\.json$' || true)

# 2. The setting that lets those tasks run without prompting.
while read -r f; do
  [ -n "$f" ] && [ -f "$f" ] || continue
  # Must be set to true. A file that merely mentions the setting, or turns it
  # off on purpose, is hardening rather than an attack.
  grep -Eq '"task\.allowAutomaticTasks"[[:space:]]*:[[:space:]]*true' "$f" \
    && err "$f sets task.allowAutomaticTasks to true (must stay a user-level decision)"
done < <(echo "$list" | grep -E '(^|/)settings\.json$' || true)

# 3. Binary assets that actually contain script/text.
#    Image-to-image mislabelling (a PNG named .jpg) and empty placeholders are
#    not security problems, so only script-in-binary-extension fails.
KNOWN='^(774f4632|774f4646|4f54544f|00010000|74727565|74746366|89504e47|47494638|00000100|1a45dfa3|25504446)|^ffd8ff|^424d'
while read -r f; do
  [ -n "$f" ] && [ -f "$f" ] || continue
  [ -s "$f" ] || continue                      # empty placeholder
  m=$(od -A n -t x1 -N 8 "$f" 2>/dev/null | tr -d ' \n')
  printf '%s' "$m" | grep -Eq "$KNOWN" && continue   # a real binary asset
  nonprint=$(head -c 512 "$f" | LC_ALL=C tr -d '[:print:][:space:]' | wc -c)
  if [ "$nonprint" -eq 0 ]; then
    err "$f has a binary extension but contains plain text/script (magic ${m:0:8})"
  fi
done < <(echo "$list" | grep -iE '\.(woff2|woff|ttf|otf|eot|png|jpg|jpeg|gif|ico|bmp)$' || true)

# 4. Ignore rules that hide dropped executables from git status.
if [ -f .gitignore ] && grep -qiE '^\s*[^#!].*\.(bat|cmd|ps1|vbs|scr)\s*$' .gitignore; then
  err ".gitignore hides an executable script type - dropped payloads would be invisible to git status"
fi

[ "$fail" -eq 0 ] && printf 'ok    no editor-autorun or disguised-binary findings\n'
exit "$fail"
