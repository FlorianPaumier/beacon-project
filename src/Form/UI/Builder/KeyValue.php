<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Form\UI\Builder;

class KeyValue extends Repeater
{
    /** @throws \InvalidArgumentException */
    #[\Override]
    public static function make(string $name): static
    {
        return parent::make($name)->schema(TextInput::make('key')->required(), TextInput::make('value'));
    }
}
