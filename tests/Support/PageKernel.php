<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Support;

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

/** @internal The test kernel with a root LiveComponent that hosts a schema. */
class PageKernel extends TestKernel
{
    /** @throws \Symfony\Component\DependencyInjection\Exception\InvalidArgumentException */
    #[\Override]
    protected function configureContainer(ContainerConfigurator $container): void
    {
        parent::configureContainer($container);

        $container->services()->set(SchemaPage::class)->autowire()->autoconfigure();
        $container->services()->set(TablePage::class)->autowire()->autoconfigure();
    }
}
