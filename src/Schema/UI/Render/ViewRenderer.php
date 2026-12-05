<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Render;

use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\ViewDefinition;
use Devgeek\BeaconAdmin\Shared\Application\Port\ValueEvaluator;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionValues;
use Devgeek\BeaconAdmin\Shared\UI\Render\ValueScope;
use Twig\Environment;

/** @api */
final class ViewRenderer extends TemplateRenderer
{
    public function __construct(
        Environment $twig,
        DefinitionValues $values,
        ComponentRendering $rendering,
        private readonly ValueEvaluator $evaluator,
    ) {
        parent::__construct($twig, $values, $rendering);
    }

    #[\Override]
    public function supports(object $definition): bool
    {
        return $definition instanceof ViewDefinition;
    }

    #[\Override]
    protected function name(ComponentDefinition $definition): string
    {
        return 'View';
    }

    #[\Override]
    protected function template(ComponentDefinition $definition): string
    {
        return $definition instanceof ViewDefinition ? $definition->template : '';
    }

    /**
     * @return array<string, mixed>
     *
     * @throws \Throwable
     */
    #[\Override]
    protected function values(ComponentDefinition $definition, ValueScope $scope, EvaluationContext $context): array
    {
        $values = [];

        if ($definition instanceof ViewDefinition) {
            // @mago-expect analysis:mixed-assignment
            foreach ($definition->data as $name => $value) {
                $values[$name] = $this->evaluator->evaluate($value, $context);
            }
        }

        return $values;
    }
}
