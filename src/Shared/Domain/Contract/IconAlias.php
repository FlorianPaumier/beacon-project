<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Domain\Contract;

use Devgeek\BeaconAdmin\Shared\Domain\Icon;

/**
 * A built-in icon position, such as the close button of a modal. Each context declares its own enum.
 *
 * @api
 */
interface IconAlias
{
    /** Unique and stable, such as `shared.modal.close`. It is the key of the `beacon_admin.icons` setting. */
    public function getKey(): string;

    public function getDefault(): Icon;
}
