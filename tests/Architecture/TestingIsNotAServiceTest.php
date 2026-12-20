<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Architecture;

use PHPUnit\Framework\TestCase;

final class TestingIsNotAServiceTest extends TestCase
{
    /**
     * The bundle loads services from explicit globs; none may reach src/Testing.
     *
     * @throws \Throwable
     */
    public function testTheBundleNeverLoadsTheTestingDirectory(): void
    {
        $bundle = (string) file_get_contents(\dirname(__DIR__, levels: 2).'/src/BeaconAdminBundle.php');

        static::assertDoesNotMatchRegularExpression('#Testing#', $bundle);
    }
}
