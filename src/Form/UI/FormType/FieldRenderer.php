<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Form\UI\FormType;

use Devgeek\BeaconAdmin\Form\Domain\FieldDefinition;
use Devgeek\BeaconAdmin\Schema\UI\Render\RenderTrail;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionRenderer;
use Symfony\Component\Form\FormView;
use Twig\Environment;

final readonly class FieldRenderer implements DefinitionRenderer
{
    public function __construct(
        private RenderTrail $trail,
        private Environment $twig
    ) {
    }

    #[\Override]
    public function supports(object $definition): bool
    {
        return $definition instanceof FieldDefinition;
    }

    /** @throws \Throwable */
    #[\Override]
    public function render(object $definition, EvaluationContext $context): string
    {
        $field = $context->typed(FormView::class);
        if (!$field instanceof FormView || !$definition instanceof FieldDefinition) {
            throw new \InvalidArgumentException('Fields require a form view.');
        }
        foreach ($this->trail->container()->segments() as $name) {
            $field = $field->children[$name] ?? null;
            if (null === $field) {
                return '';
            }
        }

        return $this->twig->render('@BeaconAdmin/form/field.html.twig', [
            'field' => $field,
            'upload' => $definition->upload,
            'debounce' => $definition->debounce,
        ]);
    }
}
