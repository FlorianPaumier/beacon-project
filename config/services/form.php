<?php

declare(strict_types=1);

use Devgeek\BeaconAdmin\Action\Application\Port\ModalFormFactory;
use Devgeek\BeaconAdmin\Form\UI\FormType\FieldRenderer;
use Devgeek\BeaconAdmin\Form\UI\FormType\RepeaterRowType;
use Devgeek\BeaconAdmin\Form\UI\FormType\SchemaForm;
use Devgeek\BeaconAdmin\Form\UI\FormType\SymfonyModalFormFactory;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $configurator): void {
    $services = $configurator->services()->defaults()->autowire()->autoconfigure();
    $services->set(FieldRenderer::class);
    $services->set(SchemaForm::class);
    $services->set(RepeaterRowType::class);
    $services->set(SymfonyModalFormFactory::class);
    $services->alias(ModalFormFactory::class, SymfonyModalFormFactory::class);
};
