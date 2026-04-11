#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
RUN_BEHAT="${RUN_BEHAT:-0}"

cd "$ROOT"

if [ ! -x vendor/bin/phpcs ]; then
    echo "PHPCS is not installed. Run ./scripts/setup-quality.sh first." >&2
    exit 1
fi

if [ ! -x .dev/moodle/vendor/bin/phpunit ]; then
    echo "Moodle PHPUnit dependencies are not installed. Run ./scripts/setup-quality.sh first." >&2
    exit 1
fi

docker compose exec -T web sh -lc \
    'find -H /var/www/html/public/local/scholarship /var/www/html/public/availability/condition/scholarship -type f -name "*.php" -exec php -l {} \;'

vendor/bin/phpcs --standard=phpcs.xml
php -d "error_reporting=E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED" \
    vendor/bin/phpmd local/scholarship,availability/condition/scholarship text phpmd.xml

docker compose exec -T web sh -lc \
    'cd /var/www/html && vendor/bin/phpunit --testsuite local_scholarship_testsuite'
docker compose exec -T web sh -lc \
    'cd /var/www/html && vendor/bin/phpunit --testsuite availability_scholarship_testsuite'

if [ "$RUN_BEHAT" = "1" ]; then
    docker compose exec -T web sh -lc \
        'cd /var/www/html && php public/admin/tool/behat/cli/run.php --tags="@local_scholarship"'
fi
