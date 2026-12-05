<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Render;

use Devgeek\BeaconAdmin\Shared\Application\Port\ValueEvaluator;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\UI\Twig\LabelExtension;

/**
 * Starts the evaluation of one definition. Renderers use it, so each value is checked the same way.
 *
 * @api
 */
final readonly class DefinitionValues
{
    public function __construct(
        private ValueEvaluator $evaluator,
        private LabelExtension $labels,
    ) {
    }

    /** @param string $subject names the component in errors, e.g. 'Button "save"' */
    public function scope(string $subject, EvaluationContext $context): ValueScope
    {
        return new ValueScope($this->evaluator, $this->labels, $subject, $context);
    }
}
