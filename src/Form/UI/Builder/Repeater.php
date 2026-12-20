<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Form\UI\Builder;

use Devgeek\BeaconAdmin\Form\Domain\FieldKind;

class Repeater extends Field
{
    protected const FieldKind KIND = FieldKind::Repeater;

    /** @throws \InvalidArgumentException */
    public function schema(Field ...$fields): static
    {
        if (array_any($fields, static fn (Field $field): bool => $field instanceof self)) {
            throw new \InvalidArgumentException('Only one repeater level is supported.');
        }

        $this->row = array_values($fields);

        return $this;
    }
}
