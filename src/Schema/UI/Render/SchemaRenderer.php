<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Render;

use Devgeek\BeaconAdmin\Schema\Application\KeyCollisionGuard;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentPath;
use Devgeek\BeaconAdmin\Schema\Domain\SchemaDefinition;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionRenderer;
use Twig\Environment;

/** @api */
final readonly class SchemaRenderer implements DefinitionRenderer
{
    public function __construct(
        private Environment $twig,
        private ComponentRendering $rendering,
        private KeyCollisionGuard $guard = new KeyCollisionGuard()
    ) {
    }

    #[\Override]
    public function supports(object $definition): bool
    {
        return $definition instanceof SchemaDefinition;
    }

    /** @throws \Throwable */
    #[\Override]
    public function render(object $definition, EvaluationContext $context): string
    {
        if (!$definition instanceof SchemaDefinition) {
            throw new \InvalidArgumentException(\sprintf('%s cannot render %s.', self::class, $definition::class));
        }

        $this->guard->assertUnique($definition);

        return $this->twig->render('@BeaconAdmin/render/schema.html.twig', [
            'body' => $this->rendering->within(
                $definition->statePath,
                /** @throws \Throwable */
                fn (): string => $this->rendering->children(
                    $definition->components,
                    ComponentPath::root(),
                    $definition->headingLevel,
                    $context
                )
            ),
        ]);
    }
}
