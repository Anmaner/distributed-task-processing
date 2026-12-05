#!/usr/bin/env bash
# Вимірювання масштабованості: одне й те саме завдання на різній кількості воркерів.
# Використання: ./scripts/benchmark.sh   (параметри: N, CHUNKS, WORKERS, RUNS)
set -euo pipefail
cd "$(dirname "$0")/.."

N=${N:-100000000}
CHUNKS=${CHUNKS:-64}
WORKERS=${WORKERS:-"1 2 4 6 8 12"}
RUNS=${RUNS:-3}
OUT=${OUT:-var/benchmark.csv}

mkdir -p var
echo "workers,run,seconds,result" > "$OUT"
echo "N=$N, частин=$CHUNKS, повторів=$RUNS"

for w in $WORKERS; do
  docker compose up -d --scale worker="$w" --no-recreate worker > /dev/null 2>&1
  sleep 6   # воркери підключаються до RabbitMQ
  for r in $(seq 1 "$RUNS"); do
    line=$(docker compose exec -T api php bin/console app:job:run --n="$N" --chunks="$CHUNKS" --csv | tail -n 1)
    seconds=${line%%,*}
    rest=${line#*,}
    result=${rest%%,*}
    echo "$w,$r,$seconds,$result" >> "$OUT"
    printf "воркерів: %2d  прогін %d  час: %8s с  простих: %s\n" "$w" "$r" "$seconds" "$result"
  done
done

docker compose up -d --scale worker=2 --no-recreate worker > /dev/null 2>&1
echo "Результати збережено у $OUT"
