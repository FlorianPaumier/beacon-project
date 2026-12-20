<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\Domain\ClientComparison;
use Devgeek\BeaconAdmin\Schema\Domain\Disableable;
use Devgeek\BeaconAdmin\Schema\Domain\Disablement;
use Devgeek\BeaconAdmin\Schema\Domain\Operation;
use Devgeek\BeaconAdmin\Schema\UI\Builder\DefinesComponent;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Fieldset;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Flex;
use Devgeek\BeaconAdmin\Schema\UI\Builder\FusedGroup;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Grid;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Group;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Section;
use PHPUnit\Framework\TestCase;

final class VisibilityBuilderTest extends TestCase
{
    /** @throws \Throwable */
    public function testConditionsCompileIntoTheVisibility(): void
    {
        $visibility = Group::make()
            ->hiddenOn(Operation::view())
            ->visibleOn(Operation::create(), Operation::edit())
            ->whenTruthy('a', 'b')
            ->whenFalsy('c')
            ->hiddenWhenAllChildComponentsHidden()
            ->visibleInBrowserWhen('type', in: ['x', 'y'])
            ->toDefinition()
            ->visibility();

        static::assertSame(
            ['view'],
            array_map(static fn (Operation $operation): string => $operation->value, $visibility->hiddenOn)
        );
        static::assertSame(
            ['create', 'edit'],
            array_map(static fn (Operation $operation): string => $operation->value, $visibility->visibleOn)
        );
        static::assertSame(['a', 'b'], $visibility->whenTruthy);
        static::assertSame(['c'], $visibility->whenFalsy);
        static::assertTrue($visibility->hiddenWhenAllChildrenHidden);
        static::assertSame(ClientComparison::In, $visibility->browser?->comparison);
    }

    /** @throws \Throwable */
    public function testNothingIsDeclaredByDefault(): void
    {
        $visibility = Group::make()->toDefinition()->visibility();

        static::assertSame([], $visibility->hiddenOn);
        static::assertSame([], $visibility->visibleOn);
        static::assertFalse($visibility->hiddenWhenAllChildrenHidden);
        static::assertNull($visibility->browser);
    }

    /**
     * @return iterable<string, array{string, string|null, list<string>|null}>
     */
    public static function ambiguousRules(): iterable
    {
        yield 'none' => ['type', null, null];
        yield 'equals and in' => ['type', 'a', ['b']];
    }

    /**
     * @param list<string>|null $in
     *
     * @throws \InvalidArgumentException
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('ambiguousRules')]
    public function testABrowserRuleTakesExactlyOneComparison(string $path, ?string $equals, ?array $in): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('exactly one of equals or in');

        Group::make()->visibleInBrowserWhen($path, $equals, $in);
    }

    /** @throws \Throwable */
    public function testFalseAndZeroAreRealEqualsValues(): void
    {
        static::assertSame(
            [false],
            Group::make()
                ->visibleInBrowserWhen('on', equals: false)
                ->toDefinition()
                ->visibility()
                ->browser
                ?->values
        );
        static::assertSame(
            [0],
            Group::make()
                ->visibleInBrowserWhen('n', equals: 0)
                ->toDefinition()
                ->visibility()
                ->browser
                ?->values
        );
    }

    /** @throws \Throwable */
    private function disablement(DefinesComponent $builder): Disablement
    {
        $definition = $builder->toDefinition();
        static::assertInstanceOf(Disableable::class, $definition);

        return $definition->disablement();
    }

    /** @throws \Throwable */
    public function testLayoutsCanBeDisabled(): void
    {
        foreach ([
            Group::make()->disabled()->disabledOn(Operation::edit()),
            Section::make('S')->disabled()->disabledOn(Operation::edit()),
            Grid::make()->disabled()->disabledOn(Operation::edit()),
            Flex::make()->disabled()->disabledOn(Operation::edit()),
            Fieldset::make('F')->disabled()->disabledOn(Operation::edit()),
            FusedGroup::make()->disabled()->disabledOn(Operation::edit()),
        ] as $builder) {
            $disablement = $this->disablement($builder);

            static::assertTrue($disablement->disabled);
            static::assertSame('edit', $disablement->disabledOn[0]->value ?? null);
        }
    }

    /** @throws \Throwable */
    public function testDisabledAcceptsAClosureAndIsOffByDefault(): void
    {
        $closure = static fn (): bool => true;

        static::assertSame($closure, $this->disablement(Group::make()->disabled($closure))->disabled);
        static::assertFalse($this->disablement(Group::make())->disabled);
        static::assertFalse(Group::make()->isDisabled());
    }
}
