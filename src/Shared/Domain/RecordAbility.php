<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Domain;

/** @api */
enum RecordAbility: string implements Ability
{
    case ViewAny = 'view_any';
    case View = 'view';
    case Create = 'create';
    case Update = 'update';
    case Delete = 'delete';
    case DeleteAny = 'delete_any';
    case Restore = 'restore';
    case RestoreAny = 'restore_any';
    case ForceDelete = 'force_delete';
    case ForceDeleteAny = 'force_delete_any';
    case Reorder = 'reorder';
    case Replicate = 'replicate';
    case Import = 'import';
    case Export = 'export';

    #[\Override]
    public function attribute(): string
    {
        return 'beacon.record.'.$this->value;
    }
}
