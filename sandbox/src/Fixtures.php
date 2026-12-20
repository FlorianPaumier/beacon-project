<?php

declare(strict_types=1);

namespace App;

use Devgeek\BeaconAdmin\Notification\Infrastructure\Inbox;

final class Fixtures
{
    private const array RECORDS = [
        'products' => ['Canvas tote' => 'CT-104', 'Pocket notebook' => 'PN-013', 'Oak desk tray' => 'OD-220'],
        'categories' => ['Stationery' => 'Office', 'Bags' => 'Travel'],
        'customers' => ['Alex Morgan' => 'alex@example.test', 'Sam Chen' => 'sam@example.test'],
        'orders' => ['Order 1042' => 'Processing', 'Order 1041' => 'Shipped'],
        'users' => ['Morgan Lee' => 'Sales', 'Casey Taylor' => 'Support'],
        'stock_north' => ['Northern compass' => 'N1'],
        'stock_south' => ['Southern compass' => 'S1'],
    ];

    public static function prepare(\PDO $db, string $mode): void
    {
        if ('--reset' === $mode) {
            foreach (['order_products', 'records', 'beacon_inbox', 'beacon_expiry', 'beacon_rows', 'beacon_runs'] as $table) {
                $db->exec('DROP TABLE IF EXISTS '.$table);
            }
        }

        $columns = $db->query('PRAGMA table_info(records)')->fetchAll(\PDO::FETCH_COLUMN, 1);
        if ($columns) {
            foreach (['attachments', 'order_id', 'archived_at'] as $column) {
                if (!in_array($column, $columns, true)) {
                    $db->exec('ALTER TABLE records ADD COLUMN '.$column.' TEXT');
                }
            }
            if (!in_array('stock_id', $columns, true)) {
                $db->exec('ALTER TABLE records ADD COLUMN stock_id INTEGER');
            }
        } else {
            $db->exec('CREATE TABLE records (id INTEGER PRIMARY KEY, kind TEXT NOT NULL, name TEXT NOT NULL, detail TEXT NOT NULL, attachments TEXT, order_id TEXT, archived_at TEXT, stock_id INTEGER)');
            foreach (['admin', 'editor', 'reader'] as $user) {
                (new Inbox($db, static fn () => $user))->send('order-1042', 'Order 1042 is ready to pack.');
            }
        }

        $db->exec('CREATE TABLE IF NOT EXISTS order_products (order_id INTEGER NOT NULL, product_id INTEGER NOT NULL, PRIMARY KEY(order_id, product_id))');
        $db->exec('CREATE TRIGGER IF NOT EXISTS unlink_products AFTER DELETE ON records BEGIN
            DELETE FROM order_products WHERE order_id=OLD.id OR product_id=OLD.id;
        END');
        $db->exec("CREATE TRIGGER IF NOT EXISTS check_stock_note BEFORE INSERT ON records
            WHEN NEW.kind IN ('stock_north_notes','stock_south_notes') AND NOT EXISTS (
                SELECT 1 FROM records WHERE id=NEW.stock_id AND kind || '_notes'=NEW.kind
            ) BEGIN
            SELECT RAISE(ABORT, 'Invalid stock note parent');
        END");
        $db->exec("CREATE TRIGGER IF NOT EXISTS delete_stock_notes AFTER DELETE ON records
            WHEN OLD.kind IN ('stock_north','stock_south') BEGIN
            DELETE FROM records WHERE kind=OLD.kind || '_notes' AND stock_id=OLD.id;
        END");
        if ($columns && '--add-stores' !== $mode) {
            return;
        }
        $exists = $db->prepare('SELECT 1 FROM records WHERE kind = ? LIMIT 1');
        $insert = $db->prepare('INSERT INTO records (kind, name, detail) VALUES (?, ?, ?)');
        foreach (self::RECORDS as $kind => $rows) {
            if ($columns) {
                if (!str_starts_with($kind, 'stock_')) {
                    continue;
                }
                $exists->execute([$kind]);
                if ($exists->fetchColumn()) {
                    continue;
                }
            }
            foreach ($rows as $name => $detail) {
                $insert->execute([$kind, $name, $detail]);
            }
        }
    }
}
