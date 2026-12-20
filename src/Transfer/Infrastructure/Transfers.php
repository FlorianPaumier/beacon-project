<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Transfer\Infrastructure;

use Devgeek\BeaconAdmin\Shared\Application\Port\Authorizer;
use Devgeek\BeaconAdmin\Shared\Domain\RecordAbility;
use Devgeek\BeaconAdmin\Table\Application\Port\TableDataSource;
use Devgeek\BeaconAdmin\Table\Domain\TablePage;
use Devgeek\BeaconAdmin\Table\Domain\TableQuery;

/** SQLite runs. Use the same connection for transactional row writes. */
// @mago-expect lint:cyclomatic-complexity,kan-defect
final readonly class Transfers
{
    /**
     * @param \Closure():string          $owner
     * @param \Closure(string):void|null $dispatch enqueue a run ID after storage
     *
     * @throws \PDOException
     */
    public function __construct(
        private \PDO $db,
        private Authorizer $access,
        private \Closure $owner,
        private ?\Closure $dispatch = null
    ) {
        $db->exec(
            'CREATE TABLE IF NOT EXISTS beacon_runs (id TEXT PRIMARY KEY, owner TEXT, scope TEXT, kind TEXT, status TEXT, payload TEXT)'
        );
        $db->exec('CREATE TABLE IF NOT EXISTS beacon_expiry (run TEXT PRIMARY KEY, expires INTEGER NOT NULL)');
        $db->exec(
            'CREATE TABLE IF NOT EXISTS beacon_rows (run TEXT, position INTEGER, error TEXT, PRIMARY KEY(run,position))'
        );
    }

    /**
     * @throws \DomainException
     * @throws \PDOException
     * @throws \Random\RandomException
     */
    public function start(string $scope, RecordAbility $kind): string
    {
        if (
            !in_array($kind, [RecordAbility::Import, RecordAbility::Export], strict: true)
            || !$this->access->can($kind, $scope)
        ) {
            throw new \DomainException('Transfer denied.');
        }
        $id = bin2hex(random_bytes(16));
        $this->db
            ->prepare("INSERT INTO beacon_runs VALUES(?,?,?,?,'pending',NULL)")
            ->execute([$id, $this->identity(), $scope, $kind->value]);

        if (null !== $this->dispatch) {
            ($this->dispatch)($id);
        }

        return $id;
    }

    /**
     * @throws \DomainException
     */
    private function identity(): string
    {
        $owner = ($this->owner)();

        return '' !== $owner ? $owner : throw new \DomainException('Authentication required.');
    }

    /**
     * @return array{kind:string,scope:string,status:string}
     *
     * @throws \DomainException
     * @throws \PDOException
     */
    public function status(string $id): array
    {
        $query = $this->db->prepare('SELECT kind,scope,status FROM beacon_runs WHERE id=? AND owner=?');
        $query->execute([$id, $this->identity()]);
        /** @var array{kind:string,scope:string,status:string}|false $run */
        $run = $query->fetch(\PDO::FETCH_ASSOC);
        if (!$run || !$this->access->can(RecordAbility::from($run['kind']), $run['scope'])) {
            throw new \DomainException('Transfer denied.');
        }

        return $run;
    }

    /**
     * @param array<int,array<string,string>>     $rows    stable one-based row numbers
     * @param array<string,string>                $mapping source header to accepted field
     * @param \Closure(array<string,string>):void $write   throw InvalidArgumentException on validation failure
     *
     * @return array<int,string>
     *
     * @throws \InvalidArgumentException
     * @throws \PDOException
     * @throws \Throwable
     */
    // @mago-expect lint:no-boolean-flag-parameter,excessive-parameter-list
    public function import(
        string $id,
        array $rows,
        array $mapping,
        \Closure $write,
        bool $last = true,
        bool $retry = false
    ): array {
        $run = $this->status($id);
        if ('import' !== $run['kind'] || count($rows) > 100 || [] === $mapping) {
            throw new \InvalidArgumentException('Invalid batch.');
        }
        $errors = [];
        $claim = $this->db->prepare('INSERT INTO beacon_rows VALUES(?,?,NULL) ON CONFLICT(run,position) DO NOTHING');
        $previous = $this->db->prepare('SELECT error FROM beacon_rows WHERE run=? AND position=?');
        foreach ($rows as $position => $row) {
            if ($position < 1) {
                throw new \InvalidArgumentException('Invalid row number.');
            }
            $this->db->beginTransaction();
            try {
                if ($retry) {
                    $failed = $this->db->prepare(
                        'DELETE FROM beacon_rows WHERE run=? AND position=? AND error IS NOT NULL'
                    );
                    $failed->execute([$id, $position]);
                    if (0 === $failed->rowCount()) {
                        $this->db->commit();
                        continue;
                    }
                }
                $claim->execute([$id, $position]);
                if (1 === $claim->rowCount()) {
                    if ('complete' === $run['status'] && !$retry) {
                        throw new \LogicException('Closed run.');
                    }
                    $data = [];
                    foreach ($mapping as $header => $field) {
                        $data[$field] = $row[$header] ?? throw new \InvalidArgumentException('Missing '.$header);
                    }
                    $write($data);
                }
                if (0 === $claim->rowCount()) {
                    $previous->execute([$id, $position]);
                    /** @var string|null $error */
                    $error = $previous->fetchColumn();
                    $previous->closeCursor();
                    if (is_string($error)) {
                        $errors[$position] = $error;
                    }
                }
                $this->db->commit();
            } catch (\InvalidArgumentException $exception) {
                $this->db->rollBack();
                $errors[$position] = $exception->getMessage();
                $this->db
                    ->prepare(
                        'INSERT INTO beacon_rows VALUES(?,?,?) ON CONFLICT(run,position) DO UPDATE SET error=excluded.error WHERE error IS NOT NULL'
                    )
                    ->execute([$id, $position, $errors[$position]]);
            } catch (\Throwable $exception) {
                $this->db->rollBack();
                throw $exception;
            }
        }
        if ($last) {
            $this->db->prepare("UPDATE beacon_runs SET status='complete' WHERE id=?")->execute([$id]);
        }

        return $errors;
    }

    private static function cell(bool|float|int|string|null $value): string
    {
        $text = (string) $value;

        return preg_match('/^(?:[\t\r\n]|[\x00-\x20]*[=+@-])/', $text) ? "'".$text : $text;
    }

    /**
     * @param \Closure(string):void|null       $notify
     * @param \Closure(string):TableDataSource $source resolves the current scoped projection
     *
     * @throws \InvalidArgumentException
     * @throws \LengthException
     * @throws \LogicException
     * @throws \PDOException
     * @throws \JsonException
     */
    public function export(
        string $id,
        \Closure $source,
        ?ExportSelection $selection = null,
        ?Spreadsheet $sheet = null,
        ?\Closure $notify = null
    ): void {
        $run = $this->status($id);
        if ('export' !== $run['kind'] || 'pending' !== $run['status']) {
            throw new \LogicException('Expected a pending export.');
        }
        if (null !== $sheet && null === $selection) {
            throw new \InvalidArgumentException('Select spreadsheet columns.');
        }
        $table = true === $selection?->isEmpty() ? null : $source($run['scope']);
        $sheet?->append(array_map(self::cell(...), $selection->columns ?? []));
        $payload = '';
        for ($page = 1; $page <= 100; ++$page) {
            $batch = $table?->fetch($selection?->page($page) ?? new TableQuery($page, 100, [], [], [], null, false))
                ?? new TablePage([]);
            foreach ($batch->rows as $key => $row) {
                if (null !== $selection) {
                    $row = $selection->project((string) $key, $row);
                    if (null === $row) {
                        continue;
                    }
                }
                if (null !== $sheet) {
                    $sheet->append(array_map(self::cell(...), array_values($row)));
                    continue;
                }
                $payload .= json_encode($row, JSON_THROW_ON_ERROR)."\n";
                if (strlen($payload) > 10_000_000) {
                    throw new \LengthException('Export exceeds 10 MB.');
                }
            }
            if (!$batch->hasMore) {
                $payload = $sheet?->finish() ?? $payload;
                if (strlen($payload) > 10_000_000) {
                    throw new \LengthException('Export exceeds 10 MB.');
                }
                $this->db->prepare('INSERT OR IGNORE INTO beacon_expiry VALUES(?,?)')->execute([$id, time() + 3600]);
                $save = $this->db->prepare(
                    "UPDATE beacon_runs SET status='complete',payload=? WHERE id=? AND status='pending'"
                );
                $save->execute([$payload, $id]);
                if (1 === $save->rowCount() && null !== $notify) {
                    $notify($id);
                }

                return;
            }
        }
        throw new \LengthException('Export exceeds 10,000 rows.');
    }

    /**
     * @throws \LogicException
     * @throws \PDOException
     */
    public function download(string $id): string
    {
        $run = $this->status($id);
        if ('export' !== $run['kind'] || 'complete' !== $run['status']) {
            throw new \LogicException('Export unavailable.');
        }
        $query = $this->db->prepare(
            'SELECT payload FROM beacon_runs JOIN beacon_expiry ON id=run WHERE id=? AND owner=? AND expires>?'
        );
        $query->execute([$id, $this->identity(), time()]);

        // @mago-expect analysis:mixed-assignment
        $payload = $query->fetchColumn();

        return is_string($payload) ? $payload : throw new \LogicException('Missing private export.');
    }

    /**
     * @return list<array{id:string,status:string,processed:int,failed:int}>
     *
     * @throws \DomainException
     * @throws \PDOException
     */
    public function history(string $scope, RecordAbility $kind): array
    {
        if (!$this->access->can($kind, $scope)) {
            throw new \DomainException('Transfer denied.');
        }
        $query = $this->db->prepare(
            'SELECT id,status,count(position) AS processed,count(error) AS failed FROM beacon_runs LEFT JOIN beacon_rows ON run=id WHERE scope=? AND kind=? AND owner=? GROUP BY beacon_runs.rowid ORDER BY beacon_runs.rowid DESC LIMIT 25'
        );
        $query->execute([$scope, $kind->value, $this->identity()]);
        /** @var list<array{id:string,status:string,processed:int,failed:int}> $rows */
        // @mago-expect lint:inline-variable-return
        $rows = $query->fetchAll(\PDO::FETCH_ASSOC);

        return $rows;
    }

    /**
     * @return array<int,string>
     *
     * @throws \DomainException
     * @throws \PDOException
     */
    public function errors(string $id, int $after = 0): array
    {
        $this->status($id);
        $query = $this->db->prepare(
            'SELECT position,error FROM beacon_rows WHERE run=? AND position>? AND error IS NOT NULL ORDER BY position LIMIT 100'
        );
        $query->execute([$id, $after]);
        /** @var array<int,string> $errors */
        // @mago-expect lint:inline-variable-return
        $errors = $query->fetchAll(\PDO::FETCH_KEY_PAIR);

        return $errors;
    }
}
