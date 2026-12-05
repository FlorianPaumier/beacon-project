<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Twig;

use Devgeek\BeaconAdmin\Shared\Domain\Size;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/** @api */
#[AsTwigComponent('BeaconAdmin:Button', template: '@BeaconAdmin/components/Button.html.twig')]
class Button
{
    use HasColor;

    public Size $size = Size::Medium;
    public string $type = 'button';
    public ?string $href = null;
    public bool $outlined = false;
    public bool $neutral = false;
    public bool $iconOnly = false;
    public bool $loading = false;
    public bool $disabled = false;

    /** @throws \ValueError */
    public function setSize(Size|string $size): void
    {
        $this->size = $size instanceof Size ? $size : Size::from($size);
    }
}
