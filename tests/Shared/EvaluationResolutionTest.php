<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Shared;

use Devgeek\BeaconAdmin\Shared\Application\Port\ServiceArgumentResolver;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\Domain\UnresolvableParameter;
use Devgeek\BeaconAdmin\Shared\Infrastructure\ArgumentResolverChain;
use PHPUnit\Framework\TestCase;

final class EvaluationResolutionTest extends TestCase
{
    /** @throws \Throwable */
    public function testAmbiguousTypeWithoutNameThrowsAndSaysSo(): void
    {
        $context = EvaluationContext::empty(new ComponentKey('billing'))
            ->withTyped(new \ArrayObject())
            ->withTyped(new \ArrayIterator());

        $this->expectException(UnresolvableParameter::class);
        $this->expectExceptionMessageIsOrContains('type is ambiguous');

        $this->chain(new \ArrayObject())->evaluate(static fn (?\Countable $items = null): ?object => $items, $context);
    }

    /** @throws \Throwable */
    public function testExactTypeIsNotAmbiguous(): void
    {
        $exact = new \ArrayObject();
        $context = EvaluationContext::empty()
            ->withTyped($exact)
            ->withTyped(new \ArrayIterator());

        static::assertSame($exact, $this->chain()->evaluate(
            static fn (\ArrayObject $items): object => $items,
            $context
        ));
    }

    /** @throws \Throwable */
    public function testNullableClassTypeFallsBackToNull(): void
    {
        static::assertNull($this->chain()->evaluate(
            static fn (?\DateTimeInterface $at): ?object => $at,
            EvaluationContext::empty()
        ));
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
