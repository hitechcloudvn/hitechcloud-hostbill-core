#!/usr/bin/env bash
# Build the installable zip: includes/modules/Other/hitechcloud_reseller with vendor/ (SDK + Guzzle), no dev tools.
# Usage: bin/build-zip.sh [version]
set -euo pipefail
root="$(cd "$(dirname "$0")/.." && pwd)"
version="${1:-dev}"
name="hitechcloud-hostbill-core-${version}"
stage="$(mktemp -d)"
trap 'rm -rf "$stage"' EXIT
cp -R "$root/composer.json" "$root/third_party" "$root/includes" "$stage/"
rm -rf "$stage/includes/modules/Other/hitechcloud_reseller/vendor"
(cd "$stage" && composer install --no-dev --optimize-autoloader --no-interaction --no-progress --quiet)
rm -f "$stage/composer.json" "$stage/composer.lock"
rm -rf "$stage/third_party"
cp "$root/README.md" "$root/README.vi.md" "$root/LICENSE" "$root/CHANGELOG.md" "$stage/"
mkdir -p "$root/dist"
rm -f "$root/dist/$name.zip"
(cd "$stage" && zip -qr "$root/dist/$name.zip" .)
echo "dist/$name.zip"
