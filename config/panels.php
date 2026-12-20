<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $configurator): void {
    $configurator->services()->defaults()->autowire()->autoconfigure()
        ->set(Devgeek\BeaconAdmin\Panel\UI\Panels::class)
        ->arg('$panels', new Symfony\Component\DependencyInjection\Argument\TaggedIteratorArgument('beacon.panel'))
        ->set(Devgeek\BeaconAdmin\Panel\UI\PanelController::class)->public()->tag('routing.route_loader')
        ->set(Devgeek\BeaconAdmin\Resource\UI\ColumnPreferences::class)
        ->set(Devgeek\BeaconAdmin\Panel\UI\DashboardProvider::class)
        ->alias(Devgeek\BeaconAdmin\Widget\UI\WidgetProvider::class, Devgeek\BeaconAdmin\Panel\UI\DashboardProvider::class)
        ->set(Devgeek\BeaconAdmin\Widget\UI\LiveWidget::class)
        ->set(Devgeek\BeaconAdmin\Resource\UI\ResourcePage::class);
};
