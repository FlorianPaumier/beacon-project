<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Twig;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/** @api */
#[AsTwigComponent('BeaconAdmin:Section', template: '@BeaconAdmin/components/Section.html.twig')]
class Section
{
    public ?string $title = null;
    public ?string $description = null;

    /** h2 to h6, or p: the tag of the title. */
    public string $headingTag = 'h2';

    /** Labels the section and ties the toggle to the heading. */
    public ?string $headingId = null;

    /** Wraps the content in an element with this id, which the toggle controls. */
    public ?string $contentId = null;

    /** Needs a title and a content id: the title becomes the toggle. */
    public bool $collapsible = false;

    public bool $collapsed = false;

    /** Where the browser remembers the open state; unset means it does not. */
    public ?string $storageKey = null;

    /** Draws the header block even without a title or description. */
    public bool $intro = false;
}
