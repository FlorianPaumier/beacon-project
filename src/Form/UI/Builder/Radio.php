<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Form\UI\Builder;

use Devgeek\BeaconAdmin\Form\Domain\FieldKind;

class Radio extends Select
{
    protected const FieldKind KIND = FieldKind::Radio;
}
