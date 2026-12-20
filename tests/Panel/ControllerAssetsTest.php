<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Panel;

use PHPUnit\Framework\TestCase;

final class ControllerAssetsTest extends TestCase
{
    private const string ASSETS = __DIR__.'/../../assets';

    /** @throws \Throwable */
    public function testEveryDeclaredControllerIsCompiled(): void
    {
        $json = file_get_contents(self::ASSETS.'/package.json');
        static::assertIsString($json);

        /** @var array{symfony: array{controllers: array<string, array{main: string}>}} $package */
        $package = json_decode($json, associative: true, flags: \JSON_THROW_ON_ERROR);

        foreach ($package['symfony']['controllers'] as $controller) {
            static::assertFileExists(self::ASSETS.'/'.$controller['main']);
        }
    }
}
