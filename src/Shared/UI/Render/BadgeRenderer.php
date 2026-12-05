<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Render;

use Devgeek\BeaconAdmin\Shared\Domain\BadgeDefinition;
use Devgeek\BeaconAdmin\Shared\Domain\Color;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Twig\Environment;

/** @api */
final readonly class BadgeRenderer implements DefinitionRenderer
{
    public function __construct(
        private Environment $twig,
        private DefinitionValues $values,
    ) {
    }

    #[\Override]
    public function supports(object $definition): bool
    {
        return $definition instanceof BadgeDefinition;
    }

    /** @throws \Throwable */
    #[\Override]
    public function render(object $definition, EvaluationContext $context): string
    {
        if (!$definition instanceof BadgeDefinition) {
            throw new \InvalidArgumentException(\sprintf('%s cannot render %s.', self::class, $definition::class));
        }

        $scope = $this->values->scope(\sprintf('Badge "%s"', $definition->key->value ?? $definition->name), $context);

        return $this->twig->render('@BeaconAdmin/render/badge.html.twig', [
            'label' => $scope->label('label', $definition->label) ?? '',
            'color' => $scope->enum('color', Color::class, $definition->color),
        ]);
    }
}
