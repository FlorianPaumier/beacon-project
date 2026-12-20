<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Twig;

use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionRenderer;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * bk_render(definition, context): renders a definition through the first renderer that supports it.
 *
 * @api
 */
class DefinitionExtension extends AbstractExtension
{
    /** @param iterable<DefinitionRenderer> $renderers */
    public function __construct(
        #[AutowireIterator('beacon_admin.definition_renderer')]
        private readonly iterable $renderers
    ) {
    }

    /** @return list<TwigFunction> */
    #[\Override]
    public function getFunctions(): array
    {
        // The renderers return markup built from escaped templates.
        return [new TwigFunction('bk_render', $this->render(...), ['is_safe' => ['html']])];
    }

    private function keyOf(object $definition): ?ComponentKey
    {
        // A public "key" property (Shared definitions) or a key() method (Schema's contract, which Shared cannot name).
        // @mago-expect analysis:mixed-assignment
        $key = get_object_vars($definition)['key'] ?? (method_exists($definition, 'key') ? $definition->key() : null);

        return $key instanceof ComponentKey ? $key : null;
    }

    /**
     * @throws \InvalidArgumentException when no renderer supports the definition
     * @throws \Throwable
     */
    public function render(object $definition, ?EvaluationContext $context = null): string
    {
        foreach ($this->renderers as $renderer) {
            if ($renderer->supports($definition)) {
                return $renderer->render($definition, $context ?? EvaluationContext::empty($this->keyOf($definition)));
            }
        }

        throw new \InvalidArgumentException(\sprintf(
            'No renderer for %s: tag one with "beacon_admin.definition_renderer".',
            $definition::class
        ));
    }
}
