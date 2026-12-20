<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\Application\ComponentLocator;
use Devgeek\BeaconAdmin\Schema\Application\KeyCollisionGuard;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentPath;
use Devgeek\BeaconAdmin\Schema\Domain\DuplicateComponentKey;
use Devgeek\BeaconAdmin\Schema\Domain\SchemaDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\StatePath;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Grid;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Group;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Schema;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Section;
use Devgeek\BeaconAdmin\Tests\Support\Keys;
use PHPUnit\Framework\TestCase;

final class LocatorTest extends TestCase
{
    /** @throws \Throwable */
    private function tree(): SchemaDefinition
    {
        return Schema::make()
            ->statePath('data')
            ->components([
                Section::make('Billing')
                    ->key('billing')
                    ->schema([
                        Group::make()
                            ->key('address')
                            ->statePath('address')
                            ->schema([
                                Grid::make(2)->key('city-row'),
                            ]),
                        Group::make()->key('absolute')->statePath('/other'),
                    ])
                    ->footer([Grid::make()->key('foot')]),
                Section::make('Shipping')->key('shipping'),
            ])
            ->toDefinition();
    }

    /** @throws \Throwable */
    public function testFindsByAbsoluteKey(): void
    {
        $locator = new ComponentLocator($this->tree());

        static::assertSame('billing', $locator->find('billing')?->key()->value);
        static::assertSame('city-row', $locator->find('billing.address.city-row')?->key()->value);
        static::assertSame('foot', $locator->find(ComponentPath::fromString('billing.foot'))?->key()->value);
        static::assertNull($locator->find('city-row'));
        static::assertNull($locator->find('billing.nothing'));
    }

    /** @throws \Throwable */
    public function testFindsByStatePathResolvedAgainstContainers(): void
    {
        $locator = new ComponentLocator($this->tree());

        $found = $locator->findByStatePath('/data.address');
        static::assertSame(['address'], Keys::of($found));
        static::assertSame(['absolute'], Keys::of($locator->findByStatePath(StatePath::absolute('other'))));
        static::assertSame([], $locator->findByStatePath('/data'));
    }

    /** @throws \Throwable */
    public function testARelativeStatePathCannotBeLocated(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ComponentLocator($this->tree())->findByStatePath('address');
    }

    /** @throws \Throwable */
    public function testAGuardAcceptsUniqueKeysAcrossParents(): void
    {
        $schema = Schema::make()
            ->components([
                Section::make()->key('one')->schema([Grid::make()->key('same')]),
                Section::make()->key('two')->schema([Grid::make()->key('same')]),
            ])
            ->toDefinition();

        new KeyCollisionGuard()->assertUnique($schema);

        static::assertNotNull(new ComponentLocator($schema)->find('two.same'));
    }

    /** @throws \Throwable */
    public function testGuardThrowsOnSiblingsWithTheSameKey(): void
    {
        $schema = Keys::unchecked([
            Section::make('A')->key('same'),
            Section::make('B')->key('same'),
        ]);

        $this->expectException(DuplicateComponentKey::class);

        new KeyCollisionGuard()->assertUnique($schema);
    }

    /** @throws \Throwable */
    public function testGuardThrowsOnAKeyRepeatedAcrossSlots(): void
    {
        $schema = Keys::unchecked([
            Section::make()
                ->key('s')
                ->schema([Grid::make()->key('x')])
                ->footer([Grid::make()->key('x')]),
        ]);

        $this->expectException(DuplicateComponentKey::class);

        new KeyCollisionGuard()->assertUnique($schema);
    }

    /** @throws \Throwable */
    public function testLocatorRefusesACollidingTree(): void
    {
        $schema = Keys::unchecked([
            Grid::make()->key('x'),
            Grid::make()->key('x'),
        ]);

        $this->expectException(DuplicateComponentKey::class);

        new ComponentLocator($schema);
    }

    /** @throws \Throwable */
    public function testFallbackKeysDoNotCollideAndDoNotDependOnHeadings(): void
    {
        $schema = Schema::make()
            ->components([Section::make('Same'), Section::make('Same')])
            ->toDefinition();

        new KeyCollisionGuard()->assertUnique($schema);

        static::assertNotNull(new ComponentLocator($schema)->find('section-1'));
    }
}
