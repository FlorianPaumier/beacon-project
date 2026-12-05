<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Live;

use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;
use Symfony\UX\TwigComponent\Attribute\PostMount;

/**
 * Tabs whose panel is rendered on the server, one template per tab.
 *
 * @api
 */
#[AsLiveComponent('BeaconAdmin:Tabs', template: '@BeaconAdmin/components/Tabs.html.twig')]
class Tabs
{
    use DefaultActionTrait;

    /** @var list<array{key: string, label: string, template: string, context?: array<string, mixed>}> */
    #[LiveProp]
    public array $tabs = [];

    #[LiveProp]
    public string $active = '';

    #[PostMount]
    public function activateFirstTab(): void
    {
        if (null === $this->find($this->active)) {
            $this->active = $this->tabs[0]['key'] ?? '';
        }
    }

    /** @throws BadRequestHttpException */
    #[LiveAction]
    public function select(#[LiveArg] string $key): void
    {
        if (null === $this->find($key)) {
            throw new BadRequestHttpException('Unknown tab.');
        }

        $this->active = $key;
    }

    /** @return array{key: string, label: string, template: string, context?: array<string, mixed>}|null */
    public function getCurrent(): ?array
    {
        return $this->find($this->active);
    }

    /** @return array{key: string, label: string, template: string, context?: array<string, mixed>}|null */
    private function find(string $key): ?array
    {
        foreach ($this->tabs as $tab) {
            if ($tab['key'] === $key) {
                return $tab;
            }
        }

        return null;
    }
}
