<?php

declare(strict_types=1);

// Development only: the smallest application able to run "typescript:build".

use Sensiolabs\TypeScriptBundle\SensiolabsTypeScriptBundle;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;

require dirname(__DIR__).'/vendor/autoload.php';

$kernel = new class('dev', true) extends Kernel {
    use MicroKernelTrait;

    public function registerBundles(): iterable
    {
        return [new FrameworkBundle(), new SensiolabsTypeScriptBundle()];
    }

    public function getProjectDir(): string
    {
        return dirname(__DIR__);
    }

    public function getCacheDir(): string
    {
        return $this->getProjectDir().'/var/assets-cache';
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', ['asset_mapper' => ['paths' => ['assets/']]]);
        $container->extension('sensiolabs_typescript', [
            'source_dir' => ['%kernel.project_dir%/assets/src'],
            'swc_binary' => '%kernel.project_dir%/node_modules/.bin/swc',
        ]);
    }
};

exit(new Application($kernel)->run());
