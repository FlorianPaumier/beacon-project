<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Resource\Infrastructure;

use Devgeek\BeaconAdmin\Resource\Application\BatchRecordStore;
use Devgeek\BeaconAdmin\Table\Domain\TablePage;
use Devgeek\BeaconAdmin\Table\Domain\TableQuery;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\QueryBuilder;

/** @api */
final readonly class DoctrineRecordStore implements BatchRecordStore
{
    /** @var ClassMetadata<object> */
    private ClassMetadata $metadata;
    private DoctrineFields $mapping;
    private string $alias;
    private QueryBuilder $source;

    /**
     * @param non-empty-list<string>   $fields
     * @param (\Closure():object)|null $create
     *
     * @throws \Throwable
     */
    public function __construct(
        QueryBuilder $scope,
        private array $fields,
        private string $titleField,
        private ?\Closure $create = null,
        ?string $routeKey = null
    ) {
        $this->source = clone $scope;
        $roots = $scope->getRootEntities();
        $class = $roots[0] ?? '';
        if (1 !== count($roots) || !class_exists($class)) {
            throw new \InvalidArgumentException('A resource query needs one mapped root entity.');
        }
        $this->metadata = $scope->getEntityManager()->getClassMetadata($class);
        $this->alias = $scope->getRootAliases()[0] ?? throw new \InvalidArgumentException('Missing root alias.');
        $this->mapping = new DoctrineFields($this->metadata, $fields, $titleField, $routeKey);
    }

    /** @throws \Throwable */
    #[\Override]
    public function fetch(TableQuery $query): TablePage
    {
        $builder = clone $this->source;
        $builder->select($this->alias);
        new DoctrineCriteria($builder, $this->alias, $this->fields)->apply($query);
        $builder->addOrderBy($this->alias.'.'.$this->mapping->id, 'ASC')
            ->setFirstResult($query->offset())
            ->setMaxResults($query->size + 1);
        $rows = [];
        // @mago-expect analysis:mixed-assignment
        foreach ($builder->getQuery()->toIterable() as $entity) {
            if (count($rows) === $query->size) {
                return new TablePage($rows, hasMore: true);
            }
            if (!is_object($entity)) {
                throw new \UnexpectedValueException('Expected a mapped entity.');
            }
            $rows[$this->mapping->key($entity)] = $this->data($entity);
        }

        return new TablePage($rows);
    }

    /** @throws \Throwable */
    #[\Override]
    public function findMany(array $keys): array
    {
        return DoctrineBatch::load(clone $this->source, $this->alias, $this->fields, $this->mapping, $keys);
    }

    /** @throws \Throwable */
    #[\Override]
    public function find(string $key): ?object
    {
        return $this->findMany([$key])[$key] ?? null;
    }

    /** @throws \Throwable */
    #[\Override]
    public function title(object $record): string
    {
        return (string) ($this->data($record)[$this->titleField] ?? $this->mapping->key($record));
    }

    /**
     * @return array<string,scalar|null>
     *
     * @throws \Throwable
     */
    #[\Override]
    public function data(object $record): array
    {
        return $this->mapping->data($record);
    }

    /**
     * @param array<string,mixed> $data
     *
     * @throws \Throwable
     */
    #[\Override]
    public function save(?object $record, array $data): void
    {
        if ([] !== array_diff(array_keys($data), $this->fields)) {
            throw new \InvalidArgumentException('Unexpected resource field.');
        }
        $manager = $this->source->getEntityManager();
        $manager->wrapInTransaction(
            /** @throws \Throwable */
            function () use ($manager, $record, $data): void {
                $class = $this->metadata->getName();
                $entity = match (true) {
                    null !== $record => $this->scoped($record),
                    null !== $this->create => ($this->create)(),
                    default => new \ReflectionClass($class)->newInstance()
                };
                if (!$entity instanceof $class) {
                    throw new \InvalidArgumentException('Unexpected resource entity.');
                }
                // @mago-expect analysis:mixed-assignment
                foreach ($data as $name => $value) {
                    $this->mapping->set($entity, $name, $value);
                }
                $manager->persist($entity);
                $manager->flush();
                $this->scoped($entity);
            }
        );
    }

    /** @throws \Throwable */
    #[\Override]
    public function delete(object $record): void
    {
        $manager = $this->source->getEntityManager();
        $manager->wrapInTransaction(
            /** @throws \Throwable */
            function () use ($manager, $record): void {
                $manager->remove($this->scoped($record));
            }
        );
    }

    /** @throws \Throwable */
    private function scoped(object $record): object
    {
        if ($this->find($this->mapping->key($record)) !== $record) {
            throw new \DomainException('Record outside the resource scope.');
        }

        return $record;
    }
}
