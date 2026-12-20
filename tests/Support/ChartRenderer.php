<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Support;

use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\UI\Render\TemplateRenderer;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\UI\Render\ValueScope;

/** What a host writes to render its definition: a template, and the values it needs. */
final class ChartRenderer extends TemplateRenderer
{
    #[\Override]
    public function supports(object $definition): bool
    {
        return $definition instanceof ChartDefinition;
    }

    #[\Override]
    protected function template(ComponentDefinition $definition): string
    {
        return 'chart.html.twig';
    }

    #[\Override]
    protected function name(ComponentDefinition $definition): string
    {
        return 'Chart';
    }

    /**
     * @return array<string, mixed>
     *
     * @throws \Throwable
     */
    #[\Override]
    protected function values(ComponentDefinition $definition, ValueScope $scope, EvaluationContext $context): array
    {
        return [
            'heading' => $definition instanceof ChartDefinition
                ? $scope->nullableString('heading', $definition->heading)
                : null,
        ];
    }
}
