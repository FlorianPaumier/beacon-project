<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Form;

use Devgeek\BeaconAdmin\Form\UI\FormType\RepeaterRowType;
use Devgeek\BeaconAdmin\Form\UI\FormType\SchemaForm;
use Devgeek\BeaconAdmin\Tests\Support\TestKernel;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

/** @internal */
class SchemaFormKernel extends TestKernel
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
        $container->services()->set(SchemaForm::class)->autowire()->public();
        $container->services()->set(RepeaterRowType::class)->autowire()->autoconfigure();
    }
}
