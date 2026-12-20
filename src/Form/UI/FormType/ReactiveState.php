<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Form\UI\FormType;

use Devgeek\BeaconAdmin\Form\Domain\FieldDefinition;
use Devgeek\BeaconAdmin\Schema\Application\ComponentWalker;
use Devgeek\BeaconAdmin\Schema\Domain\PlacedComponent;
use Devgeek\BeaconAdmin\Schema\Domain\SchemaDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\StateTree;
use Symfony\Component\Form\FormInterface;

final class ReactiveState
{
    // @mago-expect analysis:excess-template-parameter
    /**
     * @param array<array-key,mixed>          $initial
     * @param array<array-key,mixed>          $input
     * @param \Closure():FormInterface<mixed> $build
     *
     * @throws \Throwable
     */
    public static function resolve(SchemaDefinition $schema, array $initial, array $input, \Closure $build): ?StateTree
    {
        $drivers = array_filter(
            new ComponentWalker()->walk($schema),
            static fn (PlacedComponent $node): bool => (
                $node->definition instanceof FieldDefinition
                && null !== $node->definition->debounce
            )
        );
        if ([] === $drivers) {
            return null;
        }
        $preview = $build();
        $preview->submit($input, clearMissing: false);
        $state = new StateTree($initial);
        foreach ($drivers as $node) {
            if (null === $node->statePath) {
                continue;
            }
            $control = $preview;
            foreach ($node->statePath->segments() as $segment) {
                if (!$control->has($segment)) {
                    continue 2;
                }
                $control = $control->get($segment);
            }
            if ($control->isSubmitted() && $control->isSynchronized() && !$control->isDisabled()) {
                $state = $state->with($node->statePath, $control->getData());
            }
        }

        return $state;
    }
}
