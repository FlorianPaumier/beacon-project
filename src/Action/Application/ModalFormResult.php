<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Action\Application;

/** @api */
final readonly class ModalFormResult
{
    /**
     * @param array<string, mixed>        $data
     * @param array<string, list<string>> $errors
     */
    public function __construct(
        public array $data = [],
        public array $errors = []
    ) {
    }
}
