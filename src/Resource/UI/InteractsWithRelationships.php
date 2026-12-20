<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Resource\UI;

use Devgeek\BeaconAdmin\Shared\Domain\RecordAbility;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

/** @internal */
trait InteractsWithRelationships
{
    private readonly \Devgeek\BeaconAdmin\Shared\Application\Port\Authorizer $access;
    #[LiveProp]
    public string $pageKey;

    /** @throws \Symfony\Component\HttpKernel\Exception\HttpException */
    abstract public function resource(): ResourceDefinition;

    #[LiveProp(url: true)]
    public string $section = '';

    /**
     * @return array<string,\Devgeek\BeaconAdmin\Panel\UI\Page>
     *
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException
     */
    public function sections(object $record): array
    {
        $pages = array_filter(
            $this->resource()->recordPages,
            fn (\Devgeek\BeaconAdmin\Panel\UI\Page $page): bool => $this->access->can($page->ability, $record)
        );
        if ('' !== $this->section && !array_key_exists($this->section, $pages)) {
            throw new NotFoundHttpException();
        }

        return $pages;
    }

    /** @var array{manager:string,parent:string}|null */
    #[LiveProp]
    public ?array $relation = null;

    public function tableUrl(LiveProp $prop): LiveProp
    {
        return null === $this->relation ? $prop : $prop->withUrl(false);
    }

    private function preferenceKey(): string
    {
        return null === $this->relation ? $this->pageKey : $this->pageKey.'.'.$this->relation['manager'];
    }

    /** @throws NotFoundHttpException */
    private function nested(ResourceDefinition $entry): ResourceDefinition
    {
        if (null === $this->relation) {
            return $entry;
        }
        $parent = $entry->subject($this->relation['parent'], $this->access) ?? throw new NotFoundHttpException();

        return $this->related($entry, $this->relation['manager'], $parent) ?? throw new NotFoundHttpException();
    }

    /**
     * @return array<string,string>
     *
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException
     */
    public function managers(object $record): array
    {
        $resource = $this->resource();
        $labels = [];
        foreach (array_keys($resource->managers) as $key) {
            $child = $this->related($resource, $key, $record);
            if (null !== $child) {
                $labels[$key] = $child->label;
            }
        }

        return $labels;
    }

    /** @throws NotFoundHttpException */
    private function related(ResourceDefinition $resource, string $manager, object $record): ?ResourceDefinition
    {
        $factory = $resource->managers[$manager] ?? throw new NotFoundHttpException();
        if (!$this->access->can(RecordAbility::Update, $record)) {
            return null;
        }
        $child = $factory($record);

        return !$child->usesPages() && $this->access->can($child->ability, $child) ? $child : null;
    }
}
