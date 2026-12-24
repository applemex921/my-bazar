#!/bin/sh
# Mac and Linux: sh start.sh
cd "$(dirname "$0")" || exit 1
command -v php >/dev/null || { echo "PHP was not found. Please install PHP 8.2 or newer."; exit 1; }
exec php tools/start.php "$@"
