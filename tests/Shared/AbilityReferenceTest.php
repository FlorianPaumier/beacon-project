<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Shared;

use Devgeek\BeaconAdmin\Shared\Domain\Ability;
use Devgeek\BeaconAdmin\Shared\Domain\AbilityReference;
use Devgeek\BeaconAdmin\Shared\Domain\Color;
use Devgeek\BeaconAdmin\Shared\Domain\RecordAbility;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AbilityReferenceTest extends TestCase
{
    /** @throws \Throwable */
    public function testAnAbilityRoundTrips(): void
    {
        $reference = AbilityReference::encode(RecordAbility::ForceDeleteAny);

        static::assertSame(RecordAbility::class.'::ForceDeleteAny', $reference);
        static::assertSame(RecordAbility::ForceDeleteAny, AbilityReference::decode($reference));
    }

    /** @throws \Throwable */
    public function testAnAbilityThatIsNotAnEnumCannotBeEncoded(): void
    {
        $ability = new class implements Ability {
            #[\Override]
            public function attribute(): string
            {
                return 'x';
            }
        };

        $this->expectException(\InvalidArgumentException::class);
        AbilityReference::encode($ability);
    }

    /** @return iterable<string, array{string}> */
    public static function forgedReferences(): iterable
    {
        yield 'empty' => [''];
        yield 'no case' => [RecordAbility::class];
        yield 'unknown case' => [RecordAbility::class.'::Nope'];
        yield 'enum that is not an ability' => [Color::class.'::Primary'];
        yield 'class that is not an enum' => [\stdClass::class.'::X'];
        yield 'unknown class' => ['No\\Such\\Thing::View'];
        yield 'class constant that is not a case' => [\DateTimeInterface::class.'::ATOM'];
        yield 'trailing newline' => [RecordAbility::class."::View\n"];
        yield 'extra separator' => [RecordAbility::class.'::View::View'];
        yield 'expression' => [RecordAbility::class.'::View; system("id")'];
        yield 'method call' => ['phpinfo()::View'];
    }

    /** @throws \Throwable */
    #[DataProvider('forgedReferences')]
    public function testForgedReferencesGiveNothing(string $reference): void
    {
        static::assertNull(AbilityReference::decode($reference));
    }
}
