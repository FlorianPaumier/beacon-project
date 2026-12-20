#!/bin/sh
# Keep one source for component styles and ship one self-contained file per theme.
set -eu
cd "$(dirname "$0")/../assets"
mkdir -p dist/styles/themes
for theme in styles/themes/*.css; do
    cat styles/base.css "$theme" > "dist/$theme"
done
