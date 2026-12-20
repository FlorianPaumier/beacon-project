<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns;

use Devgeek\BeaconAdmin\Schema\Domain\ClientCondition;
use Devgeek\BeaconAdmin\Schema\Domain\Operation;
use Devgeek\BeaconAdmin\Schema\Domain\Visibility;

/**
 * Hiding by value, closure, operation, state or browser rule. Hidden wins over visible.
 * Hiding is not authorization: check an Authorizer in the use case too.
 *
 * @api
 */
trait CanBeHidden
{
    private bool|\Closure $hidden = false;

    private bool|\Closure $visible = true;

    /** @var list<Operation> */
    private array $hiddenOn = [];

    /** @var list<Operation> */
    private array $visibleOn = [];

    /** @var list<string> */
    private array $whenTruthy = [];

    /** @var list<string> */
    private array $whenFalsy = [];

    private bool $hiddenWhenAllChildrenHidden = false;

    private ?ClientCondition $browserCondition = null;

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

    /** Hidden whenever the schema's operation is one of these. */
    public function hiddenOn(Operation ...$operations): static
    {
        $this->hiddenOn = array_values($operations);

        return $this;
    }

    /** Shown only while the schema's operation is one of these. Without an operation it is hidden. */
    public function visibleOn(Operation ...$operations): static
    {
        $this->visibleOn = array_values($operations);

        return $this;
    }

    /** Shown only while every listed state path is truthy (PHP truthiness: "0", "", [] and null are not). */
    public function whenTruthy(string ...$paths): static
    {
        $this->whenTruthy = array_values($paths);

        return $this;
    }

    /** Shown only while every listed state path is falsy. */
    public function whenFalsy(string ...$paths): static
    {
        $this->whenFalsy = array_values($paths);

        return $this;
    }

    /**
     * Moves the component on screen without a round trip, while the field at the path matches. Give exactly one
     * of equals or in; see visibleInBrowserWhenTruthy() and visibleInBrowserWhenFalsy() for the others.
     * It is cosmetic: the server still validates and reads the field, so add a server condition when that matters.
     *
     * @param list<string|int|float|bool>|null $in
     *
     * @throws \InvalidArgumentException
     */
    public function visibleInBrowserWhen(
        string $path,
        string|int|float|bool|null $equals = null,
        ?array $in = null
    ): static {
        if ((null === $equals) === (null === $in)) {
            throw new \InvalidArgumentException('visibleInBrowserWhen() takes exactly one of equals or in.');
        }

        $this->browserCondition = null === $equals
            ? ClientCondition::in($path, $in ?? [])
            : ClientCondition::equals($path, $equals);

        return $this;
    }

    /**
     * Shown in the browser while the field at the path is truthy: not empty, not "0", not unchecked.
     *
     * @throws \InvalidArgumentException
     */
    public function visibleInBrowserWhenTruthy(string $path): static
    {
        $this->browserCondition = ClientCondition::truthy($path);

        return $this;
    }

    /**
     * Shown in the browser while the field at the path is falsy.
     *
     * @throws \InvalidArgumentException
     */
    public function visibleInBrowserWhenFalsy(string $path): static
    {
        $this->browserCondition = ClientCondition::falsy($path);

        return $this;
    }

    /** Hidden when it has no visible child, none at all included. For layouts. */
    public function hiddenWhenAllChildComponentsHidden(bool $condition = true): static
    {
        $this->hiddenWhenAllChildrenHidden = $condition;

        return $this;
    }

    public function isHidden(): bool|\Closure
    {
        return $this->hidden;
    }

    public function isVisible(): bool|\Closure
    {
        return $this->visible;
    }

    protected function toVisibility(): Visibility
    {
        return new Visibility(
            hidden: $this->hidden,
            visible: $this->visible,
            hiddenOn: $this->hiddenOn,
            visibleOn: $this->visibleOn,
            whenTruthy: $this->whenTruthy,
            whenFalsy: $this->whenFalsy,
            hiddenWhenAllChildrenHidden: $this->hiddenWhenAllChildrenHidden,
            browser: $this->browserCondition
        );
    }
}
