#!/usr/bin/env bash
set -euo pipefail

# Builds dist/jobcapturepro.zip, the plugin zip customers install, from a
# release branch or tag. scripts/release.sh runs this for a new release.
#
# Usage: bash scripts/package.sh <release-branch-or-tag>
# Example: bash scripts/package.sh v1.1.8
#
# Attach the zip to the GitHub release under this exact file name. The website
# and the dashboard link to
# https://github.com/LeadsForwardLLC/jobcapturepro-plugin/releases/latest/download/jobcapturepro.zip

# The folder inside the zip must never change: WordPress replaces an installed
# plugin only when the folder name matches, and otherwise adds a second copy.
# This is the name in GitHub's zip of main, which the website served until
# 1.1.9, so those sites update in place.
FOLDER="jobcapturepro-plugin-main"
OUT="dist/jobcapturepro.zip"

REF="${1:-}"
if [ -z "$REF" ]; then
    echo "Usage: bash scripts/package.sh <release-branch-or-tag>" >&2
    exit 1
fi

cd "$(dirname "$0")/.."

# Stop if the ref is not a built release (main and develop have no dist/)
for f in \
    jobcapturepro.php \
    dist/css/tailwind.min.css \
    dist/js/map.min.js \
    dist/js/checkins/slider.min.js \
    dist/js/checkins/checkins-pagination.min.js
do
    if ! git cat-file -e "$REF:$f" 2>/dev/null; then
        echo "Error: $REF has no $f, so it is not a built release." >&2
        exit 1
    fi
done

mkdir -p dist
git archive --format=zip --prefix="$FOLDER/" -o "$OUT" "$REF"
echo "Built $OUT from $REF"
