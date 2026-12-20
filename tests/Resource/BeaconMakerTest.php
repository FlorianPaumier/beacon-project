<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Resource;

use Devgeek\BeaconAdmin\Panel\UI\Panel;
use Devgeek\BeaconAdmin\Tests\Support\AdminKernel;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\Console\Tester\ApplicationTester;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;

final class BeaconMakerTest extends KernelTestCase
{
    #[\Override]
    protected static function getKernelClass(): string
    {
        return MakerKernel::class;
    }

    /** @throws \Throwable */
    public function testPanelAndPage(): void
    {
        $kernel = self::bootKernel();
        $application = new Application($kernel);
        $application->setAutoExit(false);
        $tester = new ApplicationTester($application);
        $root = $kernel->getProjectDir();
        $panel = $root.'/config/beacon/panels/staff.php';
        $page = $root.'/config/beacon/pages/settings.php';
        $template = $root.'/templates/beacon/pages/settings.html.twig';
        $makePanel = ['command' => 'make:beacon:panel', 'name' => 'Staff'];
        $makePage = ['command' => 'make:beacon:page', 'name' => 'Settings'];

        try {
            static::assertSame(0, $tester->run($makePanel), $tester->getDisplay());
            static::assertSame(0, $tester->run($makePage), $tester->getDisplay());
            static::assertNotSame(0, $tester->run($makePanel));
            static::assertNotSame(0, $tester->run(['name' => '../bad'] + $makePage));

            // Follow the generated instructions to attach the page to this panel.
            $source = (string) file_get_contents($panel);
            file_put_contents($panel, str_replace(
                "// service('beacon.page.settings'),",
                replace: "service('beacon.page.settings'),",
                subject: $source
            ));
            $container = new ContainerBuilder();
            $loader = new PhpFileLoader($container, new FileLocator($root));
            $loader->load($page);
            $loader->load($panel);
            static::assertArrayHasKey('beacon.panel.staff', $container->findTaggedServiceIds('beacon.panel'));
            $container->getDefinition('beacon.panel.staff')->setPublic(true);
            $container->compile();
            $staff = $container->get('beacon.panel.staff');
            static::assertInstanceOf(Panel::class, $staff);
            static::assertSame('/staff', $staff->path);
            $settings = $staff->pages['settings'] ?? throw new \RuntimeException('Missing generated page.');
            static::assertSame('Settings', $settings->label);
            static::assertSame($template, $root.'/templates/'.$settings->template);
            static::assertFileExists($template);

            unlink($page);
            file_put_contents($template, data: 'custom');
            static::assertNotSame(0, $tester->run($makePage));
            static::assertFileDoesNotExist($page);
            static::assertSame('custom', file_get_contents($template));
        } finally {
            array_map(unlink(...), array_filter([$panel, $page, $template], is_file(...)));
        }
    }

    /** @throws \Throwable */
    public function testResourceFactory(): void
    {
        $kernel = self::bootKernel();
        $application = new Application($kernel);
        $application->setAutoExit(false);
        $tester = new ApplicationTester($application);
        $file = $kernel->getProjectDir().'/config/beacon/products.php';
        $input = ['command' => 'make:beacon:resource', 'name' => 'Products'];
        try {
            static::assertSame(0, $tester->run($input), $tester->getDisplay());
            /** @var \Closure(\Devgeek\BeaconAdmin\Resource\Application\RecordStore): \Devgeek\BeaconAdmin\Resource\UI\ResourceDefinition $factory */
            $factory = require $file;
            $store = new AdminKernel('store', false);
            $resource = $factory($store);
            static::assertSame('products', $resource->key);
            static::assertTrue($resource->usesPages());
            static::assertSame($store, $resource->store);
            static::assertArrayHasKey('create', $resource->actions);
            static::assertCount(1, $resource->table()->getColumns());

            file_put_contents($file, data: 'custom');
            static::assertNotSame(0, $tester->run($input));
            static::assertSame('custom', file_get_contents($file));
            static::assertNotSame(0, $tester->run(['name' => '../bad'] + $input));
        } finally {
            if (is_file($file)) {
                unlink($file);
            }
        }
    }
}
