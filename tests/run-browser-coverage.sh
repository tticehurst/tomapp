#!/usr/bin/env bash
vendor/bin/pest -c phpunit-browser.xml tests/Browser \
  --coverage-clover storage/coverage-browser.xml \
  --log-junit storage/junit-browser.xml
PEST_EXIT=$?

php tests/coverage-report.php storage/coverage-browser.xml 80
REPORT_EXIT=$?

composer ldap:down

if [ $PEST_EXIT -ne 0 ] || [ $REPORT_EXIT -ne 0 ]; then
  exit 1
fi