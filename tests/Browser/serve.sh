#!/usr/bin/env bash
set -euo pipefail

php_binary=${PHP_BINARY:-php}
root_dir=$(pwd)
test_dir=$(mktemp -d)
server_pid=

cleanup() {
    if [[ -n "$server_pid" ]]; then
        kill "$server_pid" 2>/dev/null || true
        wait "$server_pid" 2>/dev/null || true
    fi
    rm -rf -- "$test_dir"
}

trap cleanup EXIT
trap 'exit 130' INT
trap 'exit 143' TERM

# Never use the checkout's configured database or cached config.
export APP_ENV=browser APP_DEBUG=false APP_URL=http://127.0.0.1:8137
export APP_CONFIG_CACHE="$test_dir/config.php"
export APP_KEY="base64:$("$php_binary" -r 'echo base64_encode(random_bytes(32));')"
export DB_CONNECTION=sqlite DB_DATABASE="$test_dir/browser.sqlite" DB_URL=
export SESSION_DRIVER=cookie SESSION_COOKIE=escala_e2e_session SESSION_SECURE_COOKIE=false SESSION_DOMAIN=
export CACHE_STORE=array QUEUE_CONNECTION=sync LOG_CHANNEL=stderr
unset PHP_CLI_SERVER_WORKERS

touch "$DB_DATABASE"
"$php_binary" artisan migrate --force --no-interaction

cd "$root_dir/public"
"$php_binary" -S 127.0.0.1:8137 "$root_dir/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php" &
server_pid=$!
wait "$server_pid"
