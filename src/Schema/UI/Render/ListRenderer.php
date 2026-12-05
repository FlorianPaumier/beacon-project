<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Render;

use Devgeek\BeaconAdmin\Schema\Domain\ListDefinition;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionRenderer;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionValues;
use Twig\Environment;

/** @api */
final readonly class ListRenderer implements DefinitionRenderer
{
    public function __construct(
        private Environment $twig,
        private DefinitionValues $values,
        private ComponentRendering $rendering,
    ) {
    }

    #[\Override]
    public function supports(object $definition): bool
    {
        return $definition instanceof ListDefinition;
    }

    /** @throws \Throwable */
    #[\Override]
    public function render(object $definition, EvaluationContext $context): string
    {
        if (!$definition instanceof ListDefinition) {
            throw new \InvalidArgumentException(\sprintf('%s cannot render %s.', self::class, $definition::class));
        }

        $path = $this->rendering->path($definition);
        $subject = \sprintf('List "%s"', $path->value);

        if ($this->rendering->isHidden($definition, $subject, $context)) {
            return '';
        }

        $scope = $this->values->scope($subject, $context);
        $texts = [];

        foreach ($definition->items as $item) {
            $text = $scope->label('items', $item);

            if (null !== $text) {
                $texts[] = $text;
            }
        }

        $components = [];

        foreach ($definition->slots()->default as $child) {
            $html = $this->rendering->children([$child], $path, $this->rendering->level(), $context);

            // A hidden component leaves no empty bullet.
            if ('' !== $html) {
                $components[] = $this->rendering->fragment($html);
            }
        }

        if ([] === $texts && [] === $components) {
            return '';
        }

        return $this->twig->render('@BeaconAdmin/render/list.html.twig', [
            'id' => $path->htmlId(),
            'texts' => $texts,
            'components' => $components,
        ]);
    }
}
