#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
MOODLE_DIR="${MOODLE_DIR:-$ROOT/.dev/moodle}"
CONFIG_FILE="${MOODLE_DIR}/config.php"
MARKER="// BEGIN Scholarship plugin test tooling"

if [ ! -f "$CONFIG_FILE" ]; then
    echo "Moodle config not found: $CONFIG_FILE" >&2
    echo "Install Moodle first, then rerun this script." >&2
    exit 1
fi

if grep -Fq "$MARKER" "$CONFIG_FILE"; then
    echo "Moodle test settings already present in $CONFIG_FILE"
    exit 0
fi

TMPFILE=""
BLOCKFILE="$(mktemp)"
cat > "$BLOCKFILE" <<'PHP'
// BEGIN Scholarship plugin test tooling
$CFG->phpunit_prefix = 'phpu_';
$CFG->phpunit_dataroot = '/var/www/phpunitdata';
$CFG->phpunit_directorypermissions = 02777;

$CFG->behat_prefix = 'beh_';
$CFG->behat_dataroot = '/var/www/behatdata';
$CFG->behat_wwwroot = 'http://web';
$CFG->behat_faildump_path = '/var/www/behatfaildump';
$CFG->behat_config = [
    'default' => [
        'extensions' => [
            'Behat\MinkExtension' => [
                'webdriver' => [
                    'browser' => 'chrome',
                    'wd_host' => 'http://selenium:4444/wd/hub',
                ],
            ],
        ],
    ],
];
// END Scholarship plugin test tooling

PHP
trap 'rm -f "$TMPFILE" "$BLOCKFILE"' EXIT

TMPFILE="$(mktemp)"
awk -v blockfile="$BLOCKFILE" '
    function printblock() {
        while ((getline line < blockfile) > 0) {
            print line;
        }
        close(blockfile);
    }

    $0 == "require_once(__DIR__ . '\''/lib/setup.php'\'');" && inserted == 0 {
        printblock();
        inserted = 1;
    }
    { print }
    END {
        if (inserted == 0) {
            exit 1;
        }
    }
' "$CONFIG_FILE" > "$TMPFILE" || {
    echo "Could not find Moodle setup require line in $CONFIG_FILE" >&2
    exit 1
}

mv "$TMPFILE" "$CONFIG_FILE"
echo "Added Moodle PHPUnit and Behat settings to $CONFIG_FILE"
