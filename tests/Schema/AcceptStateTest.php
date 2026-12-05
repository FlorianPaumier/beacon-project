<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\Application\AcceptState;
use Devgeek\BeaconAdmin\Schema\Application\BuildSchema;
use Devgeek\BeaconAdmin\Schema\Domain\SchemaDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\StateDeclaration;
use Devgeek\BeaconAdmin\Schema\Domain\StatePath;
use Devgeek\BeaconAdmin\Schema\Domain\StateReader;
use Devgeek\BeaconAdmin\Schema\Domain\StateTree;
use Devgeek\BeaconAdmin\Schema\Domain\UnknownStatePath;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Schema;
use Devgeek\BeaconAdmin\Tests\Support\StateInput;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AcceptStateTest extends TestCase
{
    /**
     * @return list<StateDeclaration>
     *
     * @throws \Throwable
     */
    private function declarations(): array
    {
        $definition = Schema::make()->statePath('data')->components([
            StateInput::make('name'),
            StateInput::make('tags'),
            StateInput::make('frozen')->disabled(),
            StateInput::make('locked')->disabled(static fn (StateReader $state): bool => $state->filled('/data.lock')),
            StateInput::make('lock'),
        ])->toDefinition();

        return (new BuildSchema())(static fn (): SchemaDefinition => $definition)->declarations;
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
        $state = (new AcceptState())($this->declarations(), ['data' => ['name' => 'Ada', 'tags' => ['a', ['deep' => 1]]]]);

        static::assertSame(['data' => ['name' => 'Ada', 'tags' => ['a', ['deep' => 1]], 'frozen' => null]], $state->toArray());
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

        (new AcceptState())($this->declarations(), $submitted);
    }

    /** @throws \Throwable */
    public function testADisabledValueTakesTheBaseline(): void
    {
        $baseline = new StateTree(['data' => ['frozen' => 'kept', 'locked' => 'kept too']]);
        $state = (new AcceptState())(
            $this->declarations(),
            ['data' => ['frozen' => 'changed', 'locked' => 'free', 'lock' => 'yes', 'name' => 'Ada']],
            $baseline,
        );

        static::assertSame(['frozen' => 'kept', 'locked' => 'kept too', 'lock' => 'yes', 'name' => 'Ada'], $this->data($state));
    }

    /** @throws \Throwable */
    public function testADisabledValueWithoutABaselineIsEmptied(): void
    {
        $state = (new AcceptState())($this->declarations(), ['data' => ['frozen' => 'changed']]);

        static::assertNull($this->field($state, 'frozen'));
    }

    /** @throws \Throwable */
    public function testAConditionIsReadFromTheSubmittedState(): void
    {
        $state = (new AcceptState())($this->declarations(), ['data' => ['locked' => 'free', 'lock' => '']], new StateTree(['data' => ['locked' => 'old']]));

        static::assertSame('free', $this->field($state, 'locked'));
    }
}
