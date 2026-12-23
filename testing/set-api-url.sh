#!/bin/bash
# Points the plugin installed on the test site at another API, such as staging.
# Usage: bash testing/set-api-url.sh https://<address>/v1
#
# Changes only the copy inside the test site. Updating or reinstalling the
# plugin puts the released address back.
set -euo pipefail

URL="${1:-}"
if ! [[ "$URL" =~ ^https?://[A-Za-z0-9./:_-]+$ ]]; then
    echo "Usage: bash testing/set-api-url.sh https://<address>/v1"
    exit 1
fi
URL="${URL%/}/" # the plugin appends the endpoint directly

docker compose -f "$(dirname "$0")/docker-compose.yml" exec -T -u www-data wp sh -c '
    for f in wp-content/plugins/*/jobcapturepro.php; do
        [ -e "$f" ] || { echo "Install the plugin on the test site first."; exit 1; }
        sed -i "s#\(JOBCAPTUREPRO_API_BASE_URL., .\)[^\x27]*#\1$1#" "$f"
        grep -H "JOBCAPTUREPRO_API_BASE_URL" "$f"
    done
' sh "$URL"
