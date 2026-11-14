#!/usr/bin/env bash
# ==============================================================================
# GeniousSonu Site Checkup — Dual Distribution Release Builder
#
# Builds two distinct release packages:
# 1. Self-Hosted (genioussonu.me / GitHub Releases):
#    - Includes in-dashboard update checker (class-update-checker.php).
#    - Output: genioussonu-site-checkup.zip & genioussonu-site-checkup-selfhosted.zip
#
# 2. WordPress.org Directory Release:
#    - Complies with Guideline 8: completely strips class-update-checker.php.
#    - Output: genioussonu-site-checkup-wporg.zip & directory build/wporg/genioussonu-site-checkup/
# ==============================================================================

set -e

if [ -n "${1:-}" ]; then
    VERSION="$1"
else
    VERSION=$(grep "Version:" genioussonu-site-checkup.php | head -n1 | awk '{print $NF}' | tr -d '\r')
    VERSION="${VERSION:-1.3.3}"
fi
ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

echo "======================================================="
echo " Building GeniousSonu Site Checkup v${VERSION}"
echo "======================================================="

cd "${ROOT_DIR}"

# 1. Auto-generate update-info.json and verify version consistency before building
if command -v php >/dev/null 2>&1; then
    php bin/generate-update-info.php
    php bin/check-version-consistency.php --tag="v${VERSION}"
elif [ -f "/home/dayshift/.config/Local/lightning-services/php-8.2.29+0/bin/linux/bin/php" ]; then
    LD_LIBRARY_PATH=/home/dayshift/.config/Local/lightning-services/php-8.2.29+0/bin/linux/shared-libs /home/dayshift/.config/Local/lightning-services/php-8.2.29+0/bin/linux/bin/php bin/generate-update-info.php
    LD_LIBRARY_PATH=/home/dayshift/.config/Local/lightning-services/php-8.2.29+0/bin/linux/shared-libs /home/dayshift/.config/Local/lightning-services/php-8.2.29+0/bin/linux/bin/php bin/check-version-consistency.php --tag="v${VERSION}"
fi

# Clean previous build artifacts and old root zip variants
rm -rf build/
rm -f genioussonu-site-checkup*.zip site-checkup-pro*.zip genioussonu-site-checkup*.zip
mkdir -p build/self-hosted/genioussonu-site-checkup
mkdir -p build/wporg/genioussonu-site-checkup

copy_dist_files() {
    local target_dir="$1"
    if command -v rsync >/dev/null 2>&1; then
        rsync -rc --exclude-from='.distignore' ./ "${target_dir}/"
    else
        python bin/copy-dist.py "${target_dir}" || python3 bin/copy-dist.py "${target_dir}"
    fi
}

create_zip() {
    local zip_path="$1"
    local source_dir="$2"
    if command -v zip >/dev/null 2>&1; then
        zip -r "${zip_path}" "${source_dir}" -x "*.DS_Store"
    else
        python -c "
import zipfile, os, sys
zip_path, src_dir = sys.argv[1], sys.argv[2]
with zipfile.ZipFile(zip_path, 'w', compression=zipfile.ZIP_DEFLATED) as z:
    for root, dirs, files in os.walk(src_dir):
        for f in files:
            if f == '.DS_Store':
                continue
            p = os.path.join(root, f)
            arcname = os.path.relpath(p, '.')
            z.write(p, arcname)
" "${zip_path}" "${source_dir}"
    fi
}

# 2. Build Target A: Self-Hosted Release (includes Update Checker)
echo "Packaging Target 1: Self-Hosted (with Update Checker)..."
copy_dist_files "build/self-hosted/genioussonu-site-checkup"

cd build/self-hosted
create_zip "../genioussonu-site-checkup-selfhosted.zip" "genioussonu-site-checkup"
cd "${ROOT_DIR}"

# 3. Build Target B: WordPress.org Release (Guideline 8 Compliant: Strips Update Checker)
echo "Packaging Target 2: WordPress.org Compliant (stripped update-checker, slug: genioussonu-site-checkup)..."
copy_dist_files "build/wporg/genioussonu-site-checkup"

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
create_zip "../genioussonu-site-checkup-wporg.zip" "genioussonu-site-checkup"
# Copy the single official package for WordPress.org publication
cp ../genioussonu-site-checkup-wporg.zip "${ROOT_DIR}/genioussonu-site-checkup.zip"
cd "${ROOT_DIR}"
rm -rf build/

echo ""
echo "======================================================="
echo " Build Complete:"
echo " Official Package for Publish: genioussonu-site-checkup.zip ($(du -h genioussonu-site-checkup.zip | cut -f1)) [WP.org Compliant, Latest]"
echo " WP.org Build Dir:             build/wporg/genioussonu-site-checkup/"
echo "======================================================="
