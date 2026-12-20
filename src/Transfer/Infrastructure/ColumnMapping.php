<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Transfer\Infrastructure;

final class ColumnMapping
{
    /**
     * @param array<string,string> $mapping
     * @param list<string>         $allowed
     *
     * @return array<int,array<string,string>>
     *
     * @throws \InvalidArgumentException
     */
    public static function map(CsvImport $csv, array $mapping, array $allowed): array
    {
        if (
            [] === $mapping
            || [] !== array_diff(array_keys($mapping), $csv->headers)
            || [] !== array_diff($mapping, $allowed)
            || count(array_unique($mapping)) !== count($mapping)
        ) {
            throw new \InvalidArgumentException('Unknown, duplicate or unauthorized mapping.');
        }
        $mapped = [];
        foreach ($csv->rows as $number => $row) {
            foreach ($mapping as $header => $field) {
                $mapped[$number][$field] = $row[$header] ?? '';
            }
        }

        return $mapped;
    }
}
