#!/usr/bin/env bash
vendor/bin/phpunit \
  --colors=always \
  --testdox \
  --display-warnings \
  --display-deprecations \
  --coverage-clover storage/coverage.xml
PHPUNIT_EXIT=$?

php tests/coverage-report.php storage/coverage.xml 80
REPORT_EXIT=$?

composer ldap:down

if [ $PHPUNIT_EXIT -ne 0 ] || [ $REPORT_EXIT -ne 0 ]; then
  exit 1
fi