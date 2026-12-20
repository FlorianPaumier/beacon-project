<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Infolist\Domain;

use Devgeek\BeaconAdmin\Schema\Domain\ChildSlots;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\StatePath;
use Devgeek\BeaconAdmin\Schema\Domain\Visibility;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\Domain\Label;

final readonly class EntryDefinition implements ComponentDefinition
{
    /**
     * @param list<ComponentDefinition>                               $entries
     * @param array{copy?:bool,url?:string|\Closure,template?:string} $options
     */
    // @mago-expect lint:excessive-parameter-list
    public function __construct(
        public ComponentKey $key,
        public EntryKind $kind,
        public StatePath $readPath,
        public Label $label,
        public Visibility $visibility,
        public mixed $state,
        public mixed $default,
        public string $placeholder,
        public ?\Closure $format,
        public bool $badge,
        public array $entries,
        public array $options = []
    ) {
    }

    #[\Override]
    public function key(): ComponentKey
    {
        return $this->key;
    }

    #[\Override]
    public function statePath(): ?StatePath
    {
        return null;
    }

    #[\Override]
    public function visibility(): Visibility
    {
        return $this->visibility;
    }

    #[\Override]
    public function slots(): ChildSlots
    {
        return new ChildSlots();
    }
}
