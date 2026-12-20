<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Twig;

use Devgeek\BeaconAdmin\Schema\Domain\ChildSlot;
use Devgeek\BeaconAdmin\Schema\Domain\ChildSlots;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Twig\Extension\AbstractExtension;
use Twig\Markup;
use Twig\TwigFunction;

/**
 * beacon_slot(component, 'name'): the rendered children of one slot of the component a template is
 * rendering. The name follows the rule of component keys. A slot nobody filled prints nothing.
 *
 * @api
 */
class SlotExtension extends AbstractExtension
{
    /** @return list<TwigFunction> */
    #[\Override]
    public function getFunctions(): array
    {
        return [new TwigFunction('beacon_slot', $this->slot(...), ['needs_context' => true])];
    }

    /**
     * @param array<string, mixed> $context the variables of the template
     *
     * @throws \InvalidArgumentException on an invalid name, or a component other than the one being rendered
     */
    public function slot(array $context, ComponentDefinition $component, string $name = 'default'): Markup
    {
        if (($context['component'] ?? null) !== $component) {
            throw new \InvalidArgumentException(
                'beacon_slot() prints the slots of the component being rendered: pass "component".'
            );
        }

        if (null === ChildSlot::tryFrom($name)) {
            ChildSlots::assertName($name);
        }

        // @mago-expect analysis:mixed-assignment
        $slots = $context['slots'] ?? [];
        // @mago-expect analysis:mixed-assignment
        $markup = \is_array($slots) ? $slots[$name] ?? null : null;

        return $markup instanceof Markup ? $markup : new Markup('', 'UTF-8');
    }
}
