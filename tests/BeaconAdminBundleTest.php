<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests;

use Devgeek\BeaconAdmin\BeaconAdminBundle;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\Kernel;

final class BeaconAdminBundleTest extends TestCase
{
    /**
     * @throws \PHPUnit\Framework\Exception
     * @throws \PHPUnit\Framework\ExpectationFailedException
     * @throws \Symfony\Component\Filesystem\Exception\IOException
     */
    public function testBundleBoots(): void
    {
        $kernel = new class('test', false) extends Kernel {
            #[\Override]
            public function registerBundles(): iterable
            {
                return [new FrameworkBundle(), new BeaconAdminBundle()];
            }

            #[\Override]
            public function registerContainerConfiguration(LoaderInterface $loader): void
            {
            }

            #[\Override]
            public function getProjectDir(): string
            {
                return sys_get_temp_dir().'/beacon-admin-test';
            }
        };

        (new Filesystem())->remove($kernel->getProjectDir());
        $kernel->boot();

        static::assertArrayHasKey('BeaconAdminBundle', $kernel->getBundles());

        $kernel->shutdown();
        (new Filesystem())->remove($kernel->getProjectDir());
    }
}
