<?php

declare(strict_types=1);

use App\Fixtures;

require dirname(__DIR__).'/vendor/autoload.php';

$db = new PDO('sqlite::memory:');
$db->exec('CREATE TABLE records (id INTEGER PRIMARY KEY, kind TEXT, name TEXT, detail TEXT)');
$db->exec("INSERT INTO records VALUES (41, 'stock_north', 'Custom stock', 'A'), (42, 'returns', 'Repair', 'B')");
$db->exec("CREATE TABLE beacon_runs AS SELECT 'private' AS payload");
$db->exec("CREATE TABLE beacon_inbox AS SELECT 'message' AS body");
Fixtures::prepare($db, '--upgrade');
$db->exec("UPDATE records SET attachments='private-file', order_id='8' WHERE id=42");
Fixtures::prepare($db, '--upgrade');
if (2 !== $db->query('SELECT COUNT(*) FROM records')->fetchColumn()) {
    throw new RuntimeException('Startup must preserve empty stores.');
}
Fixtures::prepare($db, '--add-stores');
Fixtures::prepare($db, '--add-stores');
if (3 !== $db->query('SELECT COUNT(*) FROM records')->fetchColumn()
    || 'Custom stock' !== $db->query('SELECT name FROM records WHERE id=41')->fetchColumn()
    || 'Southern compass' !== $db->query("SELECT name FROM records WHERE kind='stock_south'")->fetchColumn()
    || 'private-file' !== $db->query("SELECT attachments FROM records WHERE id=42 AND order_id='8'")->fetchColumn()
    || 'private' !== $db->query('SELECT payload FROM beacon_runs')->fetchColumn()
    || 'message' !== $db->query('SELECT body FROM beacon_inbox')->fetchColumn()) {
    throw new RuntimeException('Store setup changed existing data.');
}
Fixtures::prepare($db, '--reset');
$records = $db->query('SELECT * FROM records ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
Fixtures::prepare($db, '--reset');
if (13 !== count($records) || $records !== $db->query('SELECT * FROM records ORDER BY id')->fetchAll(PDO::FETCH_ASSOC)
    || 3 !== $db->query('SELECT COUNT(*) FROM beacon_inbox')->fetchColumn()) {
    throw new RuntimeException('Fixture reset is not deterministic.');
}
$db->exec('INSERT INTO order_products VALUES (8,1),(9,1),(9,2)');
$db->exec("UPDATE records SET archived_at=CURRENT_TIMESTAMP WHERE id=4");
Fixtures::prepare($db, '--upgrade');
if (null !== (new App\Catalog($db, 'categories'))->find('4')
    || null === (new App\Catalog($db, 'categories', includeArchived: true))->find('4')) {
    throw new RuntimeException('Archived category visibility changed during upgrade.');
}
$products = new App\Catalog($db, 'products', '8');
if (null === $products->find('1') || null !== $products->find('2')) {
    throw new RuntimeException('Upgrade lost or mixed order memberships.');
}
$db->exec('DELETE FROM records WHERE id=8');
if (2 !== $db->query('SELECT COUNT(*) FROM order_products')->fetchColumn()) {
    throw new RuntimeException('Order deletion changed unrelated links.');
}
$db->exec('DELETE FROM records WHERE id=1');
if ([[9, 2]] !== $db->query('SELECT order_id, product_id FROM order_products')->fetchAll(PDO::FETCH_NUM)) {
    throw new RuntimeException('Product deletion left incorrect links.');
}
Fixtures::prepare($db, '--reset');
if (0 !== $db->query('SELECT COUNT(*) FROM order_products')->fetchColumn()) {
    throw new RuntimeException('Reset retained product links.');
}
$north = new App\Catalog($db, 'stock_north_notes', stockId: 12);
$south = new App\Catalog($db, 'stock_south_notes', stockId: 13);
$north->save(null, ['name' => 'North shelf']);
$key = $db->lastInsertId();
$note = $north->find($key) ?? throw new RuntimeException('Missing north note.');
$south->save(null, ['name' => 'South shelf']);
$southKey = $db->lastInsertId();
$db->exec("INSERT INTO records (id,kind,name,detail) VALUES (99,'stock_north','Reserve','N2')");
$reserve = new App\Catalog($db, 'stock_north_notes', stockId: 99);
foreach ([$south, $reserve, new App\Catalog($db, 'stock_south_notes', stockId: 12)] as $other) {
    if (null !== $other->find($key)) {
        throw new RuntimeException('Stock note escaped parent scope.');
    }
    $other->save($note, ['name' => 'Wrong shelf']);
    $other->delete($note);
}
try {
    (new App\Catalog($db, 'stock_north_notes', stockId: 13))->save(null, ['name' => 'Wrong store']);
    throw new RuntimeException('Cross-store note accepted.');
} catch (PDOException $error) {
    if (!str_contains($error->getMessage(), 'Invalid stock note parent')) {
        throw $error;
    }
}
Fixtures::prepare($db, '--upgrade');
if ('North shelf' !== $north->find($key)?->name) {
    throw new RuntimeException('Stock note changed outside its parent.');
}
$db->exec('DELETE FROM records WHERE id=12');
if (null !== $north->find($key) || 'South shelf' !== $south->find($southKey)?->name) {
    throw new RuntimeException('Incorrect stock note cleanup.');
}
echo "Sandbox upgrade, stock notes, order memberships, empty stores and fixture reset passed.\n";
