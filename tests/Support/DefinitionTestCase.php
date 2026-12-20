<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Support;

use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Testing\UI\RendersDefinitions;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * @internal
 *
 * Renders a definition with bk_render() in the test kernel
 */
abstract class DefinitionTestCase extends KernelTestCase
{
    use RendersDefinitions;

    #[\Override]
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    /** @throws \Throwable */
    protected function render(object $definition, ?EvaluationContext $context = null): string
    {
        return $this->renderDefinition($definition, $context);
    }
}
