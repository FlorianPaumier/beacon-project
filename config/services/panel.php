<?php

declare(strict_types=1);

use Devgeek\BeaconAdmin\Panel\UI\Twig\ImageExtension;
use Devgeek\BeaconAdmin\Panel\UI\Twig\ThemeExtension;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

/*
 * Services of the Panel context: theme and image Twig extensions.
 * $settings is the validated bundle configuration prepared by BeaconAdminBundle.
 */
return static function (ContainerConfigurator $configurator, ContainerBuilder $container, array $settings): void {
    $configurator->services()
        ->set(ThemeExtension::class)
        ->args([$settings['theme_default'], $settings['theme_stylesheets']])
        ->tag('twig.extension');

    $configurator->services()
        ->set(ImageExtension::class)
        ->args([$settings['images']])
        ->tag('twig.extension');
};
