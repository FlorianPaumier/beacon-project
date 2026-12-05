<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Render;

use Devgeek\BeaconAdmin\Shared\Domain\AbilityReference;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\Domain\ModalDefinition;
use Twig\Environment;

/**
 * Renders the closed modal with its opening button. Description, width and
 * close behaviour are not supported by the 0.2 component yet.
 *
 * @api
 */
final readonly class ModalRenderer implements DefinitionRenderer
{
    public function __construct(
        private Environment $twig,
        private DefinitionValues $values,
    ) {
    }

    #[\Override]
    public function supports(object $definition): bool
    {
        return $definition instanceof ModalDefinition;
    }

    /**
     * @throws \InvalidArgumentException
     * @throws \Throwable
     */
    #[\Override]
    public function render(object $definition, EvaluationContext $context): string
    {
        if (!$definition instanceof ModalDefinition) {
            throw new \InvalidArgumentException(\sprintf('%s cannot render %s.', self::class, $definition::class));
        }

        $scope = $this->values->scope(\sprintf('Modal "%s"', $definition->key->value ?? $definition->name), $context);

        return $this->twig->render('@BeaconAdmin/render/modal.html.twig', [
            'name' => $definition->name,
            'heading' => $scope->label('heading', $definition->heading) ?? '',
            'label' => $scope->label('label', $definition->label),
            'slideOver' => $scope->bool('slideOver', $definition->slideOver),
            'template' => $definition->template,
            'templateContext' => $definition->templateContext,
            'ability' => null === $definition->ability ? null : AbilityReference::encode($definition->ability),
            'subject' => $definition->subject,
        ]);
    }
}
