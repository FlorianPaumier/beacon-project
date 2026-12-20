<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Infolist\Domain;

enum EntryKind: string
{
    case Text = 'text';
    case Icon = 'icon';
    case Gallery = 'gallery';
    case Image = 'image';
    case Color = 'color';
    case KeyValue = 'key_value';
    case Repeatable = 'repeatable';
}
