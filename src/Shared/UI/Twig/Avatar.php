<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Twig;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/** @api */
#[AsTwigComponent('BeaconAdmin:Avatar', template: '@BeaconAdmin/components/Avatar.html.twig')]
class Avatar
{
    public string $name = '';
    public ?string $src = null;

    public function getInitials(): string
    {
        $words = preg_split('/\s+/u', $this->name, flags: \PREG_SPLIT_NO_EMPTY);
        $initials = '';

        foreach (\array_slice(false === $words ? [] : $words, offset: 0, length: 2) as $word) {
            $initials .= mb_strtoupper(mb_substr($word, start: 0, length: 1));
        }

        return $initials;
    }
}
