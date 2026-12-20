<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Architecture;

use Devgeek\BeaconAdmin\Tests\Support\TestKernel;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\AssetMapper\AssetMapperInterface;

final class CompiledAssetsTest extends KernelTestCase
{
    #[\Override]
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    /** @throws \Throwable */
    public function testCompiledStimulusControllerIsMapped(): void
    {
        self::bootKernel();
        $mapper = self::getContainer()->get(AssetMapperInterface::class);
        static::assertInstanceOf(AssetMapperInterface::class, $mapper);

        $asset = $mapper->getAsset('@devgeek/beacon-admin/dist/controllers/modal_controller.js');

        static::assertNotNull($asset);
        static::assertMatchesRegularExpression('~/modal_controller-[^/]+\.js$~', $asset->publicPath);
    }
}
