<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Render;

use Devgeek\BeaconAdmin\Schema\Domain\IconDefinition;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionRenderer;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionValues;
use Twig\Environment;

/**
 * Renders the frame of an icon and its accessible label. The glyph itself is not drawn yet:
 * the bundle has no icon support.
 *
 * @api
 */
final readonly class IconRenderer implements DefinitionRenderer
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
        return $definition instanceof IconDefinition;
    }

    /** @throws \Throwable */
    #[\Override]
    public function render(object $definition, EvaluationContext $context): string
    {
        if (!$definition instanceof IconDefinition) {
            throw new \InvalidArgumentException(\sprintf('%s cannot render %s.', self::class, $definition::class));
        }

        $path = $this->rendering->path($definition);
        $subject = \sprintf('Icon "%s"', $path->value);

        if ($this->rendering->isHidden($definition, $subject, $context)) {
            return '';
        }

        $label = $this->values->scope($subject, $context)->label('label', $definition->label);

        return $this->twig->render('@BeaconAdmin/render/icon.html.twig', [
            'id' => $path->htmlId(),
            'label' => '' === $label ? null : $label,
        ]);
    }
}
