#!/usr/bin/env bash
BROWSERS=${BROWSERS:-"chrome"}
FAILED=0

HEADED_ARGS=()
if [ -n "${headed:-}" ]; then
  HEADED_ARGS+=(--headed)
fi

for browser in $BROWSERS; do
  echo "=== Browser tests: $browser ==="

  vendor/bin/pest -c phpunit-browser.xml tests/Browser \
    --browser "$browser" \
    --update-snapshots \
    "${HEADED_ARGS[@]}" \
    --coverage-clover "storage/coverage-browser-$browser.xml" \
    --log-junit "storage/junit-browser-$browser.xml" || FAILED=1

  php tests/coverage-report.php "storage/coverage-browser-$browser.xml" 90 || FAILED=1
done

composer ldap:down

if [ $FAILED -ne 0 ]; then
  exit 1
fi
