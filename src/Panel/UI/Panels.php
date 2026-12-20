<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Panel\UI;

use Devgeek\BeaconAdmin\Shared\Application\Port\Authorizer;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final readonly class Panels
{
    /** @var array<string,Panel> */
    public array $all;

    /**
     * @param iterable<Panel> $panels
     *
     * @throws \InvalidArgumentException
     */
    public function __construct(
        iterable $panels,
        private Authorizer $access,
        private ?TenantResolver $tenants = null
    ) {
        $indexed = [];
        $paths = [];
        foreach ($panels as $panel) {
            if (array_key_exists($panel->key, $indexed) || array_key_exists($panel->path, $paths)) {
                throw new \InvalidArgumentException('Duplicate panel key or prefix '.$panel->key);
            }
            $indexed[$panel->key] = $panel;
            $paths[$panel->path] = true;
        }
        $this->all = $indexed;
    }

    /**
     * @throws AccessDeniedHttpException
     * @throws NotFoundHttpException
     */
    public function resolve(string $key, ?string $page = null): Panel
    {
        $panel = $this->all[$key] ?? throw new NotFoundHttpException();
        if (!$this->allows($panel)) {
            throw new AccessDeniedHttpException();
        }
        if (null !== $page) {
            $entry = $panel->pages[$page] ?? throw new NotFoundHttpException();
            if (!$this->access->can($entry->ability, $entry)) {
                throw new AccessDeniedHttpException();
            }
        }

        return $panel;
    }

    public function allows(Panel $panel): bool
    {
        return
            (null === $panel->tenant || true === $this->tenants?->allows($panel->tenant))
            && $this->access->can($panel->ability, $panel)
        ;
    }
}
