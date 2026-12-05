<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Builder;

use Devgeek\BeaconAdmin\Schema\Domain\ChildSlot;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\ViewDefinition;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\CanBeHidden;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\HasChildComponents;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\UI\Builder\ComponentBuilder;

/**
 * A one-off Twig template, without writing a component. The template receives "component"
 * (the definition), "id", "values" (the evaluated data) and "slots" (the rendered children).
 *
 * @phpstan-consistent-constructor
 *
 * @api
 */
class View extends ComponentBuilder implements DefinesComponent
{
    use CanBeHidden;
    use HasChildComponents;

    private string $template = '';

    /** @var array<string, mixed> */
    private array $data = [];

    /** @param array<string, mixed> $data values or closures */
    public static function make(string $template, array $data = []): static
    {
        $builder = new static();
        $builder->setUp();
        $builder->template = $template;

        return $builder->data($data);
    }

    /** @param array<string, mixed> $data values or closures */
    public function data(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    /** @param list<DefinesComponent> $components */
    public function schema(array $components): static
    {
        return $this->setChildComponents(ChildSlot::Default, $components);
    }

    public function getTemplate(): string
    {
        return $this->template;
    }

    /** @return array<string, mixed> */
    public function getData(): array
    {
        return $this->data;
    }

    #[\Override]
    public function getKeyPrefix(): string
    {
        return 'view';
    }

    /** @throws \InvalidArgumentException */
    #[\Override]
    public function toDefinition(?ComponentKey $fallbackKey = null): ComponentDefinition
    {
        return new ViewDefinition(
            key: $this->getKey() ?? $fallbackKey ?? new ComponentKey($this->getKeyPrefix()),
            template: $this->template,
            data: $this->data,
            slots: $this->compileChildSlots(),
            visibility: $this->toVisibility(),
        );
    }
}
