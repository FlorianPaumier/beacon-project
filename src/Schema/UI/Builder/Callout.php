<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Builder;

use Devgeek\BeaconAdmin\Schema\Domain\CalloutDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\CalloutRole;
use Devgeek\BeaconAdmin\Schema\Domain\CalloutStatus;
use Devgeek\BeaconAdmin\Schema\Domain\ChildSlot;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\CanBeHidden;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\HasChildComponents;
use Devgeek\BeaconAdmin\Shared\Domain\Color;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\Domain\Icon as IconValue;
use Devgeek\BeaconAdmin\Shared\Domain\Label;
use Devgeek\BeaconAdmin\Shared\UI\Builder\ComponentBuilder;

/**
 * A status block with a heading and a description. Its icon name is kept; showing it needs icon support.
 *
 * @phpstan-consistent-constructor
 *
 * @api
 */
class Callout extends ComponentBuilder implements DefinesComponent
{
    use CanBeHidden;
    use HasChildComponents;

    private Label|\Closure|null $heading = null;

    private Label|\Closure|null $description = null;

    private CalloutStatus|\Closure $status = CalloutStatus::Info;

    private Color|\Closure|null $color = null;

    private ?string $icon = null;

    private ?CalloutRole $role = null;

    public static function make(Label|string|\Closure|null $heading = null): static
    {
        $builder = new static();
        $builder->setUp();

        return $builder->heading($heading);
    }

    /** A plain string is literal: translation is explicit, through Label::trans(). */
    public function heading(Label|string|\Closure|null $heading): static
    {
        $this->heading = \is_string($heading) ? Label::literal($heading) : $heading;

        return $this;
    }

    public function description(Label|string|\Closure|null $description): static
    {
        $this->description = \is_string($description) ? Label::literal($description) : $description;

        return $this;
    }

    public function status(CalloutStatus|\Closure $status): static
    {
        $this->status = $status;

        return $this;
    }

    /**
     * Replaces the color of the status. A string must name a Color case.
     *
     * @throws \ValueError
     */
    public function color(Color|string|\Closure|null $color): static
    {
        $this->color = \is_string($color) ? Color::from($color) : $color;

        return $this;
    }

    /**
     * An icon name such as `heroicons:check`, drawn by the Shared `Icon` component.
     *
     * @throws \InvalidArgumentException on an invalid icon name
     */
    public function icon(?string $icon): static
    {
        $this->icon = null === $icon ? null : IconValue::named($icon)->name;

        return $this;
    }

    /**
     * Announces the callout to screen readers when it appears after the page loaded, such as after a
     * Live update: `status` (polite) or `alert` (at once). Leave it unset for a callout present at load.
     *
     * @throws \ValueError on a name that is neither "status" nor "alert"
     */
    public function role(CalloutRole|string|null $role): static
    {
        $this->role = \is_string($role) ? CalloutRole::from($role) : $role;

        return $this;
    }

    public function getRole(): ?CalloutRole
    {
        return $this->role;
    }

    /** @param list<DefinesComponent> $components */
    public function controls(array $components): static
    {
        return $this->setChildComponents(ChildSlot::Header, $components);
    }

    /** @param list<DefinesComponent> $components */
    public function footer(array $components): static
    {
        return $this->setChildComponents(ChildSlot::Footer, $components);
    }

    public function getHeading(): Label|\Closure|null
    {
        return $this->heading;
    }

    public function getDescription(): Label|\Closure|null
    {
        return $this->description;
    }

    public function getStatus(): CalloutStatus|\Closure
    {
        return $this->status;
    }

    public function getColor(): Color|\Closure|null
    {
        return $this->color;
    }

    public function getIcon(): ?string
    {
        return $this->icon;
    }

    #[\Override]
    public function getKeyPrefix(): string
    {
        return 'callout';
    }

    /** @throws \InvalidArgumentException */
    #[\Override]
    public function toDefinition(?ComponentKey $fallbackKey = null): ComponentDefinition
    {
        return new CalloutDefinition(
            key: $this->getKey() ?? $fallbackKey ?? new ComponentKey($this->getKeyPrefix()),
            heading: $this->heading,
            description: $this->description,
            status: $this->status,
            color: $this->color,
            icon: $this->icon,
            role: $this->role,
            slots: $this->compileChildSlots(),
            visibility: $this->toVisibility(),
        );
    }
}
