<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Render;

use Devgeek\BeaconAdmin\Schema\Domain\FlexDefinition;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionRenderer;
use Twig\Environment;

/** @api */
final readonly class FlexRenderer implements DefinitionRenderer
{
    public function __construct(
        private Environment $twig,
        private ComponentRendering $rendering
    ) {
    }

    #[\Override]
    public function supports(object $definition): bool
    {
        return $definition instanceof FlexDefinition;
    }

    /** @throws \Throwable */
    #[\Override]
    public function render(object $definition, EvaluationContext $context): string
    {
        if (!$definition instanceof FlexDefinition) {
            throw new \InvalidArgumentException(\sprintf('%s cannot render %s.', self::class, $definition::class));
        }

        $path = $this->rendering->path($definition);

        if ($this->rendering->isHidden($definition, \sprintf('Flex "%s"', $path->value), $context)) {
            return '';
        }

        $slots = $definition->slots();

        return $this->twig->render('@BeaconAdmin/render/flex.html.twig', [
            'id' => $path->htmlId(),
            'from' => $definition->from->value,
            'body' => $this->rendering->children(
                [...$slots->header, ...$slots->default, ...$slots->footer],
                $path,
                $this->rendering->level(),
                $context,
                flex: true
            ),
        ]);
    }
}
