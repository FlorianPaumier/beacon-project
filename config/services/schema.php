<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

/*
 * Services of the Schema context: the visibility resolver and the renderers of its definitions.
 * $settings is the validated bundle configuration prepared by BeaconAdminBundle.
 */
return static function (ContainerConfigurator $configurator, ContainerBuilder $container, array $settings): void {
    $services = $configurator->services()->defaults()->autowire()->autoconfigure();
    $services->set(Devgeek\BeaconAdmin\Schema\Application\ResolveVisibility::class);
    $services->load('Devgeek\\BeaconAdmin\\Schema\\UI\\Render\\', \dirname(__DIR__, 2).'/src/Schema/UI/Render/*.php');
    $services->load('Devgeek\\BeaconAdmin\\Schema\\UI\\Twig\\', \dirname(__DIR__, 2).'/src/Schema/UI/Twig/*.php');
};
