<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Domain;

/**
 * A named icon of an icon set (`heroicons:pencil`) or an image URL. The two are made by distinct factories:
 * a string is never guessed to be an image.
 *
 * The URL of an image is checked where it is rendered.
 *
 * @api
 */
final readonly class Icon
{
    private function __construct(
        public string $name,
        public ?string $url = null,
        public string $alt = ''
    ) {
    }

    /** @throws \InvalidArgumentException when the name is not `set:name` in lowercase letters, digits and "-" */
    public static function named(string $name): self
    {
        if (1 !== preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*:[a-z0-9]+(?:-[a-z0-9]+)*\z/', $name)) {
            throw new \InvalidArgumentException(\sprintf(
                'Invalid icon name "%s": expected "set:name", such as "heroicons:pencil".',
                $name
            ));
        }

        return new self($name);
    }

    /** @throws \InvalidArgumentException on an empty URL */
    public static function image(string $url, string $alt = ''): self
    {
        $url = trim($url);

        if ('' === $url) {
            throw new \InvalidArgumentException('An image icon needs a URL.');
        }

        return new self('', $url, $alt);
    }

    /** @throws \InvalidArgumentException */
    public static function from(self|string $icon): self
    {
        return $icon instanceof self ? $icon : self::named($icon);
    }

    public function isImage(): bool
    {
        return null !== $this->url;
    }
}
