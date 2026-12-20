<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Infolist\UI\Render;

use Devgeek\BeaconAdmin\Infolist\Domain\InfolistDefinition;
use Devgeek\BeaconAdmin\Schema\Application\StateStore;
use Devgeek\BeaconAdmin\Schema\Domain\StateTree;
use Devgeek\BeaconAdmin\Shared\Application\Port\Authorizer;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionRenderer;
use Devgeek\BeaconAdmin\Shared\UI\Twig\DefinitionExtension;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final readonly class InfolistRenderer implements DefinitionRenderer
{
    public function __construct(
        private Authorizer $authorizer,
        private DefinitionExtension $registry
    ) {
    }

    #[\Override]
    public function supports(object $definition): bool
    {
        return $definition instanceof InfolistDefinition;
    }

    /**
     * @throws \InvalidArgumentException
     * @throws AccessDeniedHttpException
     * @throws \Throwable
     */
    #[\Override]
    public function render(object $definition, EvaluationContext $context): string
    {
        if (!$definition instanceof InfolistDefinition) {
            throw new \InvalidArgumentException('Expected an infolist definition.');
        }

        if (null !== $definition->record) {
            if (null === $definition->ability || !$this->authorizer->can($definition->ability, $definition->record)) {
                throw new AccessDeniedHttpException();
            }
            $context = $context->withTyped($definition->record)->withNamed('record', $definition->record);
        }

        $data = $definition->data instanceof \Closure ? ($definition->data)() : $definition->data;

        return $this->registry->render(
            $definition->schema,
            $context->withTyped(StateStore::from(new StateTree($data)))
        );
    }
}
