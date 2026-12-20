<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Action\Application\Port;

/** @internal */
interface ReactiveModalForm extends ModalForm
{
    /**
     * @param array<string,mixed> $input
     *
     * @return array<string,mixed>
     */
    public function synchronize(array $input): array;
}
