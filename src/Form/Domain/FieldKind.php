<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Form\Domain;

enum FieldKind
{
    case Text;
    case Email;
    case Integer;
    case Textarea;
    case Checkbox;
    case Select;
    case Radio;
    case Date;
    case Password;
    case Decimal;
    case Toggle;
    case CheckboxList;
    case MultiSelect;
    case SearchableSelect;
    case DateTime;
    case Time;
    case Color;
    case Hidden;
    case Tags;
    case Repeater;
}
