<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Resource;

use Devgeek\BeaconAdmin\Panel\UI\InstallCommand;
use Devgeek\BeaconAdmin\Panel\UI\Panel;
use Devgeek\BeaconAdmin\Tests\Support\AdminKernel;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;
use Symfony\Component\Filesystem\Filesystem;

final class InstallationTest extends TestCase
{
    /** @throws \Throwable */
    public function testConflictingDestinationDoesNotCreateOtherConfiguration(): void
    {
        $root = sys_get_temp_dir().'/beacon-install-'.bin2hex(random_bytes(8));
        $filesystem = new Filesystem();
        $route = $root.'/config/routes/beacon_panels.yaml';
        $target = $root.'/missing.yaml';
        $command = new CommandTester(new InstallCommand($root));
        try {
            $filesystem->mkdir($route);
            static::assertSame(1, $command->execute([]));
            static::assertDirectoryExists($route);
            static::assertStringContainsString('No files changed.', $command->getDisplay());
            static::assertFileDoesNotExist($root.'/config/packages/beacon_panels.php');

            $filesystem->remove($route);
            $filesystem->symlink($target, $route);
            static::assertSame(1, $command->execute([]));
            static::assertSame($target, readlink($route));
            static::assertFileDoesNotExist($target);
            static::assertFileDoesNotExist($root.'/config/packages/beacon_panels.php');

            $filesystem->remove(dirname($route));
            $filesystem->dumpFile(dirname($route), 'existing routes file');
            static::assertSame(1, $command->execute([]));
            static::assertSame('existing routes file', file_get_contents(dirname($route)));
            static::assertStringContainsString('No files changed.', $command->getDisplay());
            static::assertFileDoesNotExist($root.'/config/packages/beacon_panels.php');
        } finally {
            $filesystem->remove($root);
        }
    }

    /** @throws \Throwable */
    public function testRerunAndDiscovery(): void
    {
        $root = sys_get_temp_dir().'/beacon-install-'.bin2hex(random_bytes(8));
        $filesystem = new Filesystem();
        $command = new CommandTester(new InstallCommand($root));
        try {
            static::assertSame(0, $command->execute([]));
            static::assertSame(0, $command->execute([]));
            $filesystem->dumpFile($root.'/config/routes/beacon_panels.yaml', 'custom');
            static::assertSame(1, $command->execute([]));
            static::assertSame('custom', file_get_contents($root.'/config/routes/beacon_panels.yaml'));
            $filesystem->dumpFile($root.'/src/Admin/ProductStore.php', '');
            $filesystem->dumpFile($root.'/config/beacon/product.php', <<<'CONFIG'
                <?php
                return static fn ($store) => \Devgeek\BeaconAdmin\Resource\UI\Resource::make('product')
                    ->store($store)
                    ->table(\Devgeek\BeaconAdmin\Table\UI\Builder\Table::make('product')->columns(new \Devgeek\BeaconAdmin\Table\Domain\Column('name', 'Name')))
                    ->form([\Devgeek\BeaconAdmin\Form\UI\Builder\TextInput::make('name')])
                    ->toDefinition();
                CONFIG);
            $filesystem->dumpFile($root.'/config/beacon/panels/admin.php', <<<'CONFIG'
                <?php
                return static function (Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator $container): void {
                    $container->services()->set('beacon.panel.admin', Devgeek\BeaconAdmin\Panel\UI\Panel::class)
                        ->args(['admin', '/admin', 'Admin', []])->tag('beacon.panel');
                };
                CONFIG);
            $container = new ContainerBuilder();
            $container->set('App\Admin\ProductStore', new AdminKernel('store', false));
            new PhpFileLoader($container, new FileLocator($root))->load('config/packages/beacon_panels.php');
            $panel = $container->get('beacon.panel.admin');
            static::assertInstanceOf(Panel::class, $panel);
            static::assertArrayHasKey('product', $panel->pages);
        } finally {
            $filesystem->remove($root);
        }
    }
}
