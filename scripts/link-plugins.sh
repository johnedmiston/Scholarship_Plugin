#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
MOODLE_DIR="${MOODLE_DIR:-$ROOT/.dev/moodle}"

if [ ! -d "$MOODLE_DIR" ]; then
    echo "Moodle directory not found: $MOODLE_DIR" >&2
    echo "Run scripts/bootstrap-moodle.sh first, or set MOODLE_DIR to an existing Moodle checkout." >&2
    exit 1
fi

if [ -d "$MOODLE_DIR/public" ]; then
    WEBROOT="$MOODLE_DIR/public"
else
    WEBROOT="$MOODLE_DIR"
fi

link_plugin() {
    local source="$1"
    local target="$2"

    mkdir -p "$(dirname "$target")"

    if [ -L "$target" ]; then
        rm "$target"
    elif [ -e "$target" ]; then
        echo "Refusing to replace existing non-symlink: $target" >&2
        exit 1
    fi

    ln -s "$source" "$target"
}

link_plugin "$ROOT/local/scholarship" "$WEBROOT/local/scholarship"
link_plugin "$ROOT/availability/condition/scholarship" "$WEBROOT/availability/condition/scholarship"

echo "Linked plugins into $WEBROOT"
