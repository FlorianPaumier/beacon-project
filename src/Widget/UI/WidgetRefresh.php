<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Widget\UI;

/** @api */
final readonly class WidgetRefresh
{
    /**
     * @param (\Closure():string)|null                                $scope
     * @param (\Closure(string,\Closure):array<array-key,mixed>)|null $cache
     *
     * @throws \InvalidArgumentException
     */
    public function __construct(
        public ?int $seconds = null,
        private ?\Closure $scope = null,
        private ?\Closure $cache = null
    ) {
        if (null !== $seconds && $seconds < 5) {
            throw new \InvalidArgumentException('Use at least five seconds between refreshes.');
        }
        if (null !== $cache && null === $scope) {
            throw new \InvalidArgumentException('Cached widgets require a user and authorization scope.');
        }
    }

    /**
     * @param list<string|int>                  $context
     * @param \Closure():array<array-key,mixed> $load
     *
     * @return array<array-key,mixed>
     *
     * @throws \JsonException
     */
    public function data(array $context, \Closure $load): array
    {
        $scope = null === $this->scope ? '' : ($this->scope)();
        if (null === $this->cache || '' === trim($scope)) {
            return $load();
        }

        return ($this->cache)(hash('sha256', json_encode([$scope, ...$context], JSON_THROW_ON_ERROR)), $load);
    }
}
