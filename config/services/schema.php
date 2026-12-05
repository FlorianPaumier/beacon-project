<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

/*
 * Services of the Schema context: the renderers of its definitions.
 * $settings is the validated bundle configuration prepared by BeaconAdminBundle.
 */
return static function (ContainerConfigurator $configurator, ContainerBuilder $container, array $settings): void {
    $configurator->services()->defaults()->autowire()->autoconfigure()
        ->load('Devgeek\\BeaconAdmin\\Schema\\UI\\Render\\', \dirname(__DIR__, 2).'/src/Schema/UI/Render/*.php')
        ->load('Devgeek\\BeaconAdmin\\Schema\\UI\\Twig\\', \dirname(__DIR__, 2).'/src/Schema/UI/Twig/*.php');
};
