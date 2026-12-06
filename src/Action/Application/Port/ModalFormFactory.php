<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Action\Application\Port;

use Devgeek\BeaconAdmin\Action\Application\ModalFormRequest;

/** @api */
interface ModalFormFactory
{
    public function create(ModalFormRequest $request): ModalForm;
}
