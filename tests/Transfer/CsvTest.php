<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Transfer;

use Devgeek\BeaconAdmin\Shared\Application\Port\Authorizer;
use Devgeek\BeaconAdmin\Shared\Domain\RecordAbility;
use Devgeek\BeaconAdmin\Table\Domain\TableQuery;
use Devgeek\BeaconAdmin\Table\Infrastructure\ArrayTableDataSource;
use Devgeek\BeaconAdmin\Transfer\Infrastructure\CsvExport;
use Devgeek\BeaconAdmin\Transfer\Infrastructure\CsvImport;
use Devgeek\BeaconAdmin\Transfer\Infrastructure\ExportSelection;
use Devgeek\BeaconAdmin\Transfer\Infrastructure\ImportPolicy;
use Devgeek\BeaconAdmin\Transfer\Infrastructure\Transfers;
use PHPUnit\Framework\TestCase;

final class CsvTest extends TestCase
{
    private bool $allowed = true;

    /** @throws \Throwable */
    private function runs(\PDO $db): Transfers
    {
        $access = self::createStub(Authorizer::class);
        $access->method('can')->willReturnCallback(fn (): bool => $this->allowed);

        return new Transfers($db, $access, static fn (): string => 'alice');
    }

    /** @throws \Throwable */
    public function testPreviewRetryAndAllowList(): void
    {
        $runs = $this->runs(new \PDO('sqlite::memory:'));
        $id = $runs->start('products', RecordAbility::Import);
        /** @var \ArrayObject<int,array<string,string>> $saved */
        $saved = new \ArrayObject();
        $policy = new ImportPolicy(
            ['name'],
            static function (): void {},
            /** @param array<string,string> $row */
            static fn (array $row): bool => 'existing' === ($row['name'] ?? null),
            /** @param array<string,string> $row */
            static function (array $row) use ($saved): void {
                $saved[] = $row;
            }
        );
        $csv = new CsvImport("Label\n\"A,B\"\nexisting");
        $mapping = ['Label' => 'name'];
        static::assertSame([2 => 'Duplicate record.'], $policy->preview($csv, $mapping));
        static::assertCount(0, $saved);
        $policy->execute($runs, $id, $csv, $mapping);
        static::assertSame([2 => 'Duplicate record.'], $runs->errors($id));
        $policy->execute($runs, $id, new CsvImport("Label\nignored\nfixed\nextra"), $mapping, retry: true);
        static::assertSame([['name' => 'A,B'], ['name' => 'fixed']], $saved->getArrayCopy());
        static::assertSame([], $runs->errors($id));
        static::assertSame(2, $runs->history('products', RecordAbility::Import)[0]['processed'] ?? null);
        $this->expectException(\InvalidArgumentException::class);
        $policy->execute($runs, $id, $csv, ['Label' => 'role']);
    }

    /** @throws \Throwable */
    public function testPreviewRejectsMalformedQuotingAndAcceptsMultilineFields(): void
    {
        $multiline = new CsvImport("\xEF\xBB\xBFLabel,Note\r\n\"A,B\",\"Line 1\r\nLine \"\"2\"\"\"\r\n");
        static::assertSame([1 => ['Label' => 'A,B', 'Note' => "Line 1\r\nLine \"2\""]], $multiline->rows);

        foreach ([
            "\"Label\n" => 'the header',
            "Label\n\"open\ncontinued" => 'row 1',
            "Label\nvalid\n\"closed\"extra" => 'row 2',
        ] as $csv => $location) {
            try {
                new CsvImport($csv);
                static::fail('Malformed quoting should prevent preview.');
            } catch (\InvalidArgumentException $exception) {
                static::assertStringContainsString('Invalid CSV quoting at '.$location.'.', $exception->getMessage());
            }
        }
    }

    /** @throws \Throwable */
    public function testEmptySelectionWritesHeadersWithoutResolvingSource(): void
    {
        $runs = $this->runs(new \PDO('sqlite::memory:'));
        $id = $runs->start('products', RecordAbility::Export);
        $query = new TableQuery(1, 10, ['name'], [], [], null, false);
        $runs->export(
            $id,
            /** @throws \RuntimeException */
            static fn (): never => throw new \RuntimeException('An empty selection must not resolve the source.'),
            new ExportSelection(['name'], ['name'], $query, []),
            new CsvExport()
        );
        static::assertSame("name\n", $runs->download($id));

        $this->expectException(\InvalidArgumentException::class);
        new ExportSelection(['name'], ['name', 'name'], $query);
    }

    /** @throws \Throwable */
    public function testScopedSpreadsheetAndExpiry(): void
    {
        $db = new \PDO('sqlite::memory:');
        $runs = $this->runs($db);
        $id = $runs->start('products', RecordAbility::Export);
        $query = new TableQuery(1, 10, ['name'], ['one'], [], null, false);
        $selection = new ExportSelection(['name'], ['name'], $query, ['1', '2']);
        $runs->export(
            $id,
            /** @throws \InvalidArgumentException */
            static fn (): ArrayTableDataSource => new ArrayTableDataSource([
                ['name' => 'one'],
                ['name' => '=one', 'internal' => 'x'],
                ['name' => 'two'],
            ]),
            $selection,
            new CsvExport()
        );
        static::assertSame("name\n'=one\n", $runs->download($id));
        $this->allowed = false;
        try {
            $runs->download($id);
            static::fail();
        } catch (\DomainException $error) {
            static::assertSame('Transfer denied.', $error->getMessage());
        }
        $this->allowed = true;
        $db->exec('UPDATE beacon_expiry SET expires=0');
        $this->expectException(\LogicException::class);
        $runs->download($id);
    }
}
