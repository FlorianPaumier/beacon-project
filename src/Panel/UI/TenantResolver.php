<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Panel\UI;

/** @api */
interface TenantResolver
{
    /** Check the current principal against a server-configured tenant key on every request. */
    public function allows(string $tenant): bool;
}
