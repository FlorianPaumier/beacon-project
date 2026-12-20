<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Transfer\Infrastructure;

/** @api */
final class CsvExport implements Spreadsheet
{
    /** @var resource */
    private $stream;

    /** @throws \RuntimeException */
    public function __construct()
    {
        $stream = fopen('php://temp', mode: 'w+');
        $this->stream = false === $stream ? throw new \RuntimeException('Cannot open CSV.') : $stream;
    }

    /** @throws \LengthException */
    #[\Override]
    public function append(array $cells): void
    {
        if (false === fputcsv($this->stream, $cells, escape: '') || (int) ftell($this->stream) > 10_000_000) {
            throw new \LengthException('Cannot write CSV within 10 MB.');
        }
    }

    /** @throws \RuntimeException */
    #[\Override]
    public function finish(): string
    {
        rewind($this->stream);
        $data = stream_get_contents($this->stream);

        return false === $data ? throw new \RuntimeException('Cannot read CSV.') : $data;
    }
}
