<?php

declare(strict_types=1);

namespace App;

use Devgeek\BeaconAdmin\Resource\Application\BatchRecordStore;
use Devgeek\BeaconAdmin\Table\Domain\TablePage;
use Devgeek\BeaconAdmin\Table\Domain\TableQuery;

final readonly class Catalog implements BatchRecordStore
{
    public function __construct(private \PDO $db, private string $kind, private ?string $order = null, private bool $includeArchived = false, private ?int $stockId = null)
    {
        if (str_ends_with($kind, '_notes') && null === $stockId) {
            throw new \InvalidArgumentException('Stock notes require a parent item.');
        }
    }

    private function scope(?TableQuery $query = null): array
    {
        $sql = ' FROM records WHERE kind = ?';
        if ('categories' === $this->kind && !$this->includeArchived) {
            $sql .= ' AND archived_at IS NULL';
        }
        foreach ($query?->words ?? [] as $word) {
            $sql .= ' AND instr(lower(name), lower(?)) > 0';
        }
        $args = [$this->kind, ...($query?->words ?? [])];
        if (null !== $this->stockId) {
            $sql .= ' AND stock_id = ?';
            $args[] = $this->stockId;
        }
        if (null !== $this->order) {
            $sql .= 'products' === $this->kind
                ? ' AND id IN (SELECT product_id FROM order_products WHERE order_id = ?)'
                : ' AND order_id = ?';
            $args[] = $this->order;
        }
        if (isset($query->filters['detail'])) {
            $sql .= ' AND detail = ?';
            $args[] = $query->filters['detail'];
        }

        return [$sql, $args];
    }

    public function counts(TableQuery $query): array
    {
        [$where, $args] = $this->scope($query);
        $statement = $this->db->prepare('SELECT detail, COUNT(*)'.$where.' GROUP BY detail');
        $statement->execute($args);

        return $statement->fetchAll(\PDO::FETCH_KEY_PAIR);
    }

    public function fetch(TableQuery $query): TablePage
    {
        [$where, $args] = $this->scope($query);
        $sql = 'SELECT id, name, detail'.$where;
        $sql .= match ($query->sort) {
            'name' => $query->descending ? ' ORDER BY name DESC, id' : ' ORDER BY name, id',
            default => ' ORDER BY id',
        };
        $statement = $this->db->prepare($sql.' LIMIT '.($query->size + 1).' OFFSET '.$query->offset());
        $statement->execute($args);
        $rows = $statement->fetchAll(\PDO::FETCH_UNIQUE | \PDO::FETCH_ASSOC);

        $total = null;
        if (null !== $this->order || null !== $this->stockId) {
            $count = $this->db->prepare('SELECT COUNT(*)'.$where);
            $count->execute($args);
            $total = (int) $count->fetchColumn();
        }

        return new TablePage(array_slice($rows, 0, $query->size, true), count($rows) > $query->size, $total);
    }

    public function findMany(array $keys): array
    {
        if (!$keys || count($keys) > 100) {
            return [];
        }
        $slots = implode(',', array_fill(0, count($keys), '?'));
        [$where, $args] = $this->scope();
        $query = $this->db->prepare("SELECT *".$where." AND id IN ($slots)");
        $query->execute([...$args, ...$keys]);
        $records = [];
        while ($record = $query->fetchObject()) {
            $records[$record->id] = $record;
        }

        return $records;
    }

    public function find(string $key): ?object
    {
        return $this->findMany([$key])[$key] ?? null;
    }

    public function title(object $record): string
    {
        return $record->name;
    }

    public function data(object $record): array
    {
        $data = ['name' => $record->name, 'detail' => $record->detail];
        if ('returns' === $this->kind) {
            $data['orderId'] = $record->order_id;
        }

        return $data;
    }

    public function save(?object $record, array $data): void
    {
        if ('products' === $this->kind && null !== $this->order) {
            throw new \LogicException('Use the product catalog to edit products.');
        }
        $args = [$data['name'], $data['detail'] ?? '', $this->kind, $this->order ?? $data['orderId'] ?? null];
        if (null === $record) {
            $args[] = json_encode($data['attachments'] ?? [], JSON_THROW_ON_ERROR);
            $args[] = $this->stockId;
            $this->db->prepare('INSERT INTO records (name, detail, kind, order_id, attachments, stock_id) VALUES (?, ?, ?, ?, ?, ?)')->execute($args);
            return;
        }

        $this->db->prepare('UPDATE records SET name = ?, detail = ?, order_id = ? WHERE kind = ? AND id = ? AND (? IS NULL OR order_id = ?) AND stock_id IS ?')
            ->execute([$args[0], $args[1], $args[3], $args[2], $record->id, $this->order, $this->order, $this->stockId]);
    }

    public function delete(object $record): void
    {
        if ('products' === $this->kind && null !== $this->order) {
            throw new \LogicException('Detach products from the order instead.');
        }
        $this->db->prepare('DELETE FROM records WHERE kind = ? AND id = ? AND (? IS NULL OR order_id = ?) AND stock_id IS ?')->execute([$this->kind, $record->id, $this->order, $this->order, $this->stockId]);
    }
}
