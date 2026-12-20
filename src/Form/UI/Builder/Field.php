<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Form\UI\Builder;

use Devgeek\BeaconAdmin\Form\Domain\FieldDefinition;
use Devgeek\BeaconAdmin\Form\Domain\FieldKind;
use Devgeek\BeaconAdmin\Form\Domain\Relationship;
use Devgeek\BeaconAdmin\Form\Domain\UploadTarget;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Component;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\HasPlacement;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;

/** @phpstan-consistent-constructor */
class Field extends Component
{
    use HasPlacement;

    protected const ?string EDITOR = null;
    protected const FieldKind KIND = FieldKind::Text;

    private ?int $debounce = null;
    private mixed $default = null;
    private ?\Closure $rule = null;
    private ?string $help = null;
    private ?string $label = null;
    private bool $required = false;
    /** @var array<string, string|int> */
    protected array $choices = [];
    protected ?string $dependsOn = null;
    protected ?\Closure $dependentChoices = null;
    /** @var list<Field> */
    protected array $row = [];

    /** @throws \InvalidArgumentException */
    public static function make(string $name): static
    {
        $field = new static();
        $field->setUp();

        return $field->key($name);
    }

    public function label(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    /** @throws \InvalidArgumentException */
    public function reactive(int $debounce = 300): static
    {
        if ($debounce < 0 || $debounce > 5000) {
            throw new \InvalidArgumentException('Use a debounce between 0 and 5000 milliseconds.');
        }
        $this->debounce = $debounce;

        return $this;
    }

    protected function relationshipTarget(): ?Relationship
    {
        return null;
    }

    protected function uploadTarget(): ?UploadTarget
    {
        return null;
    }

    public function default(mixed $value): static
    {
        $this->default = $value;

        return $this;
    }

    /** @param \Closure(mixed):?string $rule */
    public function validate(\Closure $rule): static
    {
        $this->rule = $rule;

        return $this;
    }

    public function readOnly(): static
    {
        return $this->disabled();
    }

    public function help(string $help): static
    {
        $this->help = $help;

        return $this;
    }

    public function required(bool $required = true): static
    {
        $this->required = $required;

        return $this;
    }

    #[\Override]
    public function toDefinition(?ComponentKey $fallbackKey = null): FieldDefinition
    {
        $key = $this->resolveKey($fallbackKey);

        return new FieldDefinition(
            $key,
            static::KIND,
            $this->label ?? ucfirst(str_replace(['-', '_'], replace: ' ', subject: $key->value)),
            $this->required,
            $this->toVisibility(),
            $this->toDisablement(),
            $this->choices,
            $this->dependsOn,
            $this->dependentChoices,
            array_map(
                /** @throws \InvalidArgumentException */
                static fn (
                    Field $field
                ): FieldDefinition => $field->toDefinition(),
                $this->row
            ),
            $this->getPlacement(),
            $this->help,
            match (static::KIND) {
                FieldKind::Password => null,
                default => $this->default
            },
            $this->rule,
            static::EDITOR,
            $this->uploadTarget(),
            $this->debounce,
            $this->relationshipTarget()
        );
    }
}
