#!/usr/bin/env bash
vendor/bin/phpunit \
  --colors=always \
  --testdox \
  --display-warnings \
  --display-deprecations \
  --display-notices \
  --display-phpunit-deprecations \
  --display-phpunit-notices \
  --log-junit storage/junit.xml \
  --coverage-clover storage/coverage.xml
PHPUNIT_EXIT=$?

php tests/coverage-report.php storage/coverage.xml 80 --junit=storage/junit.xml
REPORT_EXIT=$?

composer ldap:down

if [ $PHPUNIT_EXIT -ne 0 ] || [ $REPORT_EXIT -ne 0 ]; then
  exit 1
fi