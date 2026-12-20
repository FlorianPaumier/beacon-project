<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\Domain\ClientComparison;
use Devgeek\BeaconAdmin\Schema\Domain\ClientCondition;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentPath;
use Devgeek\BeaconAdmin\Schema\Domain\Operation;
use Devgeek\BeaconAdmin\Schema\Domain\VisibilityPass;
use PHPUnit\Framework\TestCase;

final class VisibilityDomainTest extends TestCase
{
    /** @throws \Throwable */
    public function testOperationsCompareByValue(): void
    {
        static::assertTrue(Operation::create()->equals(Operation::of('create')));
        static::assertFalse(Operation::create()->equals(Operation::edit()));
        static::assertSame('view', Operation::view()->value);
        static::assertTrue(Operation::edit()->isAmong([Operation::create(), Operation::edit()]));
        static::assertFalse(Operation::view()->isAmong([]));
        static::assertTrue(Operation::of('clone-record')->isAmong([Operation::of('clone-record')]));
    }

    /** @throws \Throwable */
    public function testACustomOperationNameIsRestricted(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('use lowercase letters');

        Operation::of('Edit Record');
    }

    /** @throws \Throwable */
    public function testClientConditionsAreDataForTheBrowser(): void
    {
        static::assertSame(
            ['path' => 'type', 'comparison' => 'equals', 'values' => ['other']],
            ClientCondition::equals('type', 'other')->toArray()
        );
        static::assertSame(
            ['path' => 'data.type', 'comparison' => 'in', 'values' => ['a', 'b']],
            ClientCondition::in('data.type', ['a', 'b'])->toArray()
        );
        static::assertSame(ClientComparison::Truthy, ClientCondition::truthy('is_company')->comparison);
        static::assertSame(ClientComparison::Falsy, ClientCondition::falsy('is_company')->comparison);
        static::assertSame([], ClientCondition::truthy('is_company')->values);
    }

    /** @throws \Throwable */
    public function testAnInRuleNeedsValues(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('at least one value');

        ClientCondition::in('type', []);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function badPaths(): iterable
    {
        yield 'empty' => [''];
        yield 'current' => ['.'];
        yield 'script' => ['a"><script>'];
    }

    /** @throws \Throwable */
    #[\PHPUnit\Framework\Attributes\DataProvider('badPaths')]
    public function testAClientConditionNeedsARealStatePath(string $path): void
    {
        $this->expectException(\InvalidArgumentException::class);

        ClientCondition::truthy($path);
    }

    /** @throws \Throwable */
    public function testAPassKnowsHiddenAndDisabledPaths(): void
    {
        $pass = new VisibilityPass(hidden: ['a' => true], disabled: ['a.b' => true]);

        static::assertTrue($pass->isHidden(ComponentPath::fromString('a')));
        static::assertFalse($pass->isHidden(ComponentPath::fromString('a.b')));
        static::assertTrue($pass->isDisabled(ComponentPath::fromString('a.b')));

        $this->expectException(\OutOfBoundsException::class);
        $this->expectExceptionMessageIsOrContains('No component "unknown"');
        $pass->isDisabled(ComponentPath::fromString('unknown'));
    }
}
