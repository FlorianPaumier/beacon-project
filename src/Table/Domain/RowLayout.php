<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Table\Domain;

final readonly class RowLayout
{
    /**
     * @param \Closure(array<string,scalar|null>):string|null                  $rowClass
     * @param \Closure(array<array-key,array<string,scalar|null>>):string|null $summary
     */
    public function __construct(
        private ?string $groupBy = null,
        private ?\Closure $rowClass = null,
        private ?\Closure $summary = null
    ) {
    }

    /**
     * @param array<array-key,array<string,scalar|null>> $rows
     *
     * @return array<string,mixed>
     */
    public function present(array $rows): array
    {
        $groups = [];
        $classes = [];
        foreach ($rows as $id => $row) {
            $label = null === $this->groupBy ? '' : (string) ($row[$this->groupBy] ?? '—');
            $groups[$label][$id] = $row;
            if (null !== $this->rowClass) {
                $classes[$id] = ($this->rowClass)($row);
            }
        }
        $headers = [];
        $ordered = [];
        foreach ($groups as $label => $records) {
            if (null !== $this->groupBy) {
                $headers[array_key_first($records)] = $label;
            }
            $ordered += $records;
        }

        return [
            'rows' => $ordered,
            'headers' => $headers,
            'classes' => $classes,
            'summary' => null === $this->summary ? null : ($this->summary)($rows),
        ];
    }
}
