<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Form\UI\FormType;

use Devgeek\BeaconAdmin\Form\Domain\FieldDefinition;
use Devgeek\BeaconAdmin\Form\Domain\FieldKind;
use Devgeek\BeaconAdmin\Schema\Application\ComponentWalker;
use Devgeek\BeaconAdmin\Schema\Domain\SchemaDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\StateTree;

/** @internal */
final class PasswordState
{
    /**
     * @param array<string,mixed> $input
     *
     * @return array<string,mixed>
     *
     * @throws \InvalidArgumentException
     */
    public static function clear(SchemaDefinition $schema, array $input): array
    {
        $state = new StateTree($input);
        foreach (new ComponentWalker()->walk($schema) as $node) {
            $field = $node->definition;
            $path = $node->statePath;
            if (!$field instanceof FieldDefinition || null === $path || !$state->has($path)) {
                continue;
            }
            if (self::sensitive($field)) {
                $state = $state->with($path, '');
            }
            foreach ($field->row as $child) {
                if (!self::sensitive($child)) {
                    continue;
                }
                $state = $state->with($path, self::clearColumn($state->get($path), $child->key->value));
            }
        }

        // @mago-expect lint:inline-variable-return
        /** @var array<string,mixed> $values */
        $values = $state->toArray();

        return $values;
    }

    private static function sensitive(FieldDefinition $field): bool
    {
        return match ($field->kind) {
            FieldKind::Password => true,
            default => false
        };
    }

    /** @return array<array-key,mixed> */
    private static function clearColumn(mixed $rows, string $key): array
    {
        return
            is_array($rows)
                ? array_map(static function (mixed $row) use ($key): mixed {
                    if (is_array($row) && array_key_exists($key, $row)) {
                        $row[$key] = '';
                    }

                    return $row;
                }, $rows) : []
        ;
    }
}
