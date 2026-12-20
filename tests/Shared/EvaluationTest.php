<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Shared;

use Devgeek\BeaconAdmin\Shared\Application\Port\ServiceArgumentResolver;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\Domain\UnresolvableParameter;
use Devgeek\BeaconAdmin\Shared\Infrastructure\ArgumentResolverChain;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EvaluationTest extends TestCase
{
    /** @throws \Throwable */
    public function testOnlyClosuresAreCalled(): void
    {
        static::assertSame('strlen', $this->chain()->evaluate('strlen', EvaluationContext::empty()));
    }

    /** @throws \Throwable */
    public function testTypeWinsOverName(): void
    {
        $typed = new \ArrayObject();
        $context = EvaluationContext::empty()
            ->withTyped($typed)
            ->withNamed('record', new \ArrayObject());

        static::assertSame($typed, $this->chain()->evaluate(
            static fn (\ArrayObject $record): object => $record,
            $context
        ));
    }

    /** @throws \Throwable */
    public function testAmbiguousTypeFallsBackToName(): void
    {
        $named = new \ArrayIterator();
        $context = EvaluationContext::empty()
            ->withTyped(new \ArrayObject())
            ->withTyped($named)
            ->withNamed('items', $named);

        static::assertSame($named, $this->chain()->evaluate(static fn (\Countable $items): object => $items, $context));
    }

    /** @throws \Throwable */
    public function testNameThenServiceThenDefaultThenNull(): void
    {
        $service = new \stdClass();
        $context = EvaluationContext::empty()->withNamed('state', 3)->withNamed('wrong', 'text');

        static::assertSame([3.0, $service, null, 5, null], $this->chain($service)->evaluate(
            /** @return list<mixed> */
            static fn (
                float $state,
                \stdClass $service,
                ?int $wrong,
                int $limit = 5,
                ?\DateTimeInterface $at = null
            ): array => [$state, $service, $wrong, $limit, $at],
            $context
        ));
    }

    /** @throws \Throwable */
    public function testLazyValuesRunOnlyWhenAsked(): void
    {
        $context = EvaluationContext::empty()->withLazy(
            'total',
            /** @throws \LogicException */
            static fn (): never => throw new \LogicException('asked')
        );

        static::assertSame(1, $this->chain()->evaluate(static fn (): int => 1, $context));
        $this->expectException(\LogicException::class);
        $this->chain()->evaluate(static fn (mixed $total): mixed => $total, $context);
    }

    /** @return iterable<string, array{\Closure}> */
    public static function unresolvable(): iterable
    {
        yield 'mixed without source' => [static fn (mixed $missing): mixed => $missing];
        yield 'untyped without source' => [static fn ($missing) => $missing];
        yield 'no source' => [static fn (int $missing): int => $missing];
        yield 'union without a name' => [static fn (int|string $missing = 1): int|string => $missing];
    }

    /** @throws \Throwable */
    #[DataProvider('unresolvable')]
    public function testUnresolvableParametersThrow(\Closure $closure): void
    {
        $this->expectException(UnresolvableParameter::class);
        $this->expectExceptionMessageIsOrContains('$missing" of component "billing"');

        $this->chain()->evaluate($closure, EvaluationContext::empty(new ComponentKey('billing')));
    }

    /** @return iterable<string, array{string}> */
    public static function badKeys(): iterable
    {
        yield 'empty' => [''];
        yield 'path separator' => ['a.b'];
        yield 'markup' => ['<a>'];
        yield 'trailing newline' => ["a\n"];
    }

    /** @throws \Throwable */
    #[DataProvider('badKeys')]
    public function testKeysRejectOtherCharacters(string $key): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ComponentKey($key);
    }

    private function chain(?object $service = null): ArgumentResolverChain
    {
        return new ArgumentResolverChain(new class($service) implements ServiceArgumentResolver {
            public function __construct(
                private readonly ?object $service
            ) {
            }

            #[\Override]
            public function resolve(string $type): ?object
            {
                return $this->service instanceof $type ? $this->service : null;
            }
        });
    }
}
