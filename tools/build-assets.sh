#!/bin/sh
# Compile controllers and standalone theme stylesheets for distribution.
set -e
cd "$(dirname "$0")/.."
bun install --frozen-lockfile
# SWC's command line asks for "node": hand it Bun.
mkdir -p var/bin
ln -sf "$(command -v bun)" var/bin/node
PATH="$PWD/var/bin:$PATH"
bun --bun run tsc
rm -rf var/typescript assets/dist
php tools/console.php typescript:build
mkdir -p assets/dist
cp -R var/typescript/assets/src/. assets/dist/
sh tools/build-themes.sh
