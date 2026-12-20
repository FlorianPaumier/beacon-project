<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Transfer\Infrastructure;

/** @api */
final readonly class CsvImport
{
    /** @var list<string> */
    public array $headers;

    /** @var array<int,array<string,string>> */
    public array $rows;

    /** @throws \InvalidArgumentException */
    public function __construct(string $csv)
    {
        if (strlen($csv) > 1_000_000 || !preg_match('//u', $csv)) {
            throw new \InvalidArgumentException('Expected UTF-8 CSV up to 1 MB.');
        }
        $stream = fopen('php://memory', mode: 'w+');
        if (false === $stream) {
            throw new \InvalidArgumentException('Cannot open CSV.');
        }
        $csv = str_starts_with($csv, "\xEF\xBB\xBF") ? substr($csv, offset: 3) : $csv;
        fwrite($stream, $csv);
        rewind($stream);
        $headers = self::read($stream, $csv, 'the header');
        if (false === $headers || count($headers) > 100 || count(array_unique($headers)) !== count($headers)) {
            throw new \InvalidArgumentException('Expected 1–100 unique headers.');
        }
        $names = array_map(
            /** @throws \InvalidArgumentException */
            static fn (?string $name): string => null === $name
                || '' === trim($name)
                || is_numeric($name)
                    ? throw new \InvalidArgumentException('Expected named columns.')
                    : $name,
            $headers
        );
        $this->headers = [...$names];
        $rows = [];
        $position = 1;
        while (false !== ($cells = self::read($stream, $csv, 'row '.$position))) {
            if ($position > 100 || count($cells) !== count($headers)) {
                throw new \InvalidArgumentException('Invalid width or 100-row limit exceeded at row '.$position);
            }
            $rows[$position] = array_combine($this->headers, array_map(strval(...), $cells));
            ++$position;
        }
        fclose($stream);
        $this->rows = $rows;
    }

    /**
     * @param resource $stream
     *
     * @return non-empty-list<string|null>|false
     *
     * @throws \InvalidArgumentException
     */
    private static function read($stream, string $csv, string $location): array|false
    {
        // The caller always supplies a seekable php://memory stream.
        $start = (int) ftell($stream);
        /** @var non-empty-list<string|null>|false $cells */
        $cells = fgetcsv($stream, escape: '');
        if (false === $cells) {
            return false;
        }
        $length = (int) ftell($stream) - $start;
        $field = '(?:[ \t]*+"(?:[^"]++|"")*+"[ \t]*+|[^",\r\n]*+)';
        if (1 !== preg_match('/\A'.$field.'(?:,'.$field.')*+(?:\r?\n)?\z/', substr($csv, $start, $length))) {
            throw new \InvalidArgumentException('Invalid CSV quoting at '.$location.'. Close quoted fields and double embedded quotes.');
        }

        return $cells;
    }

    /**
     * @param array<string,string> $mapping
     * @param list<string>         $allowed
     *
     * @return array<int,array<string,string>>
     *
     * @throws \InvalidArgumentException
     */
    public function map(array $mapping, array $allowed): array
    {
        return ColumnMapping::map($this, $mapping, $allowed);
    }
}
