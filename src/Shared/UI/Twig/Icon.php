<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Twig;

use Devgeek\BeaconAdmin\Shared\Domain\Contract\SizeAwareIcon;
use Devgeek\BeaconAdmin\Shared\Domain\Icon as IconValue;
use Devgeek\BeaconAdmin\Shared\Domain\IconRegistry;
use Devgeek\BeaconAdmin\Shared\Domain\IconSize;
use Devgeek\BeaconAdmin\Shared\UI\Render\UrlPolicy;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;
use Twig\Environment;

/**
 * An icon, by `name` (`heroicons:check`), by `alias` (`shared.modal.close`) or as an Icon value in `icon`.
 * Sets are drawn by symfony/ux-icons. Without it nothing is drawn, and an image icon still works.
 *
 * @api
 */
#[AsTwigComponent('BeaconAdmin:Icon', template: '@BeaconAdmin/components/Icon.html.twig')]
class Icon
{
    public ?string $name = null;
    public ?string $alias = null;
    public IconValue|SizeAwareIcon|null $icon = null;
    public IconSize $size = IconSize::Medium;

    public function __construct(
        private readonly IconRegistry $registry,
        private readonly Environment $twig
    ) {
    }

    /** @throws \ValueError */
    public function setSize(IconSize|string $size): void
    {
        $this->size = $size instanceof IconSize ? $size : IconSize::from($size);
    }

    /**
     * @throws \InvalidArgumentException
     * @throws \LogicException           when no icon is given
     */
    public function getResolved(): IconValue
    {
        $resolved = match (true) {
            $this->icon instanceof SizeAwareIcon => IconValue::from($this->icon->getIconForSize($this->size)),
            null !== $this->icon => $this->icon,
            null !== $this->alias => $this->registry->resolveKey($this->alias),
            null !== $this->name => IconValue::named($this->name),
            default => throw new \LogicException('An icon needs a "name", an "alias" or an "icon".')
        };
        if (null !== $resolved->url && !UrlPolicy::allows($resolved->url)) {
            throw new \InvalidArgumentException('An image icon must use a relative URL, http or https.');
        }

        return $resolved;
    }

    /**
     * @throws \LogicException           when no icon is set
     * @throws \InvalidArgumentException when the URL is not one a page may load
     */
    public function getImageUrl(): string
    {
        return $this->getResolved()->url ?? '';
    }

    public function canDraw(): bool
    {
        return null !== $this->twig->getFunction('ux_icon');
    }
}
