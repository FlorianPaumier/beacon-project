<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Twig;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * One entry of a navigation strip styled like tabs: a link when it has an `href`, else a button.
 * The text is the `label` prop or the content. An accessible tabset with panels is the Tabs live component.
 *
 * @api
 */
#[AsTwigComponent('BeaconAdmin:TabsItem', template: '@BeaconAdmin/components/TabsItem.html.twig')]
class TabsItem
{
    public ?string $label = null;
    public ?string $href = null;
    public bool $active = false;
    public string|int|null $badge = null;
}
