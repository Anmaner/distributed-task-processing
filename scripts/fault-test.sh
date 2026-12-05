#!/usr/bin/env bash
# Перевірка відмовостійкості: під час обробки завдання примусово зупиняємо воркер.
# Повідомлення, яке він не встиг підтвердити, RabbitMQ віддасть іншому воркеру,
# тож результат має збігтися з еталонним.
set -euo pipefail
cd "$(dirname "$0")/.."

N=${N:-100000000}
CHUNKS=${CHUNKS:-64}
EXPECTED=${EXPECTED:-5761455}   # π(100 000 000)

docker compose up -d --scale worker=3 --no-recreate worker > /dev/null 2>&1
sleep 5

echo "Запускаю завдання: N=$N, частин=$CHUNKS"
docker compose exec -T api php bin/console app:job:run --n="$N" --chunks="$CHUNKS" > var/fault-test.log 2>&1 &
JOB_PID=$!

sleep 6
VICTIM=$(docker compose ps -q worker | head -n 1)
echo "Примусово зупиняю воркер $(docker inspect -f '{{.Name}}' "$VICTIM" | tr -d /) (SIGKILL)"
docker kill "$VICTIM" > /dev/null

wait $JOB_PID
cat var/fault-test.log

RESULT=$(sed -n 's/.*Знайдено \([0-9]*\) простих.*/\1/p' var/fault-test.log)
if [ "$RESULT" = "$EXPECTED" ]; then
  echo "OK: результат $RESULT збігається з еталоном π($N) = $EXPECTED"
else
  echo "ПОМИЛКА: отримано '$RESULT', очікувалося $EXPECTED"
  exit 1
fi
