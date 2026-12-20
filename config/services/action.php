<?php

declare(strict_types=1);

use Devgeek\BeaconAdmin\Action\Application\RunAction;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $configurator, ContainerBuilder $container, array $settings): void {
    $configurator->services()->set(RunAction::class)->autowire();
};
