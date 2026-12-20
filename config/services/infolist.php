<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $configurator): void {
    $configurator->services()->defaults()->autowire()->autoconfigure()
        ->load('Devgeek\\BeaconAdmin\\Infolist\\UI\\Render\\', \dirname(__DIR__, 2).'/src/Infolist/UI/Render/*.php');
};
