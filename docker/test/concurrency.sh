#!/usr/bin/env sh

set -eu

: "${BASE_URL:?Set BASE_URL to the isolated test HTTP endpoint}"
: "${ACCESS_TOKEN:?Set ACCESS_TOKEN for a test-only OAuth client}"
: "${REQUEST_FILE:?Set REQUEST_FILE to a sanitized JSON create-intent payload}"

case "$BASE_URL" in
  *localhost*|*127.0.0.1*|*app.test*) : ;;
  *) echo "Refusing non-local concurrency target: $BASE_URL" >&2; exit 1 ;;
esac

key="concurrency-$(date +%s)-$$"
mkdir -p /tmp/engaz-payment-concurrency

i=1
while [ "$i" -le 20 ]; do
  curl --fail-with-body --silent --show-error \
    --request POST "$BASE_URL/api/v1/payment-intents" \
    --header "Authorization: Bearer $ACCESS_TOKEN" \
    --header "Content-Type: application/json" \
    --header "Idempotency-Key: $key" \
    --data-binary "@$REQUEST_FILE" \
    > "/tmp/engaz-payment-concurrency/response-$i.json" 2>&1 &
  i=$((i + 1))
done

wait
echo "Responses saved under /tmp/engaz-payment-concurrency for database/result assertions."
