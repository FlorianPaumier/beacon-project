<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Twig;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/** @api */
#[AsTwigComponent('BeaconAdmin:Pagination', template: '@BeaconAdmin/components/Pagination.html.twig')]
class Pagination
{
    public int $page = 1;
    public int $pages = 1;

    /** URL of a page, with "{page}" where the number goes. */
    public string $url = '?page={page}';

    public function getCurrent(): int
    {
        return max(1, min($this->page, $this->getLast()));
    }

    public function getLast(): int
    {
        return max(1, $this->pages);
    }

    /** @return list<int|null> page numbers to link, null for a gap */
    public function getItems(): array
    {
        $current = $this->getCurrent();
        $last = $this->getLast();
        $wanted = array_unique([1, ...range(max(1, $current - 2), min($last, $current + 2)), $last]);
        $items = [];
        $previous = 0;

        foreach ($wanted as $number) {
            if ($number > ($previous + 1)) {
                $items[] = null;
            }

            $items[] = $number;
            $previous = $number;
        }

        return $items;
    }
}
