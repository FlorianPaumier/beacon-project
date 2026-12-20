#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
output=$(mktemp -d)
mkdir "$output/bundle"
rsync -a --exclude='._*' composer.json LICENSE README.md SECURITY.md src assets config translations templates "$output/bundle/"
cd "$output/bundle"
export COMPOSER_ROOT_VERSION=dev-main
composer validate --no-check-lock
composer archive --format=zip --dir="$output" --file=beacon-admin-preview
cd "$output"
unzip -q beacon-admin-preview.zip -d clean
for file in composer.json src/BeaconAdminBundle.php assets/dist/controllers/panel_controller.js assets/dist/styles/themes/light.css templates/panel/shell.html.twig config/panels.php translations/beacon_admin+intl-icu.fr.php; do
    test -s "clean/$file"
done
test ! -d clean/sandbox
test ! -d clean/vendor
echo "$output/beacon-admin-preview.zip"
