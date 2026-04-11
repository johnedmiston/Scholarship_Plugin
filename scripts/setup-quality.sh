#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
MOODLE_DIR="${MOODLE_DIR:-$ROOT/.dev/moodle}"

cd "$ROOT"

if ! command -v composer >/dev/null 2>&1; then
    echo "Composer is required on the host to install QA tooling." >&2
    exit 1
fi

./scripts/link-plugins.sh
docker compose up -d
./scripts/configure-moodle-tests.sh

docker compose exec -T web sh -lc \
    'mkdir -p /var/www/phpunitdata /var/www/behatdata /var/www/behatfaildump && chmod 2777 /var/www/phpunitdata /var/www/behatdata /var/www/behatfaildump'

composer install --no-interaction
composer install --working-dir="$MOODLE_DIR" --ignore-platform-reqs --no-interaction

docker compose exec -T web sh -lc 'cd /var/www/html && php admin/cli/upgrade.php --non-interactive'
docker compose exec -T web sh -lc 'cd /var/www/html && php public/admin/tool/phpunit/cli/init.php --disable-composer'
docker compose exec -T web sh -lc 'cd /var/www/html && php public/admin/tool/behat/cli/init.php --disable-composer --no-axe'

cat <<'MSG'

Quality tooling is ready.

Run all configured local checks:
  ./scripts/check-quality.sh

Run Behat too:
  RUN_BEHAT=1 ./scripts/check-quality.sh
MSG
