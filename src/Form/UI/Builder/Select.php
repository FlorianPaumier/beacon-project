<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Form\UI\Builder;

use Devgeek\BeaconAdmin\Form\Domain\FieldKind;
use Devgeek\BeaconAdmin\Form\Domain\Relationship;

class Select extends Field
{
    protected const FieldKind KIND = FieldKind::Select;

    private ?Relationship $relationship = null;

    #[\Override]
    protected function relationshipTarget(): ?Relationship
    {
        return $this->relationship;
    }

    public function relationship(Relationship $relationship): static
    {
        $this->relationship = $relationship;

        return $this;
    }

    /** @param array<string, string|int> $choices Explicit display label to stored value. */
    public function options(array $choices): static
    {
        $this->choices = $choices;

        return $this;
    }

    /** @param \Closure(mixed): array<string, string|int> $choices */
    public function dependsOn(string $field, \Closure $choices): static
    {
        $this->dependsOn = $field;
        $this->dependentChoices = $choices;

        return $this;
    }
}
