<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Infrastructure;

use Devgeek\BeaconAdmin\Shared\Application\Port\PreferenceStore;

/** @api */
final readonly class SqlitePreferences implements PreferenceStore
{
    /** @throws \PDOException */
    public function __construct(
        private \PDO $db
    ) {
        $db->exec('CREATE TABLE IF NOT EXISTS beacon_preferences (scope TEXT PRIMARY KEY, payload TEXT NOT NULL)');
    }

    /** @throws \PDOException */
    #[\Override]
    public function read(string $key): array
    {
        $query = $this->db->prepare('SELECT payload FROM beacon_preferences WHERE scope=?');
        $query->execute([$key]);
        // @mago-expect analysis:mixed-assignment
        $values = json_decode((string) $query->fetchColumn(), associative: true, depth: 10);

        return is_array($values) ? $values : [];
    }

    /**
     * @throws \JsonException
     * @throws \PDOException
     */
    #[\Override]
    public function write(string $key, array $values): void
    {
        if ([] === $values) {
            $this->db->prepare('DELETE FROM beacon_preferences WHERE scope=?')->execute([$key]);

            return;
        }
        $this->db
            ->prepare(
                'INSERT INTO beacon_preferences(scope,payload) VALUES (?,?) ON CONFLICT(scope) DO UPDATE SET payload=excluded.payload'
            )
            ->execute([$key, json_encode($values, JSON_THROW_ON_ERROR)]);
    }
}
