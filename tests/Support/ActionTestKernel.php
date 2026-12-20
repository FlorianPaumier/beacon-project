<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Support;

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

/** @internal */
class ActionTestKernel extends SecurityTestKernel
{
    #[\Override]
    protected function configureContainer(ContainerConfigurator $container): void
    {
        parent::configureContainer($container);
        $container->extension('framework', [
            'form' => true,
            'csrf_protection' => true,
            'validation' => ['enabled' => true],
        ]);
        $container->services()->set(ActionPage::class)->autowire()->autoconfigure();
    }
}
