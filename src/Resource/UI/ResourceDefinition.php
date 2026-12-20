<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Resource\UI;

use Devgeek\BeaconAdmin\Action\Domain\ActionDefinition;
use Devgeek\BeaconAdmin\Infolist\Domain\InfolistDefinition;
use Devgeek\BeaconAdmin\Panel\UI\Page;
use Devgeek\BeaconAdmin\Resource\Application\RecordStore;
use Devgeek\BeaconAdmin\Shared\Application\Port\Authorizer;
use Devgeek\BeaconAdmin\Shared\Domain\Ability;
use Devgeek\BeaconAdmin\Shared\Domain\RecordAbility;
use Devgeek\BeaconAdmin\Table\UI\Builder\Table;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final readonly class ResourceDefinition extends Page
{
    /**
     * @param array<string, ActionDefinition>                   $actions
     * @param array<string,\Closure(object):ResourceDefinition> $managers
     * @param array<string,Page>                                $recordPages
     *
     * @throws \InvalidArgumentException
     */
    // @mago-expect lint:excessive-parameter-list
    public function __construct(
        string $key,
        string $label,
        public string $singularLabel,
        Ability $ability,
        ?string $group,
        ?string $icon,
        public RecordStore $store,
        private ?string $title,
        private Table $listing,
        public InfolistDefinition $details,
        public array $actions,
        public bool $hasDetail,
        public Presentation $presentation = Presentation::Modal,
        public ?string $descriptionKey = null,
        public ?string $badgeKey = null,
        public array $managers = [],
        public array $recordPages = []
    ) {
        parent::__construct(
            $key,
            $label,
            '@BeaconAdmin/resource/page.html.twig',
            $ability,
            navigationGroup: $group,
            navigationIcon: $icon
        );
    }

    public function usesPages(): bool
    {
        return Presentation::Page === $this->presentation;
    }

    public function table(): Table
    {
        return clone $this->listing;
    }

    #[\Override]
    public function subject(string $key, Authorizer $access): ?object
    {
        $record = $this->store->find($key);

        return null !== $record && $access->can(RecordAbility::View, $record) ? $record : null;
    }

    #[\Override]
    public function recordSection(string $key): ?Page
    {
        return $this->recordPages[$key] ?? null;
    }

    /** @throws NotFoundHttpException */
    #[\Override]
    public function operationAbility(string $operation): Ability
    {
        if ('view' === $operation && $this->hasDetail) {
            return RecordAbility::View;
        }
        $action = $this->actions[$operation] ?? null;
        if (null === $action?->modal || 'view' === $operation) {
            throw new NotFoundHttpException();
        }

        return $action->ability;
    }

    public function recordTitle(object $record): string
    {
        // @mago-expect analysis:mixed-assignment
        $value = null === $this->title ? null : $this->store->data($record)[$this->title] ?? null;

        return is_scalar($value) ? (string) $value : $this->store->title($record);
    }

    /**
     * @throws \InvalidArgumentException
     * @throws \LogicException
     * @throws \UnexpectedValueException
     */
    #[\Override]
    public function search(string $term, Authorizer $access): array
    {
        if (!$this->hasDetail || !$access->can($this->ability, $this)) {
            return [];
        }

        return new ResourceSearch($this)->search($term, $access);
    }
}
