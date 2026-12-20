#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
case "${1:-}" in
    7.4|8.0|8.1|8.2) line="$1.*" ;;
    *) echo 'Usage: sh tools/smoke-install.sh 7.4|8.0|8.1|8.2' >&2; exit 2 ;;
esac
baseline=236ed03bb1993d068fbb856044774118fb36c8ab
if [ "${2:-}" = --upgrade ] && ! git cat-file -e "$baseline^{commit}" 2>/dev/null; then
    echo "Upgrade smoke test requires a Git checkout containing the baseline commit $baseline." >&2
    exit 2
fi
example="$PWD/sandbox/bin/messenger.php"
orm="$PWD/tools/smoke-orm.sh"
root=$(mktemp -d)
if [ "${BEACON_KEEP_SMOKE:-0}" != 1 ]; then
    trap 'rm -rf "$root"' EXIT
fi
echo "Testing Symfony $line in $root"
mkdir "$root/bundle"
rsync -a --exclude='._*' composer.json src config templates translations assets "$root/bundle/"
if [ "${2:-}" = --upgrade ]; then
    mkdir "$root/previous"
    git archive "$baseline" | tar -x -C "$root/previous"
fi
cd "$root"
export DEFAULT_URI=http://localhost APP_ENV=dev APP_SECRET=smoke-test-only COMPOSER_NO_INTERACTION=1
composer create-project --no-progress --no-scripts "symfony/skeleton:$line" app
cd app
if [ "${2:-}" = --upgrade ]; then
    composer config repositories.beacon '{"type":"path","url":"../previous","options":{"symlink":false,"versions":{"devgeek/beacon-admin":"dev-previous"}}}'
    composer require --no-progress --no-scripts devgeek/beacon-admin:dev-previous 'symfony/security-bundle:*'
    cat > verify-action.php <<'PHP'
<?php
require 'vendor/autoload.php';
use Devgeek\BeaconAdmin\Action\UI\Builder\Action;
use Devgeek\BeaconAdmin\Shared\Domain\Ability;

enum Permission implements Ability {
    case Archive;
    public function attribute(): string { return 'product.archive'; }
}
$action = Action::make('archive')->authorize(Permission::Archive)->recordRequired()
    ->requiresConfirmation()->slideOver()->action(static fn () => 'archived')->toDefinition();
if ($action->key()->value !== 'archive' || $action->ability !== Permission::Archive ||
    !$action->recordRequired || !$action->modal?->slideOver || ($action->handle)() !== 'archived') {
    throw new RuntimeException('Archive action changed during upgrade');
}
echo "Archive action verified on ".Composer\InstalledVersions::getPrettyVersion('devgeek/beacon-admin')."\n";
PHP
    php verify-action.php
    APP_ENV=prod APP_DEBUG=0 php bin/console cache:warmup
fi
composer config repositories.beacon '{"type":"path","url":"../bundle","options":{"versions":{"devgeek/beacon-admin":"dev-main"}}}'
composer require --no-progress --no-scripts devgeek/beacon-admin:dev-main 'symfony/security-bundle:*'
if [ "${2:-}" = --upgrade ]; then
    php verify-action.php
    APP_ENV=prod APP_DEBUG=0 php bin/console cache:clear --no-warmup
fi
check_optional_packages() {
    php -r '
        require "vendor/autoload.php";
        foreach (["symfony/maker-bundle", "symfony/messenger", "symfony/ux-icons", "doctrine/dbal", "doctrine/orm"] as $package) {
            if (Composer\InstalledVersions::isInstalled($package) !== in_array($package, $argv, true)) {
                throw new RuntimeException("Unexpected installation state for ".$package);
            }
        }
        echo "Optional packages verified: ".implode(", ", array_slice($argv, 1)).PHP_EOL;
    ' "$@"
}
check_optional_packages
php bin/console beacon:install
php bin/console beacon:doctor
if [ "${2:-}" != --upgrade ]; then
    # Keep the same locked skeleton and relative bundle path in both hosts.
    rsync -a --exclude=/var/ --exclude=/vendor/ ./ ../queue/
    (
        cd ../queue
        composer install --no-progress --no-scripts
        composer require --no-progress --no-scripts 'symfony/messenger:*'
        check_optional_packages symfony/messenger
        php "$example"
    )
    if [ "${BEACON_KEEP_SMOKE:-0}" != 1 ]; then
        rm -rf "$root/queue"
    fi
fi
composer require --no-progress --no-scripts --dev 'symfony/maker-bundle:^1.64'
check_optional_packages symfony/maker-bundle
php bin/console beacon:install
php bin/console make:beacon:panel Admin -n
php bin/console make:beacon:page Overview -n
php bin/console make:beacon:resource Product --plain -n
php bin/console beacon:doctor
php bin/console debug:router beacon.admin
php bin/console beacon:panels | grep overview
php -l config/beacon/product.php
# A conventional host store is discovered without custom service definitions.
mkdir -p src/Admin
cat > src/Admin/ProductStore.php <<'PHP'
<?php
namespace App\Admin;

use Devgeek\BeaconAdmin\Resource\Application\RecordStore;
use Devgeek\BeaconAdmin\Table\Domain\TablePage;
use Devgeek\BeaconAdmin\Table\Domain\TableQuery;

final class ProductStore implements RecordStore
{
    public function fetch(TableQuery $query): TablePage { throw new \LogicException('Unexpected query'); }
    public function find(string $key): ?object { throw new \LogicException('Unexpected lookup'); }
    public function title(object $record): string { return $record->name; }
    public function data(object $record): array { return ['name' => $record->name]; }
    public function save(?object $record, array $data): void { throw new \LogicException('Unexpected save'); }
    public function delete(object $record): void { throw new \LogicException('Unexpected delete'); }
}
PHP
php bin/console beacon:resources | grep 'admin/product'
if [ "${2:-}" = --upgrade ]; then
    # Compile the non-debug router only after registering the new panel and store.
    export APP_ENV=prod APP_DEBUG=0
    php bin/console cache:clear --no-warmup
    php bin/console cache:warmup
fi
php <<'PHP'
<?php
require 'vendor/autoload.php';
$kernel = new App\Kernel(getenv('APP_ENV'), false);
$request = Symfony\Component\HttpFoundation\Request::create('/admin/product');
$response = $kernel->handle($request);
if (!in_array($response->getStatusCode(), [401, 403], true)) {
    throw new RuntimeException('Unexpected anonymous status '.$response->getStatusCode());
}
$kernel->terminate($request, $response);
echo "Anonymous access denied\n";
PHP
if [ "${2:-}" = --upgrade ]; then
    composer require --no-progress --no-scripts 'symfony/messenger:*'
    check_optional_packages symfony/maker-bundle symfony/messenger
    php "$example"
else
    sh "$orm" "$root"
    check_optional_packages symfony/maker-bundle doctrine/dbal doctrine/orm
fi
