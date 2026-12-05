<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Render;

use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;

/**
 * Renders one kind of definition to HTML. Implementations are tagged
 * "beacon_admin.definition_renderer" automatically, from any context.
 *
 * @api
 */
interface DefinitionRenderer
{
    public function supports(object $definition): bool;

    /**
     * Evaluates the closures of the definition with the context, then returns escaped HTML.
     *
     * @throws InvalidDefinitionValue
     */
    public function render(object $definition, EvaluationContext $context): string;
}
