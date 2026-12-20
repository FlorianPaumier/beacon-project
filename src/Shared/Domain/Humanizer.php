<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Domain;

/**
 * Text for a name nobody labelled: `InProgress`, `in_progress` and `inProgress` become "In progress".
 * Acronyms stay as they are: `userID` becomes "User ID".
 *
 * @api
 */
final readonly class Humanizer
{
    public static function humanize(string $name): string
    {
        $spaced = preg_replace(
            ['/[_\-\s]+/', '/(?<=[a-z0-9])(?=[A-Z])/', '/(?<=[A-Z])(?=[A-Z][a-z])/'],
            replacement: ' ',
            subject: $name
        );
        $words = array_values(array_filter(
            explode(' ', trim((string) $spaced)),
            static fn (string $word): bool => '' !== $word
        ));

        foreach ($words as $position => $word) {
            $isAcronym = mb_strlen($word) > 1 && $word === mb_strtoupper($word);
            $words[$position] = $isAcronym ? $word : mb_strtolower($word);
        }

        $text = implode(' ', $words);

        return mb_strtoupper(mb_substr($text, start: 0, length: 1)).mb_substr($text, start: 1);
    }
}
