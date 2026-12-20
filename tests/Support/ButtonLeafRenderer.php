<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Support;

use Devgeek\BeaconAdmin\Schema\UI\Render\ComponentRendering;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionRenderer;
use Devgeek\BeaconAdmin\Shared\UI\Twig\DefinitionExtension;

final readonly class ButtonLeafRenderer implements DefinitionRenderer
{
    public function __construct(
        private ComponentRendering $rendering,
        private DefinitionExtension $registry
    ) {
    }

    #[\Override]
    public function supports(object $definition): bool
    {
        return $definition instanceof ButtonLeaf;
    }

    /** @throws \Throwable */
    #[\Override]
    public function render(object $definition, EvaluationContext $context): string
    {
        if (!$definition instanceof ButtonLeaf) {
            return '';
        }

        $path = $this->rendering->path($definition);

        if ($this->rendering->isHidden($definition, \sprintf('ButtonLeaf "%s"', $path->value), $context)) {
            return '';
        }

        return
            '<span id="'
            .htmlspecialchars($path->htmlId())
            .'">'
            .$this->registry->render($definition->button, $context)
            .'</span>'
        ;
    }
}
