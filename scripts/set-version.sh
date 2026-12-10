#!/usr/bin/env bash
set -euo pipefail

# Writes the version number everywhere it is recorded:
#   - jobcapturepro.php  (plugin header + JOBCAPTUREPRO_VERSION constant)
#   - README.md          (Stable tag row of the metadata table)
#
# JOBCAPTUREPRO_VERSION is the single source of truth: WordPress reads it from
# the plugin, and webpack reads it to stamp the JS embed bundle, so the plugin
# and the embed built from the same commit always report the same version.
#
# Usage: bash scripts/set-version.sh <version>
# Example: bash scripts/set-version.sh 1.1.9
#
# It only edits the files; commit the result yourself. scripts/release.sh
# calls this too, so a release always carries the version it was asked for.

VERSION="${1:-}"

if ! echo "$VERSION" | grep -qE '^[0-9]+\.[0-9]+\.[0-9]+$'; then
    echo "Error: version must be in x.y.z format (e.g. 1.0.8)" >&2
    echo "Usage: bash scripts/set-version.sh <version>" >&2
    exit 1
fi

cd "$(dirname "$0")/.."

# Cross-platform sed -i: BSD sed (macOS) requires an empty backup ext, GNU sed (Linux) does not.
sed_inplace() {
    if [[ "$OSTYPE" == "darwin"* ]]; then
        sed -i '' "$@"
    else
        sed -i "$@"
    fi
}

sed_inplace "s/Version:           .*/Version:           $VERSION/" jobcapturepro.php
sed_inplace "s/define('JOBCAPTUREPRO_VERSION', '.*')/define('JOBCAPTUREPRO_VERSION', '$VERSION')/" jobcapturepro.php
sed_inplace "s/^| Stable tag | .* |$/| Stable tag | $VERSION |/" README.md

# Fail loudly if a pattern stopped matching, rather than leave a half-bumped tree
grep -q "Version:           $VERSION\$" jobcapturepro.php
grep -q "define('JOBCAPTUREPRO_VERSION', '$VERSION')" jobcapturepro.php
grep -q "^| Stable tag | $VERSION |\$" README.md

echo "Version set to $VERSION"
