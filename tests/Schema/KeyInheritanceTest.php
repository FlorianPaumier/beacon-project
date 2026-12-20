<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\Application\ComponentLocator;
use Devgeek\BeaconAdmin\Schema\Application\KeyCollisionGuard;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\DuplicateComponentKey;
use Devgeek\BeaconAdmin\Schema\Domain\PlacedComponent;
use Devgeek\BeaconAdmin\Schema\Domain\SchemaDefinition;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Group;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Schema;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Section;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Text;
use Devgeek\BeaconAdmin\Tests\Support\DefinitionTestCase;
use Devgeek\BeaconAdmin\Tests\Support\Keys;
use Devgeek\BeaconAdmin\Tests\Support\StateInput;

final class KeyInheritanceTest extends DefinitionTestCase
{
    /** @throws \Throwable */
    private function tree(): SchemaDefinition
    {
        return Schema::make()
            ->components([
                Section::make('Billing')->key('billing')->schema([
                    Group::make()
                        ->key('wrapper')
                        ->nonInheritableKey()
                        ->schema([
                            StateInput::make('city'),
                            Group::make()->key('inner')->schema([StateInput::make('zip')]),
                        ]),
                ]),
            ])
            ->toDefinition();
    }

    /** @throws \Throwable */
    public function testAKeyThatIsNotInheritedLeavesTheDescendantsKeys(): void
    {
        $locator = new ComponentLocator($this->tree());

        static::assertNotNull($locator->find('billing.wrapper'));
        static::assertNotNull($locator->find('billing.city'));
        static::assertNotNull($locator->find('billing.inner.zip'));
        static::assertNull($locator->find('billing.wrapper.city'));
    }

    /** @throws \Throwable */
    public function testByDefaultAKeyIsInherited(): void
    {
        $definition = Schema::make()
            ->components([
                Group::make()->key('wrapper')->schema([StateInput::make('city')]),
            ])
            ->toDefinition();

        static::assertNotNull(new ComponentLocator($definition)->find('wrapper.city'));
    }

    /** @throws \Throwable */
    public function testAnInheritedCollisionIsStillRefused(): void
    {
        $definition = Keys::unchecked([
            StateInput::make('city'),
            Group::make()
                ->key('wrapper')
                ->nonInheritableKey()
                ->schema([StateInput::make('city')]),
        ]);

        $this->expectException(DuplicateComponentKey::class);
        new KeyCollisionGuard()->assertUnique($definition);
    }

    /** @throws \Throwable */
    public function testFindsByPredicate(): void
    {
        $locator = new ComponentLocator($this->tree());
        $inputs = $locator->findWhere(
            static fn (PlacedComponent $placed): bool => (
                $placed->definition instanceof \Devgeek\BeaconAdmin\Tests\Support\StateField
            )
        );

        static::assertSame(
            ['billing.city', 'billing.inner.zip'],
            array_map(static fn (PlacedComponent $placed): string => $placed->path->value, $inputs)
        );
        $ancestors = [];

        foreach ($inputs as $placed) {
            $ancestors[$placed->path->value] = implode('>', array_map(
                static fn (ComponentDefinition $ancestor): string => $ancestor->key()->value,
                $placed->ancestors
            ));
        }

        static::assertSame(
            ['billing.city' => 'billing>wrapper', 'billing.inner.zip' => 'billing>wrapper>inner'],
            $ancestors
        );
        static::assertSame([], $locator->findWhere(static fn (): bool => false));
    }

    /** @throws \Throwable */
    public function testRenderedIdsAreTheKeysTheLocatorFinds(): void
    {
        $definition = Schema::make()
            ->components([
                Section::make('Billing')->key('billing')->schema([
                    Group::make()
                        ->key('wrapper')
                        ->nonInheritableKey()
                        ->schema([
                            Text::make('City')->key('city'),
                            Group::make()->key('inner')->schema([Text::make('Zip')->key('zip')]),
                        ]),
                ]),
            ])
            ->toDefinition();
        $html = $this->render($definition);
        $locator = new ComponentLocator($definition);

        foreach (['billing.wrapper', 'billing.city', 'billing.inner', 'billing.inner.zip'] as $path) {
            static::assertNotNull($locator->find($path));
            static::assertStringContainsString(\sprintf('id="bk-%s"', $path), $html);
        }

        static::assertStringNotContainsString('bk-billing.wrapper.', $html);
    }
}
