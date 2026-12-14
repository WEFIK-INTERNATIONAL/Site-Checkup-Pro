#!/usr/bin/env bash
# ==============================================================================
# Site Checkup — Dual Distribution Release Builder
#
# Builds two distinct release packages:
# 1. Self-Hosted (genioussonu.me / GitHub Releases):
#    - Includes in-dashboard update checker (class-update-checker.php).
#    - Output: genioussonu-site-checkup-selfhosted.zip (attached to GitHub Releases)
#
# 2. WordPress.org Directory Release:
#    - Complies with Guideline 8: completely strips class-update-checker.php.
#    - Output: genioussonu-site-checkup.zip (the official WordPress.org package)
# ==============================================================================

set -e

if [ -n "${1:-}" ]; then
    VERSION="$1"
else
    VERSION=$(grep "Version:" genioussonu-site-checkup.php | head -n1 | awk '{print $NF}' | tr -d '\r')
fi
ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

echo "======================================================="
echo " Building Site Checkup v${VERSION}"
echo "======================================================="

cd "${ROOT_DIR}"

# 1. Auto-generate update-info.json and verify version consistency before building
php bin/generate-update-info.php
php bin/check-version-consistency.php --tag="v${VERSION}"

# Clean previous build artifacts and old root zip variants
rm -rf build/
rm -f genioussonu-site-checkup*.zip
mkdir -p build/self-hosted/genioussonu-site-checkup
mkdir -p build/wporg/genioussonu-site-checkup

# 2. Build Target A: Self-Hosted Release (includes Update Checker)
echo "Packaging Target 1: Self-Hosted (with Update Checker)..."
rsync -rc --exclude-from='.distignore' ./ build/self-hosted/genioussonu-site-checkup/

cd build/self-hosted
zip -r ../genioussonu-site-checkup-selfhosted.zip genioussonu-site-checkup -x "*.DS_Store"
cd "${ROOT_DIR}"

# 3. Build Target B: WordPress.org Release (Guideline 8 Compliant: Strips Update Checker)
echo "Packaging Target 2: WordPress.org Compliant (stripped update-checker, slug: genioussonu-site-checkup)..."
rsync -rc --exclude-from='.distignore' ./ build/wporg/genioussonu-site-checkup/

# Strip update checker completely from WP.org build target
rm -f build/wporg/genioussonu-site-checkup/includes/class-update-checker.php
rm -rf build/wporg/genioussonu-site-checkup/includes/plugin-update-checker/
rm -f build/wporg/genioussonu-site-checkup/update-info.json

# Strip Tier 2 Nginx companion completely from WP.org build target
rm -f build/wporg/genioussonu-site-checkup/includes/class-nginx-tier2.php

# Strip internal dev and agent files completely from release builds
rm -rf build/wporg/genioussonu-site-checkup/.agents/
rm -f build/wporg/genioussonu-site-checkup/AGENTS.md
rm -f build/wporg/genioussonu-site-checkup/DEVELOPMENT.md
rm -f build/wporg/genioussonu-site-checkup/CONTRIBUTING.md
rm -f build/wporg/genioussonu-site-checkup/README.md
rm -f build/wporg/genioussonu-site-checkup/RELEASING.md
rm -rf build/wporg/genioussonu-site-checkup/.wordpress-org/
rm -rf build/self-hosted/genioussonu-site-checkup/.agents/
rm -f build/self-hosted/genioussonu-site-checkup/AGENTS.md
rm -f build/self-hosted/genioussonu-site-checkup/DEVELOPMENT.md
rm -f build/self-hosted/genioussonu-site-checkup/CONTRIBUTING.md
rm -f build/self-hosted/genioussonu-site-checkup/README.md
rm -f build/self-hosted/genioussonu-site-checkup/RELEASING.md
rm -rf build/self-hosted/genioussonu-site-checkup/.wordpress-org/

cd build/wporg
zip -r ../genioussonu-site-checkup-wporg.zip genioussonu-site-checkup -x "*.DS_Store"
# Copy the single official package for WordPress.org publication
cp ../genioussonu-site-checkup-wporg.zip "${ROOT_DIR}/genioussonu-site-checkup.zip"
cd "${ROOT_DIR}"
# Keep the self-hosted package (referenced by update-info.json download_url) next to the official zip.
cp build/genioussonu-site-checkup-selfhosted.zip "${ROOT_DIR}/genioussonu-site-checkup-selfhosted.zip"
rm -rf build/

echo ""
echo "======================================================="
echo " Build Complete:"
echo " Official Package for Publish: genioussonu-site-checkup.zip ($(du -h genioussonu-site-checkup.zip | cut -f1)) [WP.org Compliant, Latest]"
echo " Self-hosted Package:          genioussonu-site-checkup-selfhosted.zip"
echo "======================================================="
