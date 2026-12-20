<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Panel\UI;

use Devgeek\BeaconAdmin\Shared\Domain\Ability;
use Devgeek\BeaconAdmin\Shared\Domain\RecordAbility;
use Devgeek\BeaconAdmin\Widget\UI\Widget;

/** @api */
final class Dashboard
{
    /** @var list<Widget> */
    private array $widgets = [];
    /** @var array<string,string> */
    private array $filters = [];
    private Ability $ability = RecordAbility::ViewAny;

    private function __construct(
        private readonly string $key,
        private readonly string $label
    ) {
    }

    public static function make(string $key, string $label): self
    {
        return new self($key, $label);
    }

    public function authorize(Ability $ability): self
    {
        $this->ability = $ability;

        return $this;
    }

    /** @param array<string,string> $filters */
    public function filters(array $filters): self
    {
        $this->filters = $filters;

        return $this;
    }

    public function widgets(Widget ...$widgets): self
    {
        $this->widgets = array_values($widgets);

        return $this;
    }

    /** @throws \InvalidArgumentException */
    public function toDefinition(): DashboardPage
    {
        $widgets = $this->widgets;
        usort($widgets, static fn (Widget $left, Widget $right): int => $left->layout->order <=> $right->layout->order);

        return new DashboardPage($this->key, $this->label, $this->ability, $widgets, $this->filters);
    }
}
