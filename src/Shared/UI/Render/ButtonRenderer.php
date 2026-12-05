<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Render;

use Devgeek\BeaconAdmin\Shared\Domain\ButtonDefinition;
use Devgeek\BeaconAdmin\Shared\Domain\Color;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\Domain\Size;
use Twig\Environment;

/** @api */
final readonly class ButtonRenderer implements DefinitionRenderer
{
    public function __construct(
        private Environment $twig,
        private DefinitionValues $values,
    ) {
    }

    #[\Override]
    public function supports(object $definition): bool
    {
        return $definition instanceof ButtonDefinition;
    }

    /** @throws \Throwable */
    #[\Override]
    public function render(object $definition, EvaluationContext $context): string
    {
        if (!$definition instanceof ButtonDefinition) {
            throw new \InvalidArgumentException(\sprintf('%s cannot render %s.', self::class, $definition::class));
        }

        $scope = $this->values->scope(\sprintf('Button "%s"', $definition->key->value ?? $definition->name), $context);

        return $this->twig->render('@BeaconAdmin/render/button.html.twig', [
            'label' => $scope->label('label', $definition->label) ?? '',
            'color' => $scope->enum('color', Color::class, $definition->color),
            'size' => $scope->enum('size', Size::class, $definition->size),
            'url' => $scope->nullableString('url', $definition->url),
            'outlined' => $scope->bool('outlined', $definition->outlined),
            'disabled' => $scope->bool('disabled', $definition->disabled),
        ]);
    }
}
