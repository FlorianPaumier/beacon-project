<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\Application\CollectStateDeclarations;
use Devgeek\BeaconAdmin\Schema\Application\DehydrateState;
use Devgeek\BeaconAdmin\Schema\Application\HydrateState;
use Devgeek\BeaconAdmin\Schema\Application\StateStore;
use Devgeek\BeaconAdmin\Schema\Domain\ChildSlots;
use Devgeek\BeaconAdmin\Schema\Domain\GroupDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\SchemaDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\StateDeclaration;
use Devgeek\BeaconAdmin\Schema\Domain\StatePath;
use Devgeek\BeaconAdmin\Schema\Domain\StatePolicy;
use Devgeek\BeaconAdmin\Schema\Domain\StateReader;
use Devgeek\BeaconAdmin\Schema\Domain\StateTree;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Tests\Support\StateField;
use PHPUnit\Framework\TestCase;

final class StateHydrationTest extends TestCase
{
    /**
     * @param list<StateField> $fields
     *
     * @return list<StateDeclaration>
     *
     * @throws \InvalidArgumentException
     */
    private function declarations(array $fields, ?string $groupPath = null): array
    {
        $group = new GroupDefinition(
            new ComponentKey('g'),
            null === $groupPath ? null : StatePath::parse($groupPath),
            new ChildSlots(default: $fields)
        );

        return new CollectStateDeclarations()(new SchemaDefinition([$group]));
    }

    /** @throws \Throwable */
    public function testOnlyFieldsWithAStatePathAreCollectedUnderTheirGroup(): void
    {
        $declarations = $this->declarations([
            new StateField('city', 'city'),
            new StateField('zip', '../zip'),
        ], groupPath: 'address');

        static::assertSame(
            ['address.city', 'zip'],
            array_map(static fn (StateDeclaration $declaration): string => $declaration->path->value, $declarations)
        );
        static::assertSame('g.city', ($declarations[0] ?? null)?->component->value);
    }

    /** @throws \Throwable */
    public function testHydrateUsesTheSourceThenTheDefaultThenNull(): void
    {
        $declarations = $this->declarations([
            new StateField('a', 'a', default: 'default-a'),
            new StateField('b', 'b', default: 'default-b'),
            new StateField('c', 'c'),
        ]);

        $tree = new HydrateState()($declarations, new StateTree(['a' => 'from-source', 'unknown' => 'dropped']));

        static::assertSame(['a' => 'from-source', 'b' => 'default-b', 'c' => null], $tree->toArray());
    }

    /** @throws \Throwable */
    public function testSourceNullIsKeptRatherThanReplacedByTheDefault(): void
    {
        $tree = new HydrateState()($this->declarations([new StateField('a', 'a', default: 'x')]), new StateTree([
            'a' => null,
        ]));

        static::assertNull($tree->get(StatePath::absolute('a'), 'missing'));
    }

    /** @throws \Throwable */
    public function testHooksRunChildrenFirstAndCanWrite(): void
    {
        $order = [];
        $parent = new StateField('p', 'p', default: 1, afterHydrated: /** @throws \Throwable */ static function (
            mixed $_state,
            StateStore $set
        ) use (&$order): void {
            $order[] = 'p';
            $set->set('../q', ($set->integer('/c') ?? 0) + 10);
        });
        $child = new StateField('c', 'c', default: 5, afterHydrated: static function () use (&$order): void {
            $order[] = 'c';
        });
        $other = new StateField('q', 'q');

        $tree = new HydrateState()($this->declarations([$parent, $child, $other]));

        static::assertSame(['c', 'p'], $order);
        static::assertSame(15, $tree->get(StatePath::absolute('q')));
    }

    /** @throws \Throwable */
    public function testDehydrateDropsExcludedPaths(): void
    {
        $declarations = $this->declarations([
            new StateField('keep', 'keep'),
            new StateField('skip', 'skip', policy: new StatePolicy(dehydrated: false)),
            new StateField('off', 'off', policy: new StatePolicy(disabled: true)),
            new StateField(
                'shipping',
                'shipping',
                policy: new StatePolicy(
                    dehydrated: /** @throws \Throwable */ static fn (
                        StateReader $state
                    ): bool => true === $state->boolean('/ships')
                )
            ),
        ]);
        $state = new StateTree(['keep' => 1, 'skip' => 2, 'off' => 3, 'shipping' => 4, 'ships' => false]);

        $result = new DehydrateState()($declarations, $state, static fn (): bool => false);

        static::assertSame(['keep' => 1], $result->toArray());

        $shipped = new DehydrateState()(
            $declarations,
            $state->with(StatePath::absolute('ships'), true),
            static fn (): bool => false
        );
        static::assertSame(['keep' => 1, 'shipping' => 4], $shipped->toArray());
    }

    /** @throws \Throwable */
    public function testHiddenComponentsAreDroppedUnlessKept(): void
    {
        $declarations = $this->declarations([
            new StateField('a', 'a'),
            new StateField('b', 'b', policy: new StatePolicy(dehydratedWhenHidden: true)),
        ]);

        $result = new DehydrateState()($declarations, new StateTree(['a' => 1, 'b' => 2]), static fn (): bool => true);

        static::assertSame(['b' => 2], $result->toArray());
    }

    /** @throws \Throwable */
    public function testADisabledHiddenFieldIsNotDehydratedEvenWhenKeptWhenHidden(): void
    {
        $declarations = $this->declarations([
            new StateField('a', 'a', policy: new StatePolicy(disabled: true, dehydratedWhenHidden: true)),
            new StateField('b', 'b', policy: new StatePolicy(dehydratedWhenHidden: true)),
        ]);
        $state = new StateTree(['a' => 1, 'b' => 2]);

        static::assertSame(
            ['b' => 2],
            new DehydrateState()($declarations, $state, static fn (): bool => true)->toArray()
        );
        static::assertSame(
            ['b' => 2],
            new DehydrateState()(
                $declarations,
                $state,
                static fn (): bool => true,
                static fn (StateDeclaration $declaration): bool => 'a' === $declaration->path->value
            )->toArray()
        );
    }

    /** @throws \Throwable */
    public function testASharedPathStaysWhileOneComponentIsKept(): void
    {
        $declarations = $this->declarations([
            new StateField('one', 'x', policy: new StatePolicy(dehydrated: false)),
            new StateField('two', 'x'),
        ]);

        $result = new DehydrateState()($declarations, new StateTree(['x' => 'v']), static fn (): bool => false);

        static::assertSame(['x' => 'v'], $result->toArray());
    }

    /** @throws \Throwable */
    public function testTransformsApplyOnceToKeptValues(): void
    {
        $declarations = $this->declarations([
            new StateField('name', 'name', dehydrateUsing: static fn (mixed $value): string => strtoupper(
                (string) $value
            )),
            new StateField('name-again', 'name', dehydrateUsing: static fn (): string => 'never'),
        ]);

        $result = new DehydrateState()($declarations, new StateTree(['name' => 'ada']), static fn (): bool => false);

        static::assertSame(['name' => 'ADA'], $result->toArray());
    }
}
