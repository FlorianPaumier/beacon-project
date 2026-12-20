<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Action\UI\Builder;

use Devgeek\BeaconAdmin\Action\Domain\ActionDefinition;
use Devgeek\BeaconAdmin\Action\Domain\ModalDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\Visibility;
use Devgeek\BeaconAdmin\Schema\UI\Builder\DefinesComponent;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Schema;
use Devgeek\BeaconAdmin\Shared\Domain\Ability;
use Devgeek\BeaconAdmin\Shared\Domain\Color;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\Domain\Label;
use Devgeek\BeaconAdmin\Shared\Domain\Width;
use Devgeek\BeaconAdmin\Shared\UI\Builder\ComponentBuilder;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns\CanSetLabel;

/**
 * @api
 *
 * @phpstan-consistent-constructor
 */
// @mago-expect lint:too-many-properties
class Action extends ComponentBuilder implements DefinesComponent
{
    use CanSetLabel;

    private ?Ability $ability = null;
    private ?\Closure $handler = null;
    private Color $color = Color::Primary;
    private bool|\Closure $hidden = false;
    private bool|\Closure $visible = true;
    private bool|\Closure $disabled = false;
    private bool $recordRequired = false;
    private bool $confirmation = false;
    private bool $slideOver = false;
    private bool $readOnly = false;
    private ?Width $modalWidth = null;
    private Label|\Closure|null $modalHeading = null;
    private Label|\Closure|null $modalDescription = null;
    private ?\Closure $fill = null;
    private ?string $template = null;
    private ?Label $successNotification = null;

    /** @var list<DefinesComponent> */
    private array $components = [];

    /** @throws \InvalidArgumentException */
    public static function make(string $name): static
    {
        $builder = new static();
        $builder->setUp();

        return $builder->key($name);
    }

    public function authorize(Ability $ability): static
    {
        $this->ability = $ability;

        return $this;
    }

    public function action(\Closure $handler): static
    {
        $this->handler = $handler;

        return $this;
    }

    /** @throws \ValueError */
    public function color(Color|string $color): static
    {
        $this->color = \is_string($color) ? Color::from($color) : $color;

        return $this;
    }

    public function hidden(bool|\Closure $condition = true): static
    {
        $this->hidden = $condition;

        return $this;
    }

    public function visible(bool|\Closure $condition = true): static
    {
        $this->visible = $condition;

        return $this;
    }

    public function disabled(bool|\Closure $condition = true): static
    {
        $this->disabled = $condition;

        return $this;
    }

    public function recordRequired(bool $condition = true): static
    {
        $this->recordRequired = $condition;

        return $this;
    }

    public function requiresConfirmation(bool $condition = true): static
    {
        $this->confirmation = $condition;

        return $this;
    }

    public function modalHeading(Label|string|\Closure|null $heading): static
    {
        $this->modalHeading = \is_string($heading) ? Label::literal($heading) : $heading;

        return $this;
    }

    public function modalDescription(Label|string|\Closure|null $description): static
    {
        $this->modalDescription = \is_string($description) ? Label::literal($description) : $description;

        return $this;
    }

    public function slideOver(bool $condition = true): static
    {
        $this->slideOver = $condition;

        return $this;
    }

    public function modalWidth(?Width $width): static
    {
        $this->modalWidth = $width;

        return $this;
    }

    /** @param list<DefinesComponent> $components */
    public function schema(array $components): static
    {
        $this->components = $components;

        return $this;
    }

    public function fillForm(\Closure $fill): static
    {
        $this->fill = $fill;

        return $this;
    }

    public function disabledSchema(bool $condition = true): static
    {
        $this->readOnly = $condition;

        return $this;
    }

    public function modalFormTemplate(?string $template): static
    {
        $this->template = $template;

        return $this;
    }

    public function successNotificationTitle(Label|string $title): static
    {
        $this->successNotification = \is_string($title) ? Label::literal($title) : $title;

        return $this;
    }

    #[\Override]
    public function getKeyPrefix(): string
    {
        return 'action';
    }

    /** @throws \LogicException */
    #[\Override]
    public function toDefinition(?ComponentKey $fallbackKey = null): ActionDefinition
    {
        $key = $this->getKey() ?? $fallbackKey ?? throw new \LogicException('An action must have a name.');
        $ability = $this->ability ?? throw new \LogicException(\sprintf(
            'Action "%s" must declare an ability.',
            $key->value
        ));
        $handler = $this->handler ?? throw new \LogicException(\sprintf(
            'Action "%s" must declare a handler.',
            $key->value
        ));

        return new ActionDefinition(
            $key,
            $ability,
            $handler,
            $this->getLabel(),
            $this->color,
            new Visibility(hidden: $this->hidden, visible: $this->visible),
            $this->disabled,
            $this->recordRequired,
            $this->modalDefinition(),
            $this->successNotification
        );
    }

    /**
     * @throws \Devgeek\BeaconAdmin\Schema\Domain\DuplicateComponentKey
     * @throws \InvalidArgumentException
     */
    // @mago-expect lint:halstead
    private function modalDefinition(): ?ModalDefinition
    {
        if (
            !$this->confirmation
            && null === $this->modalHeading
            && null === $this->modalDescription
            && [] === $this->components
        ) {
            return null;
        }

        return new ModalDefinition(
            Schema::make()->components($this->components)->toDefinition()->components,
            heading: $this->modalHeading,
            description: $this->modalDescription,
            fill: $this->fill,
            template: $this->template,
            width: $this->modalWidth,
            slideOver: $this->slideOver,
            readOnly: $this->readOnly
        );
    }
}
