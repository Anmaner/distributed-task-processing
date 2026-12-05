#!/usr/bin/env bash
# Перевірка балансування: які екземпляри API відповідають на запити через nginx.
set -euo pipefail
REQUESTS=${REQUESTS:-100}
URL=${URL:-http://localhost:8088/api/health}

echo "Надсилаю $REQUESTS запитів на $URL"
for _ in $(seq 1 "$REQUESTS"); do
  { curl -s "$URL"; echo; } | sed -n 's/.*"instance":"\([^"]*\)".*/\1/p'
done | sort | uniq -c | awk '{printf "  екземпляр %s: %d запитів\n", $2, $1}'
