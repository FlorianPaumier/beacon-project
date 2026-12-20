<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Panel\UI;

use Devgeek\BeaconAdmin\Shared\Application\Port\Authorizer;
use Devgeek\BeaconAdmin\Shared\Domain\Ability;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\Domain\RecordAbility;

readonly class Page
{
    /**
     * @throws \InvalidArgumentException
     */
    // @mago-expect lint:excessive-parameter-list
    public function __construct(
        public string $key,
        public string $label,
        public string $template,
        public Ability $ability = RecordAbility::ViewAny,
        public bool $userMenu = false,
        public ?string $navigationGroup = null,
        public ?string $navigationIcon = null
    ) {
        new ComponentKey($key);
    }

    /** @throws \Symfony\Component\HttpKernel\Exception\NotFoundHttpException */
    public function operationAbility(string $operation): Ability
    {
        return match ($operation) {
            'view' => RecordAbility::View,
            'create' => RecordAbility::Create,
            'edit' => RecordAbility::Update,
            default => throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException()
        };
    }

    // @mago-expect analysis:unused-parameter
    public function subject(string $key, Authorizer $access): ?object
    {
        return null;
    }

    // @mago-expect analysis:unused-parameter
    public function recordSection(string $key): ?self
    {
        return null;
    }

    /** @return array<string,string|SearchHit> record key to title or result */
    // @mago-expect analysis:unused-parameter
    public function search(string $term, Authorizer $access): array
    {
        return [];
    }
}
