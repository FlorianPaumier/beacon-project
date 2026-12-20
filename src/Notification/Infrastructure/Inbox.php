<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Notification\Infrastructure;

use Devgeek\BeaconAdmin\Notification\Application\Port\LinkedInbox;
use Devgeek\BeaconAdmin\Notification\Domain\NotificationLink;

/** SQLite adapter. The owner callback must read authenticated server identity. */
// @mago-expect lint:too-many-methods
final readonly class Inbox implements LinkedInbox
{
    /**
     * @param \Closure():string                                $owner
     * @param \Closure(string):void|null                       $publish
     * @param (\Closure(string,string):?NotificationLink)|null $resolve
     *
     * @throws \PDOException
     */
    public function __construct(
        private \PDO $db,
        private \Closure $owner,
        private ?\Closure $publish = null,
        private ?\Closure $resolve = null
    ) {
        $db->exec(
            'CREATE TABLE IF NOT EXISTS beacon_inbox (owner TEXT, event TEXT, body TEXT NOT NULL, seen INTEGER DEFAULT 0, PRIMARY KEY(owner,event))'
        );
    }

    /** @throws \LogicException */
    private function identity(): string
    {
        $owner = ($this->owner)();

        return '' !== $owner ? $owner : throw new \LogicException('An authenticated inbox owner is required.');
    }

    /**
     * @throws \PDOException
     * @throws \LogicException
     */
    public function send(string $event, string $body): void
    {
        $owner = $this->identity();
        $insert = $this->db->prepare(
            'INSERT INTO beacon_inbox(owner,event,body) VALUES(?,?,?) ON CONFLICT(owner,event) DO NOTHING'
        );
        $insert->execute([$owner, $event, $body]);
        if (1 === $insert->rowCount() && null !== $this->publish) {
            try {
                ($this->publish)($owner);
            } catch (\Throwable) {
                // The next poll reads the durable notification.
                return;
            }
        }
    }

    /**
     * @throws \PDOException
     * @throws \LogicException
     */
    #[\Override]
    public function unread(): int
    {
        $query = $this->db->prepare('SELECT COUNT(*) FROM beacon_inbox WHERE owner=? AND seen=0');
        $query->execute([$this->identity()]);

        return (int) $query->fetchColumn();
    }

    /**
     * @return list<array{event:string,body:string,seen:int}>
     *
     * @throws \PDOException
     * @throws \LogicException
     */
    #[\Override]
    public function latest(): array
    {
        return $this->page(1);
    }

    /**
     * @throws \PDOException
     * @throws \LogicException
     */
    #[\Override]
    public function page(int $page): array
    {
        return $this->rows($this->identity(), $page, 25);
    }

    /**
     * @throws \PDOException
     * @throws \LogicException
     */
    #[\Override]
    public function linkedPage(int $page): array
    {
        $owner = $this->identity();
        $rows = $this->rows($owner, $page, 26);
        $items = [];
        foreach (array_slice($rows, offset: 0, length: 25) as $row) {
            $items[] = $row + ['link' => null === $this->resolve ? null : ($this->resolve)($owner, $row['event'])];
        }

        return ['items' => $items, 'more' => $page < 10_000 && count($rows) > 25];
    }

    /**
     * @return list<array{event:string,body:string,seen:int}>
     *
     * @throws \PDOException
     */
    private function rows(string $owner, int $page, int $limit): array
    {
        $offset = (min(10_000, max(1, $page)) - 1) * 25;
        $query = $this->db->prepare(
            'SELECT event,body,seen FROM beacon_inbox WHERE owner=? ORDER BY rowid DESC LIMIT ? OFFSET ?'
        );
        $query->execute([$owner, $limit, $offset]);

        /** @var array<int,array{event:string,body:string,seen:int}> $rows */
        $rows = $query->fetchAll(\PDO::FETCH_ASSOC);

        return array_values($rows);
    }

    /**
     * @throws \PDOException
     * @throws \LogicException
     */
    #[\Override]
    public function read(string $event): void
    {
        $this->db
            ->prepare('UPDATE beacon_inbox SET seen=1 WHERE owner=? AND event=?')
            ->execute([$this->identity(), $event]);
    }

    /**
     * @throws \PDOException
     * @throws \LogicException
     */
    #[\Override]
    public function readAll(): void
    {
        $this->db->prepare('UPDATE beacon_inbox SET seen=1 WHERE owner=? AND seen=0')->execute([$this->identity()]);
    }

    /**
     * @throws \PDOException
     * @throws \LogicException
     */
    #[\Override]
    public function link(string $event): ?NotificationLink
    {
        if (null === $this->resolve) {
            return null;
        }
        $owner = $this->identity();
        $query = $this->db->prepare('SELECT 1 FROM beacon_inbox WHERE owner=? AND event=?');
        $query->execute([$owner, $event]);

        return false === $query->fetchColumn() ? null : ($this->resolve)($owner, $event);
    }
}
