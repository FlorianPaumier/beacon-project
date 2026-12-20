<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Action\Application\Port;

use Devgeek\BeaconAdmin\Action\Application\ModalFormResult;

/** @api */
interface ModalForm
{
    /** @param array<string, mixed> $input */
    public function submit(array $input): ModalFormResult;

    /**
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed> presentation data for the form template
     */
    public function renderData(array $input = []): array;

    /** @return array<string, mixed> Initial view values keyed by field name, for LiveComponent hydration. */
    public function viewValues(): array;
}
