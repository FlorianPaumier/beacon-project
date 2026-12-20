<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns;

use Devgeek\BeaconAdmin\Schema\Domain\Disablement;
use Devgeek\BeaconAdmin\Schema\Domain\Operation;

/**
 * A disabled component shows its value but accepts none; its descendants are disabled with it.
 * Disabling is not authorization: check an Authorizer in the use case too.
 *
 * @api
 */
trait CanBeDisabled
{
    private bool|\Closure $disabled = false;

    /** @var list<Operation> */
    private array $disabledOn = [];

    public function disabled(bool|\Closure $condition = true): static
    {
        $this->disabled = $condition;

        return $this;
    }

    /** Disabled whenever the schema's operation is one of these. */
    public function disabledOn(Operation ...$operations): static
    {
        $this->disabledOn = array_values($operations);

        return $this;
    }

    public function isDisabled(): bool|\Closure
    {
        return $this->disabled;
    }

    protected function toDisablement(): Disablement
    {
        return new Disablement($this->disabled, $this->disabledOn);
    }
}
