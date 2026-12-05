<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Twig;

use Devgeek\BeaconAdmin\Shared\Domain\Size;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * A button that shows only an icon. The label is required: it is the accessible name.
 *
 * @api
 */
#[AsTwigComponent('BeaconAdmin:IconButton', template: '@BeaconAdmin/components/IconButton.html.twig')]
class IconButton
{
    use HasColor;
    use HasIcon;

    public Size $size = Size::Medium;
    public string $type = 'button';
    public ?string $href = null;
    public bool $disabled = false;

    public function __construct()
    {
        $this->iconOnly = true;
    }

    /** @throws \ValueError */
    public function setSize(Size|string $size): void
    {
        $this->size = $size instanceof Size ? $size : Size::from($size);
    }
}
