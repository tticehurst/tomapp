#!/usr/bin/env bash
BROWSERS=${BROWSERS:-"chrome"}
FAILED=0

HEADED_ARGS=()
if [ -n "${headed:-}" ]; then
  HEADED_ARGS+=(--headed)
fi

SNAPSHOT_ARGS=()
if [ "${UPDATE_VISUAL_SNAPSHOTS:-}" = "true" ]; then
  echo "Generating visual regression baselines for the default branch."
  SNAPSHOT_ARGS+=(--update-snapshots)
else
  echo "Comparing visual regression screenshots against the default-branch baseline."
fi

for browser in $BROWSERS; do
  echo "=== Browser tests: $browser ==="

  vendor/bin/pest -c phpunit-browser.xml tests/Browser \
    --browser "$browser" \
    "${SNAPSHOT_ARGS[@]}" \
    "${HEADED_ARGS[@]}" \
    --coverage-clover "storage/coverage-browser-$browser.xml" \
    --log-junit "storage/junit-browser-$browser.xml" || FAILED=1

  php tests/coverage-report.php "storage/coverage-browser-$browser.xml" 90 || FAILED=1
done

composer ldap:down

if [ $FAILED -ne 0 ]; then
  exit 1
fi
