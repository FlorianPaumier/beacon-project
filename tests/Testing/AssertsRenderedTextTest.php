<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Testing;

use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;

final class AssertsRenderedTextTest extends SchemaTestCase
{
    /** @throws \Throwable */
    public function testHeadingAndTextShown(): void
    {
        $schema = $this->schema();
        $guest = EvaluationContext::empty()->withNamed('role', 'guest');
        $admin = EvaluationContext::empty()->withNamed('role', 'admin');

        $this->assertHeadingShown($schema, 'Billing', $guest);
        $this->assertHeadingShown($schema, 'City <b>', $guest);
        $this->assertHeadingNotShown($schema, 'Secret', $guest);
        $this->assertHeadingNotShown($schema, 'Admin only', $guest);
        $this->assertHeadingShown($schema, 'Admin only', $admin);
        $this->assertTextShown($schema, 'City <b>', $guest);
        $this->assertTextNotShown($schema, 'Inner', $guest);
    }

    /** @throws \Throwable */
    public function testTextFailuresNameTheText(): void
    {
        $schema = $this->schema();
        $guest = EvaluationContext::empty()->withNamed('role', 'guest');

        $this->expectFailure(
            /** @throws \Throwable */
            function () use ($guest, $schema): void {
                $this->assertHeadingShown($schema, 'Secret', $guest);
            },
            'Heading "Secret" is not shown'
        );
        $this->expectFailure(
            /** @throws \Throwable */
            function () use ($guest, $schema): void {
                $this->assertHeadingNotShown($schema, 'Billing', $guest);
            },
            'Heading "Billing" is shown'
        );
        $this->expectFailure(
            /** @throws \Throwable */
            function () use ($guest, $schema): void {
                $this->assertTextShown($schema, 'Nowhere', $guest);
            },
            'Text "Nowhere" is not shown'
        );
        $this->expectFailure(
            /** @throws \Throwable */
            function () use ($guest, $schema): void {
                $this->assertTextNotShown($schema, 'Billing', $guest);
            },
            'Text "Billing" is shown'
        );
    }
}
