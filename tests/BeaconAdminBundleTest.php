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

    /** @throws \Symfony\Component\Filesystem\Exception\IOException */
    public function testClosureServicesMustBeClassesOrInterfaces(): void
    {
        $kernel = new class('test', false) extends Kernel {
            #[\Override]
            public function registerBundles(): iterable
            {
                return [new FrameworkBundle(), new BeaconAdminBundle()];
            }

            /** @throws \Exception */
            #[\Override]
            public function registerContainerConfiguration(LoaderInterface $loader): void
            {
                $loader->load(
                    /** @throws \LogicException|\Symfony\Component\DependencyInjection\Exception\BadMethodCallException */
                    static function (\Symfony\Component\DependencyInjection\ContainerBuilder $container): void {
                        $container->loadFromExtension('beacon_admin', ['closure_services' => ['not_a_class']]);
                    },
                );
            }

            #[\Override]
            public function getProjectDir(): string
            {
                return sys_get_temp_dir().'/beacon-admin-test-services';
            }
        };

        (new Filesystem())->remove($kernel->getProjectDir());

        try {
            $this->expectException(\InvalidArgumentException::class);
            $this->expectExceptionMessageIsOrContains('"not_a_class"');
            $kernel->boot();
        } finally {
            (new Filesystem())->remove($kernel->getProjectDir());
        }
    }
}
