#!/usr/bin/env bash
# Fails unless every place that carries the plugin version agrees (and matches $1, e.g. a release tag "v1.9.6").
set -euo pipefail
cd "$(dirname "$0")/.."
P=pinomed-core
v_header=$(grep -m1 -E '^\s*\*\s*Version:' $P/pinomed-core.php | sed -E 's/.*Version:\s*//; s/\s+$//')
v_const=$(grep -m1 "define( 'PINOMED_VERSION'" $P/pinomed-core.php | sed -E "s/.*'PINOMED_VERSION',\s*'([^']+)'.*/\1/")
v_readme=$(grep -m1 -E '^Version:' $P/readme.txt | sed -E 's/Version:\s*//; s/\s+$//')
v_js=$(grep -m1 -oE "version:P\.version\|\|'[^']+'" $P/assets/pinomed.js | sed -E "s/.*\|\|'([^']+)'/\1/")
v_log=$(grep -m1 -E '^## \[[0-9]' CHANGELOG.md | sed -E 's/## \[([^]]+)\].*/\1/')
printf 'plugin header : %s\nPINOMED_VERSION: %s\nreadme.txt    : %s\npinomed.js    : %s\nCHANGELOG.md  : %s\n' "$v_header" "$v_const" "$v_readme" "$v_js" "$v_log"
ok=1
for v in "$v_const" "$v_readme" "$v_js" "$v_log"; do [ "$v" = "$v_header" ] || ok=0; done
if [ "${1:-}" != "" ]; then
  tag="${1#v}"; printf 'tag           : %s\n' "$tag"; [ "$tag" = "$v_header" ] || ok=0
fi
if [ $ok -eq 1 ]; then echo "OK: version $v_header"; else echo "ERROR: version numbers do not match" >&2; exit 1; fi
