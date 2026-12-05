#!/bin/sh
# The repository is mounted read-only on /src: Composer writes on an external
# (ExFAT) volume through Docker Desktop have emptied composer.json.
set -e
for file in composer.json phpunit.xml.dist phpstan.neon.dist .php-cs-fixer.dist.php mago.toml deptrac.layers.yaml deptrac.contexts.yaml package.json bun.lock tsconfig.json .swcrc; do
    cp "/src/$file" "/app/$file"
done
# Copied, not linked: PHP CS Fixer skipped files behind symlinked folders.
for directory in src tests assets templates tools translations config recipe; do
    rm -rf "/app/$directory"
    cp -R "/src/$directory" "/app/$directory"
    find "/app/$directory" -name '._*' -delete
done
exec "$@"
