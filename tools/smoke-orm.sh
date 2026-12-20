#!/bin/sh
# Called only inside the disposable Symfony project created by smoke-install.sh.
set -eu
cd "$1/app"
test -f ../bundle/src/BeaconAdminBundle.php
test ! -e src/Entity/InventoryItem.php
test ! -e src/Admin/InventoryItemStore.php
export DATABASE_URL='sqlite:///:memory:'
composer require --no-progress --no-scripts 'doctrine/orm:^3' 'doctrine/doctrine-bundle:*'
mkdir -p src/Entity
test ! -e src/Entity/Publication.php
test ! -e src/Entity/StockLocation.php
cat > src/Entity/Publication.php <<'PHP'
<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Publication
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column]
    public string $name;

    #[ORM\Column]
    public string $title;
}
PHP
cat > src/Entity/StockLocation.php <<'PHP'
<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class StockLocation
{
    #[ORM\Id, ORM\Column]
    public int $warehouse;

    #[ORM\Id, ORM\Column]
    public int $shelf;

    #[ORM\Column]
    public string $name;
}
PHP
expect_maker_refusal() {
    destination="config/beacon/$(printf '%s' "$1" | tr '[:upper:]' '[:lower:]').php"
    hint="$2"
    entity="$1"
    shift 2
    test ! -e "$destination"
    if message=$(php bin/console make:beacon:resource "$entity" -n "$@" 2>&1); then
        echo "Unexpected generation for $entity" >&2
        exit 1
    fi
    printf '%s\n' "$message" | grep -F -- "$hint"
    test ! -e "$destination"
}
expect_maker_refusal Publication --title
php bin/console make:beacon:resource Publication --title=title -n
grep -F "recordTitle('title')" config/beacon/publication.php
php -l config/beacon/publication.php
expect_maker_refusal StockLocation --plain
php bin/console make:beacon:resource StockLocation --plain -n
grep -F 'fn (RecordStore $store)' config/beacon/stocklocation.php
php -l config/beacon/stocklocation.php
cat > src/Entity/InventoryItem.php <<'PHP'
<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class InventoryItem
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column]
    public string $name;

    #[ORM\Column(nullable: true), Assert\Email, Assert\NotBlank]
    public ?string $email = null;

    #[ORM\Column]
    public bool $active = true;

    #[ORM\Column(type: 'decimal', precision: 12, scale: 2, nullable: true)]
    public ?string $price = null;

    #[ORM\Column]
    public string $tenant = 'north';

    #[ORM\Column]
    public string $passwordHash = '';
}
PHP
cat > src/Admin/InventoryItemStore.php <<'PHP'
<?php
namespace App\Admin;

use App\Entity\InventoryItem;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;

final readonly class InventoryItemStore
{
    public function __construct(private EntityManagerInterface $manager) {}

    public function __invoke(): QueryBuilder
    {
        return $this->manager->createQueryBuilder()->select('i')->from(InventoryItem::class, 'i')
            ->where('i.tenant = :tenant')->setParameter('tenant', 'north');
    }
}
PHP
factory=config/beacon/inventoryitem.php
expect_maker_refusal InventoryItem --title --title=passwordHash
started=$(date +%s)
php bin/console make:beacon:resource InventoryItem -n
php bin/console beacon:resources | grep 'admin/inventoryitem'
grep -F "EmailInput::make('email')->required()" "$factory"
grep -F "DecimalInput::make('price')" "$factory"
grep -F "new SelectFilter('active'" "$factory"
if grep -Ei 'passwordHash|tenant' "$factory"; then exit 1; fi
cp "$factory" "$1/original.php"
if php bin/console make:beacon:resource InventoryItem -n; then exit 1; fi
cmp "$1/original.php" "$factory"
php <<'PHP'
<?php
require 'vendor/autoload.php';
use App\Entity\InventoryItem;

$kernel = new App\Kernel('dev', true);
$kernel->boot();
$manager = $kernel->getContainer()->get('doctrine')->getManager();
$plain = require 'config/beacon/stocklocation.php';
$custom = new App\Admin\ProductStore();
if ($plain($custom)->store !== $custom) {
    throw new RuntimeException('Plain factory did not retain the custom store');
}
$publication = new App\Entity\Publication();
$publication->name = 'Internal name';
$publication->title = 'Display title';
$makePublication = require 'config/beacon/publication.php';
$source = $manager->createQueryBuilder()->select('p')->from(App\Entity\Publication::class, 'p');
if ($makePublication($source)->recordTitle($publication) !== 'Display title') {
    throw new RuntimeException('Explicit title was ignored');
}
(new Doctrine\ORM\Tools\SchemaTool($manager))->createSchema([$manager->getClassMetadata(InventoryItem::class)]);
$other = new InventoryItem();
$other->tenant = 'south';
$other->name = 'Private';
$manager->persist($other);
$manager->flush();
$factory = require 'config/beacon/inventoryitem.php';
$provider = new App\Admin\InventoryItemStore($manager);
$resource = $factory($provider(...));
$store = $resource->store;
$store->save(null, ['name' => 'Notebook', 'email' => 'shop@example.test', 'active' => true, 'price' => '12.75']);
$manager->clear();
$table = $resource->table();
$query = $table->query('', [], null, false, 1, 10);
$rows = $table->fetch($query)->rows;
if (count($rows) !== 1 || $store->find((string) $other->id) !== null) {
    throw new RuntimeException('Generated store lost tenant scope');
}
$key = (string) array_key_first($rows);
$matches = $table->fetch($table->query('note', ['active' => '1'], 'name', false, 1, 10));
if ($matches->rows !== $rows || $table->fetch($table->query('', ['active' => '0'], null, false, 1, 10))->rows
    || $table->fetch($table->query('missing', [], null, false, 1, 10))->rows) {
    throw new RuntimeException('Generated search and filter mapping failed');
}
$item = $store->find($key);
if ($resource->recordTitle($item) !== 'Notebook' || $item->price !== '12.75'
    || array_diff(array_keys($store->data($item)), ['name','email','active','price'])) {
    throw new RuntimeException('Unexpected title or exposed fields');
}
$store->save($item, ['name' => 'Journal']);
$manager->clear();
$item = $store->find($key);
if ($item->name !== 'Journal') { throw new RuntimeException('Update failed'); }
$store->delete($item);
$manager->clear();
if ($store->fetch($query)->rows || !$manager->find(InventoryItem::class, $other->id)) {
    throw new RuntimeException('Incorrect scoped deletion');
}
echo "Generated ORM resource discovery, field mapping and scoped CRUD passed.\n";
PHP
printf 'Generated resource and verified scoped CRUD in %s seconds after dependencies were installed.\n' "$(( $(date +%s) - started ))"
