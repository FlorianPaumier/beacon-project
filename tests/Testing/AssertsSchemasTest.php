<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Testing;

use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Schema;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Section;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\UI\Render\InvalidDefinitionValue;
use Devgeek\BeaconAdmin\Tests\Support\Keys;

final class AssertsSchemasTest extends SchemaTestCase
{
    /** @throws \Throwable */
    public function testComponentExistsAndCheckReceivesTheDefinition(): void
    {
        $schema = $this->schema();

        $this->assertComponentExists($schema, 'billing.address.city');
        $this->assertComponentExists(
            $schema,
            'billing',
            static fn (ComponentDefinition $definition): bool => 'billing' === $definition->key()->value
        );
        $this->assertComponentDoesNotExist($schema, 'billing.nothing');
        $this->assertComponentDoesNotExist($schema, 'city');
    }

    /** @throws \Throwable */
    public function testExistenceFailuresNameTheKey(): void
    {
        $schema = $this->schema();

        $this->expectFailure(
            /** @throws \Throwable */
            function () use ($schema): void {
                $this->assertComponentExists($schema, 'billing.missing');
            },
            'Component "billing.missing" does not exist'
        );
        $this->expectFailure(
            /** @throws \Throwable */
            function () use ($schema): void {
                $this->assertComponentDoesNotExist($schema, 'billing');
            },
            'Component "billing" exists'
        );
        $this->expectFailure(
            /** @throws \Throwable */
            function () use ($schema): void {
                $this->assertComponentExists($schema, 'billing', static fn (): bool => false);
            },
            'The check of component "billing" returned false'
        );
    }

    /** @throws \Throwable */
    public function testKeysAreUnique(): void
    {
        $this->assertKeysAreUnique($this->schema());

        $duplicate = Keys::unchecked([Section::make('A')->key('a'), Section::make('B')->key('a')]);
        $this->expectFailure(
            /** @throws \Throwable */
            function () use ($duplicate): void {
                $this->assertKeysAreUnique($duplicate);
            },
            '"a"'
        );
    }

    /** @throws \Throwable */
    public function testVisibleAndHidden(): void
    {
        $schema = $this->schema();
        $admin = EvaluationContext::empty()->withNamed('role', 'admin');
        $guest = EvaluationContext::empty()->withNamed('role', 'guest');

        $this->assertComponentVisible($schema, 'billing', $guest);
        $this->assertComponentVisible($schema, 'billing.address.city', $guest);
        $this->assertComponentHidden($schema, 'billing.secret', $guest);
        $this->assertComponentVisible($schema, 'billing.admin', $admin);
        $this->assertComponentHidden($schema, 'billing.admin', $guest);
        // A hidden ancestor hides what it holds.
        $this->assertComponentHidden($schema, 'gone.inner', $guest);
    }

    /** @throws \Throwable */
    public function testVisibilityFailuresNameTheKey(): void
    {
        $schema = $this->schema();
        $guest = EvaluationContext::empty()->withNamed('role', 'guest');

        $this->expectFailure(
            /** @throws \Throwable */
            function () use ($guest, $schema): void {
                $this->assertComponentVisible($schema, 'billing.secret', $guest);
            },
            'Component "billing.secret" is hidden'
        );
        $this->expectFailure(
            /** @throws \Throwable */
            function () use ($guest, $schema): void {
                $this->assertComponentHidden($schema, 'billing', $guest);
            },
            'Component "billing" is visible'
        );
        // A mistyped key must not pass as "hidden".
        $this->expectFailure(
            /** @throws \Throwable */
            function () use ($guest, $schema): void {
                $this->assertComponentHidden($schema, 'billing.typo', $guest);
            },
            'Component "billing.typo" does not exist'
        );
    }

    /** @throws \Throwable */
    public function testAssertRenderFails(): void
    {
        $schema = Schema::make()
            ->components([Section::make('A')->key('a')->hidden(static fn (): string => 'yes')])
            ->toDefinition();

        $this->assertRenderFails($schema, InvalidDefinitionValue::class, 'Section "a"');
        $this->expectFailure(
            /** @throws \Throwable */
            function (): void {
                $this->assertRenderFails(
                    $this->schema(),
                    InvalidDefinitionValue::class,
                    'x',
                    EvaluationContext::empty()->withNamed('role', 'a')
                );
            },
            'The definition was rendered'
        );
    }
}
