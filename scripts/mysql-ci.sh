#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."

if [[ -f bootstrap/cache/config.php ]]; then
  echo "Refusing to test with cached Laravel configuration" >&2
  exit 1
fi
if [[ ! -f .env.docker ]]; then
  echo "Missing isolated Docker environment file" >&2
  exit 1
fi

set -a
source .env.docker
set +a

export APP_ENV=testing
export DB_CONNECTION=mysql
export DB_HOST=127.0.0.1
export DB_PORT=3309
export DB_DATABASE=escalasimples_test
export DB_USERNAME=escala_test
export DB_PASSWORD="$ESCALA_TEST_PASSWORD"
export ESCALA_DEV_TEST_PASSWORD="$ESCALA_DEV_PASSWORD"
export DB_URL=""
export ESCALA_DOCKER_ID
ESCALA_DOCKER_ID="$(docker inspect --format '{{.Id}}' escalasimples-mysql-local | cut -c 1-12)"

test "$(docker inspect --format '{{.State.Health.Status}}' escalasimples-mysql-local)" = "healthy"
php tests/Integration/DockerMySqlGuard.php
php artisan migrate --force
php tests/Integration/DockerMySqlPermissions.php
php tests/Integration/MariaDbConstraints.php
php tests/Integration/HolidayConstraints.php
php tests/Integration/DockerMonthlyConcurrency.php
php vendor/bin/phpunit --configuration phpunit.mysql.xml --do-not-cache-result
