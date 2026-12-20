<?php

declare(strict_types=1);

use Devgeek\BeaconAdmin\Notification\Application\Port\FlashQueue;
use Devgeek\BeaconAdmin\Notification\Application\Port\NotificationSender;
use Devgeek\BeaconAdmin\Notification\Infrastructure\SessionFlashSender;
use Devgeek\BeaconAdmin\Notification\UI\Live\ToastHost;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $configurator, ContainerBuilder $container, array $settings): void {
    $configurator->services()->defaults()->autowire()->autoconfigure()
        ->set(SessionFlashSender::class)
        ->alias(NotificationSender::class, SessionFlashSender::class)
        ->alias(FlashQueue::class, SessionFlashSender::class)
        ->set(Devgeek\BeaconAdmin\Notification\UI\Live\Bell::class)->set(ToastHost::class)->arg('$max', $settings['toasts_max']);
};
