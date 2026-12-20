#!/bin/bash
# The repository is mounted read-only on /src: Composer writes on an external
# (ExFAT) volume through Docker Desktop have emptied composer.json.
set -eo pipefail
for file in composer.json phpunit.xml.dist phpstan.neon.dist .php-cs-fixer.dist.php mago.toml deptrac.layers.yaml deptrac.contexts.yaml package.json bun.lock tsconfig.json .swcrc; do
    cp "/src/$file" "/app/$file"
done
# Copied, not linked: PHP CS Fixer skipped files behind symlinked folders.
# Docker Desktop can list AppleDouble files but cannot open them on ExFAT.
directories=(src tests assets templates tools translations config recipe)
cd /app
rm -rf "${directories[@]}"
tar -C /src --exclude='._*' -cf - "${directories[@]}" | tar -C /app -xf -
exec "$@"
