<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns;

use Devgeek\BeaconAdmin\Shared\Domain\Label;

/** @api */
trait CanBeCopied
{
    private bool|\Closure $copyable = false;

    private string|int|float|\Closure|null $copyableState = null;

    private Label|\Closure|null $copyMessage = null;

    private int|\Closure $copyMessageDuration = 2000;

    public function copyable(bool|\Closure $condition = true): static
    {
        $this->copyable = $condition;

        return $this;
    }

    /** The text put in the clipboard, when it differs from the one shown. */
    public function copyableState(string|int|float|\Closure|null $state): static
    {
        $this->copyableState = $state;

        return $this;
    }

    /** A plain string is literal: translation is explicit, through Label::trans(). */
    public function copyMessage(Label|string|\Closure|null $message): static
    {
        $this->copyMessage = \is_string($message) ? Label::literal($message) : $message;

        return $this;
    }

    /**
     * @param int|\Closure $milliseconds how long the message stays
     *
     * @throws \InvalidArgumentException when a number is below 1
     */
    public function copyMessageDuration(int|\Closure $milliseconds): static
    {
        if (\is_int($milliseconds) && $milliseconds < 1) {
            throw new \InvalidArgumentException(\sprintf(
                'The copy message duration must be at least 1 millisecond, got %d.',
                $milliseconds
            ));
        }

        $this->copyMessageDuration = $milliseconds;

        return $this;
    }

    public function isCopyable(): bool|\Closure
    {
        return $this->copyable;
    }

    public function getCopyableState(): string|int|float|\Closure|null
    {
        return $this->copyableState;
    }

    public function getCopyMessage(): Label|\Closure|null
    {
        return $this->copyMessage;
    }

    public function getCopyMessageDuration(): int|\Closure
    {
        return $this->copyMessageDuration;
    }
}
