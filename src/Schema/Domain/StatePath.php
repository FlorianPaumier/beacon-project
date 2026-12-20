<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

/**
 * Address of one value in the state. Absolute ("/data.price") or relative to a container
 * path ("price", "../subtotal", "." or ""). Characters outside the allowlist are rejected.
 *
 * @api
 */
final readonly class StatePath
{
    private const string UP = '../';

    /** @param string $value dotted segments, without the leading "/" or "../" */
    private function __construct(
        public string $value,
        public bool $isAbsolute,
        public int $levelsUp = 0
    ) {
    }

    /** @throws \InvalidArgumentException */
    public static function parse(string $input): self
    {
        if (str_starts_with($input, '/')) {
            return self::absolute(substr($input, offset: 1));
        }

        $levelsUp = 0;
        $rest = $input;
        while (str_starts_with($rest, self::UP)) {
            ++$levelsUp;
            $rest = substr($rest, \strlen(self::UP));
        }

        if (0 === $levelsUp && '.' === $rest) {
            $rest = '';
        }

        return new self(self::validated($rest, $input), isAbsolute: false, levelsUp: $levelsUp);
    }

    /** @throws \InvalidArgumentException */
    public static function absolute(string $dotted): self
    {
        return new self(self::validated($dotted, '/'.$dotted), isAbsolute: true);
    }

    public static function root(): self
    {
        return new self('', isAbsolute: true);
    }

    /**
     * The absolute path this one designates when found inside the container.
     *
     * @throws \InvalidArgumentException when the container is not absolute or "../" climbs above the root
     */
    public function resolve(self $container): self
    {
        if (!$container->isAbsolute) {
            throw new \InvalidArgumentException('The container path must be absolute.');
        }

        if ($this->isAbsolute) {
            return $this;
        }

        $segments = $container->segments();
        if ($this->levelsUp > \count($segments)) {
            throw new \InvalidArgumentException(\sprintf(
                'A state path going %d level(s) up climbs above the root from "/%s".',
                $this->levelsUp,
                $container->value
            ));
        }

        $segments = [
            ...\array_slice($segments, offset: 0, length: \count($segments) - $this->levelsUp),
            ...$this->segments(),
        ];

        return new self(implode('.', $segments), isAbsolute: true);
    }

    /** @return list<string> */
    public function segments(): array
    {
        return '' === $this->value ? [] : explode('.', $this->value);
    }

    public function equals(self $other): bool
    {
        return
            $this->value === $other->value
            && $this->isAbsolute === $other->isAbsolute
            && $this->levelsUp === $other->levelsUp
        ;
    }

    /** @throws \InvalidArgumentException */
    private static function validated(string $dotted, string $input): string
    {
        // "." joins segments; "/" and "../" only mark the kind of path.
        if ('' !== $dotted && 1 !== preg_match('/^[A-Za-z0-9_-]+(?:\.[A-Za-z0-9_-]+)*\z/', $dotted)) {
            throw new \InvalidArgumentException(\sprintf(
                'Invalid state path "%s": use segments of letters, digits, "-" or "_" joined with ".".',
                $input
            ));
        }

        return $dotted;
    }
}
