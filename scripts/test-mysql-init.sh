#!/usr/bin/env bash
set -e

cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.."

# The MySQL 8.4 entrypoint sources non-executable .sh files in the same shell.
test ! -x docker/mysql/init/01-databases.sh
unset MYSQL_ONETIME_PASSWORD
set +u

MYSQL_ROOT_PASSWORD='test-only-placeholder'
ESCALA_DEV_PASSWORD='0123456789abcdef0123456789abcdef'
ESCALA_TEST_PASSWORD='fedcba9876543210fedcba9876543210'
mysql_called=0

mysql() {
    [[ "$*" == '--protocol=socket -uroot' ]]
    [[ "$MYSQL_PWD" == "$MYSQL_ROOT_PASSWORD" ]]
    local sql
    sql=$(cat)
    [[ "$sql" == *'CREATE DATABASE escalasimples '* ]]
    [[ "$sql" == *'CREATE DATABASE escalasimples_test '* ]]
    mysql_called=1
}

source docker/mysql/init/01-databases.sh

# Match the entrypoint's optional-variable access after the init scripts.
test -z "$MYSQL_ONETIME_PASSWORD"
test "$mysql_called" = 1
printf '%s\n' 'MySQL init regression check passed.'
