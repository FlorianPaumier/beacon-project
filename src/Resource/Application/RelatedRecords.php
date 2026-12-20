<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Resource\Application;

use Devgeek\BeaconAdmin\Shared\Application\Port\Authorizer;
use Devgeek\BeaconAdmin\Shared\Domain\Ability;
use Devgeek\BeaconAdmin\Shared\Domain\RecordAbility;
use Devgeek\BeaconAdmin\Table\Domain\TableQuery;

/** @api */
final readonly class RelatedRecords
{
    /** @param non-empty-list<string> $search */
    public function __construct(
        private RecordStore $store,
        private Authorizer $access,
        private array $search,
        private Ability $assign
    ) {
    }

    /**
     * @return array{options:list<array{id:string,label:string}>,more:bool}
     *
     * @throws \InvalidArgumentException
     */
    public function page(string $term, int $page = 1): array
    {
        $term = trim(mb_substr($term, start: 0, length: 100));
        $result = $this->store->fetch(
            new TableQuery($page, 20, $this->search, '' === $term ? [] : [$term], [], null, false)
        );
        $options = [];
        $visible = new VisibleRecords($this->store, $this->access);
        foreach ($visible->load(array_keys($result->rows)) as $key => $record) {
            if (!$this->access->can($this->assign, $record)) {
                continue;
            }
            $options[] = ['id' => (string) $key, 'label' => $this->store->title($record)];
        }

        return ['options' => $options, 'more' => $result->hasMore];
    }

    public function label(string $id): ?string
    {
        $record = $this->available($id);

        return null === $record ? null : $this->store->title($record);
    }

    /** @throws \DomainException */
    public function resolve(string $id): object
    {
        return $this->available($id) ?? throw new \DomainException('Unavailable related record.');
    }

    /**
     * @param list<string>                $ids
     * @param iterable<int|string,object> $current
     * @param \Closure(object):void       $add
     * @param \Closure(object):void       $remove
     *
     * @throws \DomainException
     */
    public function synchronize(array $ids, iterable $current, \Closure $add, \Closure $remove): void
    {
        if (count($ids) > 50) {
            throw new \DomainException('Choose at most 50 records.');
        }
        $wanted = [];
        foreach ($ids as $id) {
            $item = $this->resolve($id);
            $wanted[$id] = $item;
        }
        $removed = [];
        foreach ($current as $key => $item) {
            if (array_key_exists($key, $wanted)) {
                unset($wanted[$key]);

                continue;
            }
            if ($this->available((string) $key) === $item) {
                $removed[] = $item;
            }
        }
        foreach ($removed as $item) {
            $remove($item);
        }
        foreach ($wanted as $item) {
            $add($item);
        }
    }

    private function available(string $id): ?object
    {
        $record = $this->store->find($id);

        return null !== $record && $this->allowed($record) ? $record : null;
    }

    private function allowed(object $record): bool
    {
        return $this->access->can(RecordAbility::View, $record) && $this->access->can($this->assign, $record);
    }
}
