<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Form\UI\FormType;

use Devgeek\BeaconAdmin\Action\Application\ModalFormRequest;
use Devgeek\BeaconAdmin\Action\Application\Port\ModalForm;
use Devgeek\BeaconAdmin\Action\Application\Port\ModalFormFactory;
use Devgeek\BeaconAdmin\Schema\Domain\SchemaDefinition;

final readonly class SymfonyModalFormFactory implements ModalFormFactory
{
    public function __construct(
        private SchemaForm $compiler
    ) {
    }

    #[\Override]
    public function create(ModalFormRequest $request): ModalForm
    {
        return new SymfonyModalForm($this->compiler, $request, new SchemaDefinition($request->components));
    }
}
