<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Resource\UI;

final class ColumnSettings
{
    /**
     * @param list<string> $columns
     *
     * @return array<array-key,bool>
     */
    public static function normalize(mixed $saved, array $columns): array
    {
        $defaults = array_fill_keys($columns, value: true);
        if (!is_array($saved)) {
            return $defaults;
        }
        $valid = array_filter(array_intersect_key($saved, $defaults), is_bool(...)) + $defaults;

        return [] === array_filter($valid) ? $defaults : $valid;
    }

    /**
     * @param array<array-key,bool> $current
     *
     * @return array<array-key,bool>
     */
    public static function change(array $current, string $column, string $operation): array
    {
        if (!array_key_exists($column, $current)) {
            return [];
        }
        $shown = $current[$column];
        if ('first' === $operation) {
            $current = [$column => $shown] + $current;
        }
        if ('toggle' === $operation) {
            $current[$column] = !$shown;
        }

        return [] === array_filter($current) ? [] : $current;
    }
}
