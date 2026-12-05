<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Panel\UI\Twig;

use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;

/**
 * Exposes the default images, or their replacements, to templates as "beacon_images".
 *
 * @api
 */
class ImageExtension extends AbstractExtension implements GlobalsInterface
{
    /** @param array<string, string> $images image key to asset path or URL */
    public function __construct(
        private readonly array $images,
    ) {
    }

    /** @return array{beacon_images: array<string, string>} */
    #[\Override]
    public function getGlobals(): array
    {
        return ['beacon_images' => $this->images];
    }
}
