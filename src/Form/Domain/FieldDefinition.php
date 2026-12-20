<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Form\Domain;

use Devgeek\BeaconAdmin\Schema\Domain\ChildSlots;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\Disableable;
use Devgeek\BeaconAdmin\Schema\Domain\Disablement;
use Devgeek\BeaconAdmin\Schema\Domain\GridPlacement;
use Devgeek\BeaconAdmin\Schema\Domain\Placeable;
use Devgeek\BeaconAdmin\Schema\Domain\StatePath;
use Devgeek\BeaconAdmin\Schema\Domain\Visibility;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;

final readonly class FieldDefinition implements ComponentDefinition, Disableable, Placeable
{
    /**
     * @param array<string, string|int> $choices
     * @param list<FieldDefinition>     $row
     */
    // @mago-expect lint:excessive-parameter-list
    public function __construct(
        public ComponentKey $key,
        public FieldKind $kind,
        public string $label,
        public bool $required,
        public Visibility $visibility,
        public Disablement $disablement,
        public array $choices,
        public ?string $dependsOn,
        public ?\Closure $dependentChoices,
        public array $row,
        private GridPlacement $placement,
        public ?string $help,
        public mixed $default,
        public ?\Closure $rule,
        public ?string $editor,
        public ?UploadTarget $upload,
        public ?int $debounce,
        public ?Relationship $relationship = null
    ) {
    }

    #[\Override]
    public function placement(): GridPlacement
    {
        return $this->placement;
    }

    #[\Override]
    public function key(): ComponentKey
    {
        return $this->key;
    }

    /** @throws \InvalidArgumentException */
    #[\Override]
    public function statePath(): StatePath
    {
        return StatePath::parse($this->key->value);
    }

    #[\Override]
    public function visibility(): Visibility
    {
        return $this->visibility;
    }

    #[\Override]
    public function disablement(): Disablement
    {
        return $this->disablement;
    }

    #[\Override]
    public function slots(): ChildSlots
    {
        return new ChildSlots();
    }
}
