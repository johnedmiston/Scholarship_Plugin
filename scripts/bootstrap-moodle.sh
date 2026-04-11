#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
MOODLE_DIR="${MOODLE_DIR:-$ROOT/.dev/moodle}"
MOODLE_BRANCH="${MOODLE_BRANCH:-MOODLE_501_STABLE}"
MOODLE_REPO="${MOODLE_REPO:-https://github.com/moodle/moodle.git}"

mkdir -p "$(dirname "$MOODLE_DIR")"

if [ ! -d "$MOODLE_DIR/.git" ]; then
    git clone --depth 1 --branch "$MOODLE_BRANCH" "$MOODLE_REPO" "$MOODLE_DIR"
else
    git -C "$MOODLE_DIR" fetch origin "$MOODLE_BRANCH" --depth 1
    git -C "$MOODLE_DIR" checkout "$MOODLE_BRANCH"
    git -C "$MOODLE_DIR" pull --ff-only origin "$MOODLE_BRANCH"
fi

"$ROOT/scripts/link-plugins.sh"

cat <<MSG

Moodle checkout is ready at:
  $MOODLE_DIR

Next steps:
  docker compose up -d
  docker compose exec web php admin/cli/install.php \
    --wwwroot=http://localhost:8080 \
    --dataroot=/var/www/moodledata \
    --dbtype=mariadb \
    --dbhost=db \
    --dbname=moodle \
    --dbuser=moodle \
    --dbpass=moodle \
    --fullname="Scholarship Dev" \
    --shortname="Scholarship" \
    --adminuser=admin \
    --adminpass='Admin123!' \
    --adminemail=admin@example.com \
    --non-interactive \
    --agree-license
  docker compose exec web php admin/cli/upgrade.php --non-interactive

Visit http://localhost:8080 and log in with admin / Admin123!
Mailpit is available at http://localhost:8025.
MSG
