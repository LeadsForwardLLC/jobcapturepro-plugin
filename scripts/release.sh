#!/usr/bin/env bash
set -e

# Usage: bash scripts/release.sh <version> [base-branch]
# Example: bash scripts/release.sh 1.0.8
# Example: bash scripts/release.sh 1.1.7 fix/some-branch

VERSION="$1"
BASE_BRANCH="${2:-main}"

if [ -z "$VERSION" ]; then
    echo "Error: version argument required."
    echo "Usage: bash scripts/release.sh <version>"
    exit 1
fi

# Validate version format
if ! echo "$VERSION" | grep -qE '^[0-9]+\.[0-9]+\.[0-9]+$'; then
    echo "Error: version must be in x.y.z format (e.g. 1.0.8)"
    exit 1
fi

BRANCH="release/$VERSION"

# Must start from the base branch (defaults to main)
echo "Switching to $BASE_BRANCH and pulling latest..."
git checkout "$BASE_BRANCH"
git pull origin "$BASE_BRANCH"

# Ensure working tree is clean
if ! git diff --quiet || ! git diff --cached --quiet; then
    echo "Error: working tree is not clean. Commit or stash changes before releasing."
    exit 1
fi

# The JS embed is built from the base branch and reports the version it finds
# there, so the base branch should already carry the version being released.
BASE_VERSION=$(sed -nE "s/^define\('JOBCAPTUREPRO_VERSION', '([^']+)'\).*/\1/p" jobcapturepro.php)
VERSION_MISMATCH=""
if [ "$BASE_VERSION" != "$VERSION" ]; then
    VERSION_MISMATCH="yes"
fi

# Build dist files
echo "Building dist files..."
npm run build

# Create release branch
echo "Creating branch $BRANCH..."
git checkout -b "$BRANCH"

# Set the version in jobcapturepro.php (plugin header + constant) and README.md
# (Stable tag). A no-op when the base branch was already bumped.
bash scripts/set-version.sh "$VERSION"

# Force-add the WP plugin dist assets (dist/ is gitignored; dist/embed
# is the non-WordPress embed bundle and does not ship in the plugin)
git add -f dist/js dist/css

# Remove everything from git index, then re-add only prod files
echo "Stripping dev files — keeping only prod files..."
git rm -r --cached . -q

# Re-add only the files that belong in the release
PROD_FILES=(
    LICENSE.TXT
    README.md
    index.php
    jobcapturepro.php
    uninstall.php
    admin/class-jobcapturepro-admin.php
    admin/index.php
    includes/class-jobcapturepro-loader.php
    includes/class-jobcapturepro-templates.php
    includes/class-jobcapturepro.php
    includes/class-template-loader.php
    includes/helpers.php
    includes/index.php
    public/class-jobcapturepro-shortcodes.php
    public/index.php
    templates/checkin-card.php
    templates/checkins-slider.php
    templates/company-info.php
    templates/company-stats.php
    templates/cta-section.php
    templates/powered-by-footer.php
    templates/single-checkin.php
)

for f in "${PROD_FILES[@]}"; do
    if [ -e "$f" ]; then
        git add "$f"
    else
        echo "Warning: $f not found, skipping"
    fi
done

# Add the WP plugin dist files (embed bundle excluded)
git add -f dist/js dist/css

# Commit
git commit -m "Release $VERSION - only the prod files kept"

# Build the zip customers download
bash scripts/package.sh "$BRANCH"

echo ""
echo "Done! Release branch '$BRANCH' and dist/jobcapturepro.zip are ready."
echo "Review the changes, then push the branch and publish the release with the zip attached:"
echo "  git push -u origin $BRANCH"
echo "  gh release create v$VERSION dist/jobcapturepro.zip --target $BRANCH --title v$VERSION --generate-notes"
echo ""
echo "Always attach the zip: the website and the dashboard download it from the latest release."

if [ -n "$VERSION_MISMATCH" ]; then
    echo ""
    echo "Note: $BASE_BRANCH says version $BASE_VERSION, not $VERSION. The plugin release above is"
    echo "correct, but the JS embed is built from $BASE_BRANCH and will keep reporting $BASE_VERSION."
    echo "To keep them matching, bump $BASE_BRANCH as well (through a PR if it is protected):"
    echo "  bash scripts/set-version.sh $VERSION && git commit -am 'Bump version to $VERSION'"
fi
