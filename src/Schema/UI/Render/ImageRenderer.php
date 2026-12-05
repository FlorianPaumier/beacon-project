<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Render;

use Devgeek\BeaconAdmin\Schema\Domain\ImageDefinition;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionRenderer;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionValues;
use Devgeek\BeaconAdmin\Shared\UI\Render\InvalidDefinitionValue;
use Twig\Environment;

/** @api */
final readonly class ImageRenderer implements DefinitionRenderer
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
        return $definition instanceof ImageDefinition;
    }

    /** @throws \Throwable */
    #[\Override]
    public function render(object $definition, EvaluationContext $context): string
    {
        if (!$definition instanceof ImageDefinition) {
            throw new \InvalidArgumentException(\sprintf('%s cannot render %s.', self::class, $definition::class));
        }

        $path = $this->rendering->path($definition);
        $subject = \sprintf('Image "%s"', $path->value);

        if ($this->rendering->isHidden($definition, $subject, $context)) {
            return '';
        }

        $scope = $this->values->scope($subject, $context);
        $url = $scope->url('url', $definition->url);
        $alt = $scope->label('alt', $definition->alt);

        // An image source is a relative, http or https address: mailto and tel make no sense here.
        if (null === $url || '' === $url || 1 === preg_match('/^(mailto|tel):/i', $url)) {
            throw InvalidDefinitionValue::returned($subject, 'url', 'a relative, http or https URL', $url);
        }

        if (null === $alt || '' === $alt) {
            throw InvalidDefinitionValue::returned($subject, 'alt', 'a non-empty string', $alt);
        }

        return $this->twig->render('@BeaconAdmin/render/image.html.twig', [
            'id' => $path->htmlId(),
            'url' => $url,
            'alt' => $alt,
            'size' => $definition->size,
        ]);
    }
}
