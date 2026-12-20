<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Builder;

use Devgeek\BeaconAdmin\Shared\Domain\Ability;
use Devgeek\BeaconAdmin\Shared\Domain\AbilityReference;
use Devgeek\BeaconAdmin\Shared\Domain\Label;
use Devgeek\BeaconAdmin\Shared\Domain\ModalDefinition;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns\CanSetLabel;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns\CanSetWidth;

/**
 * label() is the text of the button that opens the modal. The content comes from a Twig template.
 *
 * @api
 *
 * @phpstan-consistent-constructor
 */
// @mago-expect lint:too-many-properties
class Modal extends ComponentBuilder
{
    use CanSetLabel;
    use CanSetWidth;

    private Label|\Closure|null $heading = null;

    private Label|\Closure|null $description = null;

    private bool|\Closure $slideOver = false;

    private bool|\Closure $alert = false;

    private bool|\Closure $closeButton = true;

    private bool|\Closure $closeByClickingAway = true;

    private bool|\Closure $closeByEscaping = true;

    private ?string $template = null;

    /** @var array<string, bool|float|int|string|null> */
    private array $templateContext = [];

    private ?Ability $ability = null;

    private ?string $subject = null;

    protected function __construct(
        private readonly string $name
    ) {
        parent::__construct();
    }

    public static function make(string $name): static
    {
        $builder = new static($name);
        $builder->setUp();

        return $builder;
    }

    /** A plain string is literal, like label(). */
    public function heading(Label|string|\Closure|null $heading): static
    {
        $this->heading = \is_string($heading) ? Label::literal($heading) : $heading;

        return $this;
    }

    /** Text under the heading, linked to the dialog with aria-describedby. A plain string is literal. */
    public function description(Label|string|\Closure|null $description): static
    {
        $this->description = \is_string($description) ? Label::literal($description) : $description;

        return $this;
    }

    /** An alert dialog (role alertdialog): for a message that needs an answer. */
    public function alert(bool|\Closure $condition = true): static
    {
        $this->alert = $condition;

        return $this;
    }

    /** Shows the close button. Without it, Escape and a click outside still close the modal unless turned off. */
    public function closeButton(bool|\Closure $condition = true): static
    {
        $this->closeButton = $condition;

        return $this;
    }

    public function closeByClickingAway(bool|\Closure $condition = true): static
    {
        $this->closeByClickingAway = $condition;

        return $this;
    }

    public function closeByEscaping(bool|\Closure $condition = true): static
    {
        $this->closeByEscaping = $condition;

        return $this;
    }

    public function slideOver(bool|\Closure $condition = true): static
    {
        $this->slideOver = $condition;

        return $this;
    }

    /**
     * The Twig template shown in the modal, chosen by the developer. It must check permissions itself.
     *
     * @param array<string, mixed> $context scalar or null values given to the template
     *
     * @throws \InvalidArgumentException when a context value is not a scalar or null
     */
    public function template(?string $template, array $context = []): static
    {
        // @mago-expect analysis:mixed-assignment
        foreach ($context as $name => $value) {
            if (null !== $value && !\is_scalar($value)) {
                throw new \InvalidArgumentException(\sprintf(
                    'Modal "%s": template context "%s" must be a scalar or null, got %s.',
                    $this->name,
                    $name,
                    get_debug_type($value)
                ));
            }
        }

        // @mago-expect analysis:redundant-docblock-type
        /** @var array<string, bool|float|int|string|null> $scalars */
        $scalars = $context;
        $this->template = $template;
        $this->templateContext = $scalars;

        return $this;
    }

    /**
     * Require an ability, checked on the server each time the modal renders, opens or acts.
     * The subject is an identifier string or null, never an object: it travels through the browser.
     *
     * @throws \InvalidArgumentException when the ability is not an enum case
     */
    public function authorize(?Ability $ability, ?string $subject = null): static
    {
        if (null !== $ability) {
            AbilityReference::encode($ability);
        }

        $this->ability = $ability;
        $this->subject = $subject;

        return $this;
    }

    public function getAbility(): ?Ability
    {
        return $this->ability;
    }

    public function getSubject(): ?string
    {
        return $this->subject;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getHeading(): Label|\Closure|null
    {
        return $this->heading;
    }

    public function isSlideOver(): bool|\Closure
    {
        return $this->slideOver;
    }

    public function getDescription(): Label|\Closure|null
    {
        return $this->description;
    }

    public function isAlert(): bool|\Closure
    {
        return $this->alert;
    }

    public function hasCloseButton(): bool|\Closure
    {
        return $this->closeButton;
    }

    public function isClosedByClickingAway(): bool|\Closure
    {
        return $this->closeByClickingAway;
    }

    public function isClosedByEscaping(): bool|\Closure
    {
        return $this->closeByEscaping;
    }

    public function getTemplate(): ?string
    {
        return $this->template;
    }

    public function toDefinition(): ModalDefinition
    {
        return new ModalDefinition(
            name: $this->name,
            key: $this->getKey(),
            heading: $this->heading,
            label: $this->getLabel(),
            slideOver: $this->slideOver,
            template: $this->template,
            templateContext: $this->templateContext,
            ability: $this->ability,
            subject: $this->subject,
            description: $this->description,
            width: $this->getWidth(),
            alert: $this->alert,
            closeButton: $this->closeButton,
            closeByClickingAway: $this->closeByClickingAway,
            closeByEscaping: $this->closeByEscaping
        );
    }
}
