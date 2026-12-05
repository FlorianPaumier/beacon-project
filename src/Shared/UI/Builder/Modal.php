<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Builder;

use Devgeek\BeaconAdmin\Shared\Domain\Label;
use Devgeek\BeaconAdmin\Shared\Domain\ModalDefinition;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns\CanSetLabel;

/**
 * label() is the text of the button that opens the modal. The content comes from a Twig template.
 *
 * @api
 *
 * @phpstan-consistent-constructor
 */
class Modal extends ComponentBuilder
{
    use CanSetLabel;

    private Label|\Closure|null $heading = null;

    private bool|\Closure $slideOver = false;

    private ?string $template = null;

    /** @var array<string, bool|float|int|string|null> */
    private array $templateContext = [];

    protected function __construct(
        private readonly string $name,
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
                throw new \InvalidArgumentException(\sprintf('Modal "%s": template context "%s" must be a scalar or null, got %s.', $this->name, $name, get_debug_type($value)));
            }
        }

        // @mago-expect analysis:redundant-docblock-type
        /** @var array<string, bool|float|int|string|null> $scalars */
        $scalars = $context;
        $this->template = $template;
        $this->templateContext = $scalars;

        return $this;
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
        );
    }
}
