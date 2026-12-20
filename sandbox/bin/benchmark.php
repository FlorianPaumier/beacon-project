<?php

declare(strict_types=1);

use App\Catalog;
use Devgeek\BeaconAdmin\Resource\Application\RelatedRecords;
use Devgeek\BeaconAdmin\Resource\Application\VisibleRecords;
use Devgeek\BeaconAdmin\Resource\UI\Resource;
use Devgeek\BeaconAdmin\Shared\Application\Port\Authorizer;
use Devgeek\BeaconAdmin\Shared\Domain\Ability;
use Devgeek\BeaconAdmin\Shared\Domain\RecordAbility;
use Devgeek\BeaconAdmin\Table\Domain\Column;
use Devgeek\BeaconAdmin\Table\Domain\TableQuery;
use Devgeek\BeaconAdmin\Table\UI\Builder\Table;

require dirname(__DIR__).'/vendor/autoload.php';

$db = new class('sqlite::memory:') extends PDO {
    public int $queries = 0;

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        ++$this->queries;

        return parent::prepare($query, $options);
    }
};
$db->exec("CREATE TABLE records(id INTEGER PRIMARY KEY, kind TEXT, name TEXT, detail TEXT, order_id TEXT)");
$db->exec("WITH RECURSIVE seed(i) AS (VALUES(1) UNION ALL SELECT i+1 FROM seed WHERE i<100000) INSERT INTO records SELECT i,'products','Product '||i,'SKU-'||i,NULL FROM seed");
$access = new class implements Authorizer {
    public int $checks = 0;

    public function can(Ability $ability, mixed $subject): bool
    {
        ++$this->checks;

        if (RecordAbility::ViewAny === $ability) {
            return true;
        }

        return 0 === $subject->id % (RecordAbility::View === $ability ? 2 : 4);
    }
};
$store = new Catalog($db, 'products');
foreach ([10, 50, 100] as $size) {
    $db->queries = $access->checks = 0;
    memory_reset_peak_usage();
    $before = memory_get_usage();
    $start = hrtime(true);
    $rows = $store->fetch(new TableQuery(1, $size, [], [], [], null, false))->rows;
    $visible = new VisibleRecords($store, $access)->load(array_keys($rows));
    $peak = memory_get_peak_usage() - $before;
    printf("%d rows, %d statements, %d checks, %d bytes, %.2f ms\n", $size, $db->queries, $access->checks, $peak, (hrtime(true) - $start) / 1e6);
    if (2 !== $db->queries || $size !== $access->checks || count($visible) !== intdiv($size, 2) || $peak > 4_194_304) {
        throw new RuntimeException('List budget or authorization regression');
    }
    unset($rows, $visible);
}

$resource = Resource::make('products')->store($store)->table(
    Table::make('products')->columns(new Column('name', 'Name', searchable: true))->pageSizes(100)
)->toDefinition();
$db->queries = $access->checks = 0;
memory_reset_peak_usage();
$before = memory_get_usage();
$hits = $resource->search('Product', $access);
$peak = memory_get_peak_usage() - $before;
printf("Panel search, %d statements, %d checks, %d bytes\n", $db->queries, $access->checks, $peak);
if (2 !== $db->queries || 11 !== $access->checks || $peak > 4_194_304 || [2, 4, 6, 8, 10] !== array_keys($hits)) {
    throw new RuntimeException('Panel search budget or authorization regression');
}

$choices = new RelatedRecords($store, $access, ['name'], RecordAbility::Update);
foreach ([1, 5000] as $page) {
    $db->queries = $access->checks = 0;
    memory_reset_peak_usage();
    $before = memory_get_usage();
    $result = $choices->page('Product', $page);
    $peak = memory_get_peak_usage() - $before;
    $expected = range(($page - 1) * 20 + 4, $page * 20, 4);
    printf("Selector page %d, %d statements, %d checks, %d bytes\n", $page, $db->queries, $access->checks, $peak);
    if (2 !== $db->queries || 30 !== $access->checks || $peak > 4_194_304
        || array_column($result['options'], 'id') !== array_map(strval(...), $expected)
        || $result['more'] !== ($page < 5000)) {
        throw new RuntimeException('Relationship query budget, pagination or authorization regression');
    }
}

$owner = 'alice';
$allowed = true;
$checks = 0;
$inbox = new Devgeek\BeaconAdmin\Notification\Infrastructure\Inbox(
    $db,
    static function () use (&$owner) { return $owner; },
    resolve: static function (string $recipient, string $event) use (&$checks, &$allowed) {
        ++$checks;
        return $allowed ? new Devgeek\BeaconAdmin\Notification\Domain\NotificationLink('Orders', $recipient, '/orders/'.$event) : null;
    },
);
$bell = new Devgeek\BeaconAdmin\Notification\UI\Live\Bell($inbox);
for ($i = 1; $i <= 26; ++$i) {
    $inbox->send('order-'.$i, 'New order');
    if (!in_array($i, [1, 25, 26], true)) {
        continue;
    }
    $db->queries = $checks = 0;
    $unread = $inbox->unread();
    $batch = $bell->linkedInbox()->linkedPage(1);
    printf("Inbox %d messages, %d statements, %d link checks\n", $i, $db->queries, $checks);
    if (2 !== $db->queries || $unread !== $i || $checks !== min($i, 25) || count($batch['items']) !== $checks
        || $batch['more'] !== ($i > 25) || $batch['items'][0]['link']?->path !== '/orders/order-'.$i) {
        throw new RuntimeException('Inbox pagination or query budget regression');
    }
}
$owner = 'bob';
if ([] !== $inbox->linkedPage(1)['items']) {
    throw new RuntimeException('Inbox page crossed recipient boundary');
}
$owner = 'alice';
$allowed = false;
try {
    $bell->follow('order-26');
    throw new RuntimeException('Revoked notification link remained active');
} catch (Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException) {
    if (26 !== $inbox->unread()) {
        throw new RuntimeException('Denied action marked a message read');
    }
}
