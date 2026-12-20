<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Transfer;

use Devgeek\BeaconAdmin\Notification\Infrastructure\Inbox;
use Devgeek\BeaconAdmin\Shared\Application\Port\Authorizer;
use Devgeek\BeaconAdmin\Shared\Domain\RecordAbility;
use Devgeek\BeaconAdmin\Table\Infrastructure\ArrayTableDataSource;
use Devgeek\BeaconAdmin\Transfer\Infrastructure\Transfers;
use PHPUnit\Framework\TestCase;

final class ExtensionsTest extends TestCase
{
    use \Devgeek\BeaconAdmin\Testing\UI\AssertsAdmin;

    private bool $retry = false;
    private string $owner = 'alice';

    /**
     * @throws \LogicException
     * @throws \PDOException
     * @throws \PHPUnit\Framework\ExpectationFailedException
     */
    public function testInbox(): void
    {
        $published = new \SplQueue();
        $inbox = new Inbox(
            new \PDO('sqlite::memory:'),
            fn (): string => $this->owner,
            /** @throws \LogicException */
            static function (string $owner) use ($published): never {
                $published->enqueue($owner);
                throw new \LogicException('Publisher unavailable.');
            }
        );
        $inbox->send('event', 'Saved');
        $inbox->send('event', 'Duplicate');
        static::assertSame(['alice'], iterator_to_array($published, preserve_keys: false));
        static::assertSame('Saved', $inbox->latest()[0]['body'] ?? null);
        $this->assertAdminUnread($inbox, 1);
        $this->owner = 'bob';
        $inbox->readAll();
        static::assertNull($inbox->link('event'));
        static::assertSame([], $inbox->latest());
        $this->owner = 'alice';
        $this->assertAdminUnread($inbox, 1);
        $inbox->read('event');
        static::assertSame(0, $inbox->unread());
    }

    /**
     * @throws \DomainException
     * @throws \InvalidArgumentException
     * @throws \JsonException
     * @throws \LengthException
     * @throws \LogicException
     * @throws \PDOException
     * @throws \PHPUnit\Event\NoPreviousThrowableException
     * @throws \PHPUnit\Framework\Exception
     * @throws \PHPUnit\Framework\ExpectationFailedException
     * @throws \PHPUnit\Framework\GeneratorNotSupportedException
     * @throws \PHPUnit\Framework\InvalidArgumentException
     * @throws \PHPUnit\Framework\MockObject\Exception
     * @throws \Random\RandomException
     * @throws \Throwable
     */
    public function testRetryAndPrivateDownload(): void
    {
        $access = self::createStub(Authorizer::class);
        $access->method('can')->willReturn(true);
        $runs = new Transfers(new \PDO('sqlite::memory:'), $access, fn (): string => $this->owner);
        $id = $runs->start('catalog', RecordAbility::Import);
        $rows = [1 => ['Name' => 'Abra'], 2 => [], 3 => ['Name' => 'Kadabra']];
        $written = [];
        $write = /** @param array<string,string> $data
         * @throws \RuntimeException
         */ function (array $data) use (&$written): void {
            if (!$this->retry && 'Kadabra' === ($data['name'] ?? null)) {
                throw new \RuntimeException('Interrupted');
            }
            $written[] = $data;
        };
        try {
            $runs->import($id, $rows, ['Name' => 'name'], $write);
            static::fail();
        } catch (\RuntimeException $exception) {
            static::assertSame('Interrupted', $exception->getMessage());
        }
        $this->retry = true;
        $this->assertImportError($runs->import($id, $rows, ['Name' => 'name'], $write), 2, 'Missing Name');
        static::assertCount(2, $written);
        $export = $runs->start('catalog', RecordAbility::Export);
        $runs->export(
            $export,
            /** @throws \InvalidArgumentException */
            static fn (): ArrayTableDataSource => new ArrayTableDataSource([[
                'name' => 'Abra',
            ]])
        );
        static::assertSame('{"name":"Abra"}'."\n", $runs->download($export));
        $this->owner = 'bob';
        $this->expectException(\DomainException::class);
        $runs->download($export);
    }
}
