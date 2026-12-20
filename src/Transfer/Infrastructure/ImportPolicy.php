<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Transfer\Infrastructure;

/** @api */
final readonly class ImportPolicy
{
    /**
     * @param list<string>                             $fields
     * @param \Closure(array<string,string>):void      $validate
     * @param \Closure(array<string,string>):bool      $exists
     * @param \Closure(array<string,string>):void      $insert
     * @param \Closure(array<string,string>):void|null $update
     */
    public function __construct(
        public array $fields,
        private \Closure $validate,
        private \Closure $exists,
        private \Closure $insert,
        private ?\Closure $update = null
    ) {
    }

    /**
     * @param array<string,string> $row
     *
     * @throws \InvalidArgumentException
     */
    private function operation(array $row, string $duplicates): ?\Closure
    {
        ($this->validate)($row);
        if (!($this->exists)($row)) {
            return $this->insert;
        }

        return match ($duplicates) {
            'skip' => null,
            'update' => $this->update ?? throw new \InvalidArgumentException('Update denied.'),
            default => throw new \InvalidArgumentException('Duplicate record.')
        };
    }

    /**
     * @param array<string,string> $mapping
     *
     * @return array<int,string>
     *
     * @throws \InvalidArgumentException
     */
    public function preview(CsvImport $csv, array $mapping, string $duplicates = 'reject'): array
    {
        $errors = [];
        foreach ($csv->map($mapping, $this->fields) as $position => $row) {
            try {
                $this->operation($row, $duplicates);
            } catch (\InvalidArgumentException $error) {
                $errors[$position] = $error->getMessage();
            }
        }

        return $errors;
    }

    /**
     * @param array<string,string> $mapping
     *
     * @return array<int,string>
     *
     * @throws \Throwable
     */
    // @mago-expect lint:excessive-parameter-list
    public function execute(
        Transfers $runs,
        string $id,
        CsvImport $csv,
        array $mapping,
        string $duplicates = 'reject',
        bool $retry = false
    ): array {
        $rows = $csv->map($mapping, $this->fields);

        return $runs->import(
            $id,
            $rows,
            array_combine($mapping, $mapping),
            /**
             * @param array<string,string> $row
             *
             * @throws \InvalidArgumentException
             */
            function (array $row) use ($duplicates): void {
                $write = $this->operation($row, $duplicates);
                if (null !== $write) {
                    $write($row);
                }
            },
            retry: $retry
        );
    }
}
