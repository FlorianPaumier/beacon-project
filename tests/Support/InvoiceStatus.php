<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Support;

use Devgeek\BeaconAdmin\Shared\Domain\Color;
use Devgeek\BeaconAdmin\Shared\Domain\Contract\HasColor;
use Devgeek\BeaconAdmin\Shared\Domain\Contract\HasDescription;
use Devgeek\BeaconAdmin\Shared\Domain\Contract\HasIcon;
use Devgeek\BeaconAdmin\Shared\Domain\Contract\HasLabel;
use Devgeek\BeaconAdmin\Shared\Domain\Label;

/** @internal */
enum InvoiceStatus: string implements HasLabel, HasColor, HasIcon, HasDescription
{
    case Draft = 'draft';
    case Paid = 'paid';
    case Void = 'void';

    #[\Override]
    public function getLabel(): Label|string|null
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Paid => Label::trans('invoice.status.paid', domain: 'messages'),
            self::Void => null,
        };
    }

    #[\Override]
    public function getColor(): Color|string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Paid => Color::Success,
            self::Void => 'mauve',
        };
    }

    #[\Override]
    public function getIcon(): ?string
    {
        return self::Paid === $this ? 'heroicons:check' : null;
    }

    #[\Override]
    public function getDescription(): ?string
    {
        return self::Paid === $this ? 'Settled' : null;
    }
}
