<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Resource\Infrastructure;

use Doctrine\ORM\Mapping\ClassMetadata;

/** @internal */
final readonly class DoctrineFields
{
    public string $id;

    /**
     * @param ClassMetadata<object>  $metadata
     * @param non-empty-list<string> $fields
     *
     * @throws \Throwable
     */
    public function __construct(
        private ClassMetadata $metadata,
        private array $fields,
        string $titleField,
        ?string $routeKey
    ) {
        $primary = $this->metadata->getSingleIdentifierFieldName();
        $this->id = $routeKey ?? $primary;
        if ($this->id !== $primary && !($metadata->fieldMappings[$this->id]->unique ?? false)) {
            throw new \InvalidArgumentException('A custom route key must be a unique mapped field.');
        }
        if (!$this->metadata->hasField($this->id) || !in_array($titleField, $fields, strict: true)) {
            throw new \InvalidArgumentException('Choose one scalar identifier and a listed title field.');
        }
        foreach ($fields as $field) {
            if (!$this->metadata->hasField($field) || in_array($field, [$primary, $this->id], strict: true)) {
                throw new \InvalidArgumentException('Expected a mapped non-identifier field: '.$field);
            }
        }
    }

    /**
     * @return array<string,scalar|null>
     *
     * @throws \Throwable
     */
    public function data(object $record): array
    {
        $data = [];
        foreach ($this->fields as $name) {
            // @mago-expect analysis:mixed-assignment
            $value = $this->metadata->getFieldValue($record, $name);
            $data[$name] = match (true) {
                $value instanceof \BackedEnum => $value->value,
                $value instanceof \DateTimeInterface => $value->format(
                    in_array($this->metadata->getTypeOfField($name), ['date', 'date_immutable'], strict: true)
                        ? 'Y-m-d'
                        : 'Y-m-d H:i'
                ),
                null === $value, is_scalar($value) => $value,
                default => throw new \UnexpectedValueException('Unsupported field: '.$name)
            };
        }

        return $data;
    }

    public function set(object $entity, string $field, mixed $value): void
    {
        if (is_string($value)) {
            $value = match ($this->metadata->getTypeOfField($field)) {
                'date', 'datetime' => new \DateTime($value),
                'date_immutable', 'datetime_immutable' => new \DateTimeImmutable($value),
                default => $value
            };
        }
        $this->metadata->setFieldValue($entity, $field, $value);
    }

    /** @throws \Throwable */
    public function key(object $record): string
    {
        // @mago-expect analysis:mixed-assignment
        $key = $this->metadata->getFieldValue($record, $this->id);

        return is_string($key) || is_int($key)
            ? (string) $key
            : throw new \DomainException('Expected a scalar identifier.');
    }
}
