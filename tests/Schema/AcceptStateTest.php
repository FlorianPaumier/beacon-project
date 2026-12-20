<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\Application\AcceptState;
use Devgeek\BeaconAdmin\Schema\Application\BuildSchema;
use Devgeek\BeaconAdmin\Schema\Application\ResolveVisibility;
use Devgeek\BeaconAdmin\Schema\Domain\Operation;
use Devgeek\BeaconAdmin\Schema\Domain\SchemaDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\StateDeclaration;
use Devgeek\BeaconAdmin\Schema\Domain\StatePath;
use Devgeek\BeaconAdmin\Schema\Domain\StateReader;
use Devgeek\BeaconAdmin\Schema\Domain\StateTree;
use Devgeek\BeaconAdmin\Schema\Domain\UnknownStatePath;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Group;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Schema;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Section;
use Devgeek\BeaconAdmin\Shared\Application\Port\ValueEvaluator;
use Devgeek\BeaconAdmin\Tests\Support\DefinitionTestCase;
use Devgeek\BeaconAdmin\Tests\Support\StateInput;
use PHPUnit\Framework\Attributes\DataProvider;

// @mago-expect lint:too-many-methods
final class AcceptStateTest extends DefinitionTestCase
{
    /** @throws \Throwable */
    private function accept(?Operation $operation = null): AcceptState
    {
        $evaluator = static::getContainer()->get('test.evaluator');
        static::assertInstanceOf(ValueEvaluator::class, $evaluator);

        return new AcceptState(new ResolveVisibility($evaluator), $operation);
    }

    /**
     * @param list<\Devgeek\BeaconAdmin\Schema\UI\Builder\DefinesComponent> $components
     *
     * @return list<StateDeclaration>
     *
     * @throws \Throwable
     */
    private function declare(array $components): array
    {
        $definition = Schema::make()->statePath('data')->components($components)->toDefinition();

        return new BuildSchema()(static fn (): SchemaDefinition => $definition)->declarations;
    }

    /**
     * @return list<StateDeclaration>
     *
     * @throws \Throwable
     */
    private function declarations(): array
    {
        $definition = Schema::make()
            ->statePath('data')
            ->components([
                StateInput::make('name'),
                StateInput::make('tags'),
                StateInput::make('frozen')->disabled(),
                StateInput::make('locked')->disabled(
                    static fn (StateReader $state): bool => $state->filled('/data.lock')
                ),
                StateInput::make('lock'),
            ])
            ->toDefinition();

        return new BuildSchema()(static fn (): SchemaDefinition => $definition)->declarations;
    }

    /**
     * @return array<array-key, mixed>
     *
     * @throws \Throwable
     */
    private function data(StateTree $state): array
    {
        // @mago-expect analysis:mixed-assignment
        $data = $state->get(StatePath::absolute('data'));
        static::assertIsArray($data);

        return $data;
    }

    /** @throws \Throwable */
    private function field(StateTree $state, string $name): mixed
    {
        $data = $this->data($state);
        static::assertArrayHasKey($name, $data);

        // @mago-expect analysis:possibly-undefined-string-array-index
        return $data[$name];
    }

    /** @throws \Throwable */
    public function testDeclaredValuesAreAccepted(): void
    {
        $state = $this->accept()($this->declarations(), ['data' => ['name' => 'Ada', 'tags' => ['a', ['deep' => 1]]]]);

        static::assertSame(
            ['data' => ['name' => 'Ada', 'tags' => ['a', ['deep' => 1]], 'frozen' => null]],
            $state->toArray()
        );
    }

    /** @return iterable<string, array{array<array-key, mixed>, string}> */
    public static function forgedState(): iterable
    {
        yield 'unknown root key' => [['evil' => 1], 'evil'];
        yield 'unknown child' => [['data' => ['name' => 'x', 'evil' => 1]], 'data.evil'];
        yield 'scalar where a container is' => [['data' => 'x'], 'data'];
        yield 'deeper than a container' => [['data' => ['evil' => ['name' => 'x']]], 'data.evil'];
        yield 'path with a dot' => [['data.name' => 'x'], 'data.name'];
        yield 'dot segment' => [['data' => ['..' => 'x']], 'data...'];
        yield 'markup' => [['data' => ['<script>' => 'x']], 'data.<script>'];
        yield 'empty segment' => [['' => 'x'], 'no declared value'];
        yield 'class name' => [['data' => ['name' => 'x'], '_class' => 'Evil'], '_class'];
        yield 'template' => [['data' => ['name' => 'x'], 'template' => '../../etc/passwd'], 'template'];
    }

    /**
     * @param array<array-key, mixed> $submitted
     *
     * @throws \Throwable
     */
    #[DataProvider('forgedState')]
    public function testForgedPathsAreRefused(array $submitted, string $path): void
    {
        $this->expectException(UnknownStatePath::class);
        $this->expectExceptionMessageIsOrContains($path);

        $this->accept()($this->declarations(), $submitted);
    }

    /** @throws \Throwable */
    public function testADisabledValueTakesTheBaseline(): void
    {
        $baseline = new StateTree(['data' => ['frozen' => 'kept', 'locked' => 'kept too']]);
        $state = $this->accept()(
            $this->declarations(),
            ['data' => ['frozen' => 'changed', 'locked' => 'free', 'lock' => 'yes', 'name' => 'Ada']],
            $baseline
        );

        static::assertSame(
            ['frozen' => 'kept', 'locked' => 'kept too', 'lock' => 'yes', 'name' => 'Ada'],
            $this->data($state)
        );
    }

    /** @throws \Throwable */
    public function testADisabledValueWithoutABaselineIsEmptied(): void
    {
        $state = $this->accept()($this->declarations(), ['data' => ['frozen' => 'changed']]);

        static::assertNull($this->field($state, 'frozen'));
    }

    /** @throws \Throwable */
    public function testAConditionIsReadFromTheSubmittedState(): void
    {
        $state = $this->accept()(
            $this->declarations(),
            ['data' => ['locked' => 'free', 'lock' => '']],
            new StateTree(['data' => ['locked' => 'old']])
        );

        static::assertSame('free', $this->field($state, 'locked'));
    }

    /** @throws \Throwable */
    public function testAValueUnderADisabledContainerTakesTheBaseline(): void
    {
        $declarations = $this->declare([
            Section::make('Locked')
                ->key('locked')
                ->disabled()
                ->schema([StateInput::make('price')]),
            Group::make()
                ->key('on-edit')
                ->disabledOn(Operation::edit())
                ->schema([StateInput::make('stock')]),
            StateInput::make('name'),
        ]);
        $baseline = new StateTree(['data' => ['price' => 10, 'stock' => 3, 'name' => 'Ada']]);
        $submitted = ['data' => ['price' => 0, 'stock' => 99, 'name' => 'Grace']];

        static::assertSame(
            ['price' => 10, 'stock' => 3, 'name' => 'Grace'],
            $this->data($this->accept(Operation::edit())($declarations, $submitted, $baseline))
        );
        static::assertSame(
            ['price' => 10, 'stock' => 99, 'name' => 'Grace'],
            $this->data($this->accept(Operation::create())($declarations, $submitted, $baseline))
        );
    }

    /** @throws \Throwable */
    public function testNothingUnderAHiddenContainerIsEvaluated(): void
    {
        $declarations = $this->declare([
            Group::make()
                ->key('gone')
                ->hidden()
                ->schema([
                    StateInput::make('note')->disabled(
                        /** @throws \LogicException */
                        static fn (): bool => throw new \LogicException(
                            'A hidden subtree is evaluated.'
                        )
                    ),
                ]),
        ]);

        // A hidden component is locked: the typed value is put back from the (empty) baseline, and nothing is evaluated.
        static::assertSame(
            ['note' => null],
            $this->data($this->accept()($declarations, ['data' => ['note' => 'typed']]))
        );
    }

    /** @throws \Throwable */
    public function testAForgedValueCannotUnlockAComponent(): void
    {
        $state = $this->accept()(
            $this->declarations(),
            ['data' => ['locked' => 'forged', 'lock' => '']],
            new StateTree(['data' => ['locked' => 'kept', 'lock' => 'yes']])
        );

        static::assertSame('kept', $this->field($state, 'locked'));
    }

    /** @throws \Throwable */
    public function testAForgedValueForAHiddenKeptFieldIsResetToTheBaseline(): void
    {
        $declarations = $this->declare([
            StateInput::make('internal')->hidden()->dehydratedWhenHidden(),
            StateInput::make('name'),
        ]);

        $state = $this->accept()(
            $declarations,
            ['data' => ['internal' => 'forged', 'name' => 'Grace']],
            new StateTree(['data' => ['internal' => 'kept', 'name' => 'Ada']])
        );

        static::assertSame('kept', $this->field($state, 'internal'));
        static::assertSame('Grace', $this->field($state, 'name'));
    }
}
